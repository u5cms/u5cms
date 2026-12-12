const assert = require('node:assert/strict');
const fs = require('node:fs');
const http = require('node:http');
const path = require('node:path');
const {launchBrowser} = require('./browser-runtime.cjs');

const source = fs.readFileSync(path.join(__dirname, '../js/u5_scripts.js'));
const names = {
 de: ['Navigation schliessen', 'Desktop-Ansicht anzeigen', 'Website durchsuchen', 'Mobile Ansicht anzeigen'],
 fr: ['Fermer la navigation', 'Afficher la version pour ordinateur', 'Rechercher sur le site', 'Afficher la version mobile'],
 it: ['Chiudi la navigazione', 'Mostra la versione desktop', 'Cerca nel sito', 'Mostra la versione mobile'],
 rm: ['Serrar la navigaziun', 'Mussar la versiun desktop', 'Tschertgar sin la pagina', 'Mussar la vista mobila'],
 en: ['Close navigation', 'Show desktop view', 'Search website', 'Show mobile view']
};

// The fixture retains the actual classic control IDs, inline handlers and cookie
// contract. Only the surrounding CMS/database are outside this browser test.
function fixture(url, cookie) {
 const lang = url.searchParams.get('l') || 'en';
 const desktop = url.searchParams.get('mobile') === 'off' || (!url.searchParams.has('mobile') && /u5cmsfrcthsvw=desktop/.test(cookie));
 const mode = url.searchParams.get('mode');
 const guards = mode === 'design2026' ? '<script src="/design2026/guard.js"></script>' : mode === 'classic-guard' ? '<script>window.__design2026LowstageGuardRan=true;</script>' : mode === 'nevermobile' ? '<div id="nevermobile"></div>' : '';
 const phoneEdge = url.searchParams.get('edge') === 'right' ? 'right' : 'left';
 const phone = `<div id="webapp_monadesktop" style="position:fixed;top:100px;${phoneEdge}:-30px;z-index:9999999;cursor:pointer;font-size:100px" onclick="document.cookie='u5cmsfrcthsvw=mobile;path=/';location.href=location.href.replace(/mobile=off/,'')">&#128241;</div>`;
 return `<!doctype html><html lang="${lang}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><script src="/js/u5_scripts.js"></script>${guards}<style>body{margin:0;font:16px sans-serif;color:#333}#webapp_mona{margin:0;box-sizing:border-box;min-height:165px}#content{max-width:500px;margin:auto}#webapp_monafloat{position:absolute;left:-10px;width:50px}#webapp_mona ul{padding-left:25px}#webapp_mona li{padding:8px}input{max-width:90%}</style></head><body${mode === 'responsive' ? ' data-u5-layout="responsive"' : mode === 'responsive-class' ? ' class="u5-responsive"' : ''}><main id="content"><h1>Classic page tools</h1><a id="webapp_monalinka" href="javascript:void(0)" onclick="document.getElementById('webapp_mona').style.display='block'">Navigation</a><nav id="webapp_mona"><ul><li><a href="#example">Example page</a></li><li><a href="#another">Another page</a></li></ul></nav><form id="kept"><label>Draft <input name="draft" value="Unsaved example"></label></form><a id="webapp_monalinkabtm" href="javascript:void(0)" onclick="document.getElementById('webapp_mona').style.display='block'">Navigation below</a></main>${mode === 'section' ? '<div style="height:200vh"></div><h2 id="section">Bookmarked section</h2><div style="height:200vh"></div>' : ''}<footer id="footer">${desktop ? phone : ''}</footer><script>
window.originalDraft=document.forms.kept.draft;window.closeCount=0;
if(${JSON.stringify(mode !== 'normal' && !desktop)})setTimeout(function(){
 document.getElementById('webapp_mona').insertAdjacentHTML('afterbegin', '<div id="webapp_monafloat"><div id="webapp_monaclose" style="background:#e63320;color:white;width:22px;font-size:150%;margin-bottom:10px" onclick="window.closeCount++;document.getElementById(\\'webapp_mona\\').style.display=\\'none\\'">&times;</div><div id="webapp_monadesktop" style="width:36px;font-size:36px" onclick="document.cookie=\\'u5cmsfrcthsvw=desktop;path=/\\';location.href=location.href.replace(/mobile=on/,\\'\\')">&#128187;</div></div>');
 setTimeout(function(){document.getElementById('webapp_monafloat').insertAdjacentHTML('beforeend','<div style="margin-top:11px"><a style="margin-left:11px" href="?c=_search&amp;q=kept&amp;l=${lang}&amp;usetheotherlayout">&#128269;</a></div>');},100);
},30);
</script></body></html>`;
}

async function palette(control) {
 return control.evaluate(node => [getComputedStyle(node).backgroundColor, getComputedStyle(node.querySelector('svg')).stroke]);
}

async function run() {
 const server = http.createServer((request, response) => {
  const url = new URL(request.url, 'http://fixture.example');
  if (url.pathname === '/js/u5_scripts.js') {response.setHeader('Content-Type', 'application/javascript'); response.end(source); return;}
  if (url.pathname === '/design2026/guard.js') {response.setHeader('Content-Type', 'application/javascript'); response.end('window.__design2026LowstageGuardRan=true;'); return;}
  response.setHeader('Content-Type', 'text/html; charset=utf-8');
  response.end(fixture(url, request.headers.cookie || ''));
 });
 await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
 const origin = 'http://127.0.0.1:' + server.address().port;
 let checks = 0;
 const check = (actual, message) => {assert.ok(actual, message); checks++;};
 try {
  for (const engine of (process.env.U5_TOOLS_ENGINES || 'chromium,firefox').split(',')) {
   process.env.U5_TEST_ENGINE = engine;
   const browser = await launchBrowser();
   try {
    await require('./classic-view-mode.cjs')(browser);
    for (const width of [340,375,768,1280]) for (const [lang,labels] of Object.entries(names)) {
     const context = await browser.newContext({viewport:{width,height:850}});
     const page = await context.newPage();
     const errors=[];page.on('pageerror',e=>errors.push(e.message));
     const article = origin + '/?c=example&l=' + lang + '&usetheotherlayout&x=mobile=on&q=a%20b';
     const start = article + (width === 375 ? '' : '&mobile=on') + '#example';
     await page.goto(start);
     await page.waitForSelector('[data-u5-mobile-icon="search"]');
     const controls = page.locator('#webapp_monafloat .u5-mobile-tool');
     check(await controls.count() === 3, 'Three toolbar controls');
     const geometry = await controls.evaluateAll(nodes=>nodes.map(node=>{const rect=node.getBoundingClientRect();return {x:rect.x,y:rect.y,width:rect.width,height:rect.height,svg:node.querySelectorAll('svg').length,radius:getComputedStyle(node).borderRadius};}));
     check(geometry.every(g=>g.width===44 && g.height===44 && g.svg===1 && g.radius==='0px 9px 9px 0px'), 'Real target sizes, outward corners and vector icons');
     check(geometry.every(g=>g.x===0 && g.x+g.width<=width), 'Tabs meet the screen edge and remain fully visible');
     assert.deepEqual(await palette(controls.nth(1)), ['rgb(255, 255, 255)', 'rgb(34, 34, 34)'], 'Desktop tab keeps its light palette'); checks++;
     const firstLink=await page.locator('#webapp_mona ul a').first().boundingBox();
     check(firstLink.x>=geometry[0].x+geometry[0].width,'Tabs do not overlap navigation text');
     check(geometry[1].y-geometry[0].y===52 && geometry[2].y-geometry[1].y===52,'Even spacing');
     for(let i=0;i<3;i++) assert.equal(await controls.nth(i).getAttribute('aria-label'),labels[i]);
     checks+=3;
     await page.locator('input[name="draft"]').fill('Still unsaved');
     check(await page.evaluate(()=>document.forms.kept.draft===window.originalDraft && window.originalDraft.value==='Still unsaved'), 'Form nodes and draft values retained');
     const href=await page.locator('[data-u5-mobile-icon="search"]').getAttribute('href');
     assert.equal(href,'?c=_search&q=kept&l='+lang+'&usetheotherlayout');checks++;
     await page.locator('#webapp_monaclose').focus();
     await page.keyboard.press('Tab');await page.keyboard.press('Shift+Tab');
     check(await page.locator('#webapp_monaclose').evaluate(e=>getComputedStyle(e).outlineWidth)==='3px','Visible keyboard focus');
     await page.keyboard.press('Space');
     await page.waitForFunction(()=>document.activeElement.id==='webapp_monalinka');
     check(await page.evaluate(()=>window.closeCount===1 && document.getElementById('webapp_mona').style.display==='none'),'Space activates original handler exactly once and restores focus');
     await page.locator('#webapp_monalinkabtm').click();
     await page.evaluate(()=>{const bar=document.getElementById('webapp_monafloat');bar.innerHTML=bar.innerHTML;});
     await page.locator('#webapp_monaclose').focus();await page.keyboard.press('Enter');
     check(await page.evaluate(()=>window.closeCount===2),'Keyboard survives toolbar rebuilding');
     await page.locator('#webapp_monalinka').click();
     if (width===375 && lang==='en') {
      await page.addScriptTag({url:origin+'/js/u5_scripts.js'});
      check(await page.locator('#'+ 'u5-mobile-tools-enhancement-style').count()===1,'Duplicate script has one stylesheet');
      await page.locator('#webapp_monaclose').focus();await page.keyboard.press('Enter');
      check(await page.evaluate(()=>window.closeCount===3),'Duplicate loading does not duplicate handlers');
      await page.locator('#webapp_monalinka').click();
      if(process.env.U5_TOOLS_SCREENSHOTS){fs.mkdirSync(process.env.U5_TOOLS_SCREENSHOTS,{recursive:true});await page.screenshot({path:path.join(process.env.U5_TOOLS_SCREENSHOTS,engine+'-mobile.png')});}
     }
     await Promise.all([page.waitForNavigation(),page.locator('#webapp_monafloat #webapp_monadesktop').click()]);
     await page.waitForSelector('[data-u5-mobile-icon="mobile"]');
     check((await context.cookies()).some(c=>c.name==='u5cmsfrcthsvw' && c.value==='desktop'),'Desktop switch keeps the original cookie contract');
     assert.equal(page.url(), article + '#example', 'Desktop switch preserves the query and fragment'); checks++;
     const phone=page.locator('.u5-mobile-return');
     assert.equal(await phone.getAttribute('aria-label'),labels[3]);checks++;
     await page.mouse.move(width-1,0);
     assert.deepEqual(await palette(phone), ['rgb(34, 34, 34)', 'rgb(255, 255, 255)'], 'Return tab has a white phone on anthracite'); checks++;
     const phoneBox=await phone.boundingBox();
     check(phoneBox.width===44 && phoneBox.height===44 && phoneBox.x===0,'Return tab meets the screen edge and remains fully visible');
     check(await phone.evaluate(e=>getComputedStyle(e).borderRadius)==='0px 9px 9px 0px','Return tab matches the menu tabs');
     if(process.env.U5_TOOLS_SCREENSHOTS && width===375 && lang==='en')await page.screenshot({path:path.join(process.env.U5_TOOLS_SCREENSHOTS,engine+'-desktop-return.png')});
     await phone.focus();await Promise.all([page.waitForNavigation(),page.keyboard.press('Enter')]);
     check((await context.cookies()).some(c=>c.name==='u5cmsfrcthsvw' && c.value==='mobile'),'Mobile return works with Enter');
     await page.waitForSelector('[data-u5-mobile-icon="desktop"]');
     assert.equal(page.url(), article + '#example', 'Mobile return reloads the document at the same fragment'); checks++;
     if(width===340){
      await page.waitForSelector('a[data-u5-mobile-icon="search"]');
      await Promise.all([page.waitForNavigation(),page.locator('a[data-u5-mobile-icon="search"]').click()]);
      const result=new URL(page.url());
      check(result.searchParams.get('c')==='_search' && result.searchParams.get('q')==='kept' && result.searchParams.get('l')===lang && result.searchParams.has('usetheotherlayout'),'Search activates its original URL');
     }
     check(errors.length===0,'No browser exceptions: '+errors.join('; '));
     await context.close();
    }
    const context=await browser.newContext({viewport:{width:375,height:850}});
    const page=await context.newPage();
    for(const mode of ['normal','design2026','nevermobile','responsive','responsive-class']){
     await page.goto(origin+'/?mode='+mode);
     await page.waitForTimeout(250);
     check(await page.locator('#u5-mobile-tools-enhancement-style').count()===0,mode+' is not styled');
     check(await page.locator('[data-u5-mobile-icon]').count()===0,mode+' controls are not changed');
    }
    const sectionUrl = origin+'/?mode=section#section';
    await page.goto(sectionUrl);
    const sectionAtTop = () => page.waitForFunction(() => Math.abs(document.getElementById('section').getBoundingClientRect().top) <= 1);
    await page.locator('[data-u5-mobile-icon="desktop"]').click();
    await page.waitForSelector('[data-u5-mobile-icon="mobile"]');
    await sectionAtTop();
    await page.locator('[data-u5-mobile-icon="mobile"]').click();
    await page.waitForSelector('[data-u5-mobile-icon="desktop"]');
    await sectionAtTop();
    assert.equal(page.url(), sectionUrl); checks++;
    await page.goto(origin+'/?edge=right&note=mobile=off&mobile=off#another');
    await context.addCookies([{name:'u5cmsfrcthsvw',value:'desktop',url:origin}]);
    await page.reload();await page.waitForSelector('.u5-mobile-return-right');
    const rightPhone=page.locator('.u5-mobile-return-right');
    const rightBox=await rightPhone.boundingBox();
    check(rightBox.x+rightBox.width===375 && rightBox.width===44 && rightBox.height===44,'A right-side return tab meets its original edge');
    check(await rightPhone.evaluate(e=>getComputedStyle(e).borderRadius)==='9px 0px 0px 9px','Right-side tab has mirrored outward corners');
    assert.deepEqual(await palette(rightPhone), ['rgb(34, 34, 34)', 'rgb(255, 255, 255)'], 'Right-side return uses the inverse palette'); checks++;
    await rightPhone.hover();
    assert.deepEqual(await palette(rightPhone), ['rgb(56, 56, 56)', 'rgb(255, 255, 255)'], 'The phone remains white on hover'); checks++;
    await Promise.all([page.waitForNavigation(),rightPhone.click()]);
    await page.waitForSelector('[data-u5-mobile-icon="desktop"]');
    assert.equal(page.url(), origin+'/?edge=right&note=mobile=off#another'); checks++;
    check((await context.cookies()).some(c=>c.name==='u5cmsfrcthsvw' && c.value==='mobile'),'Right-side return keeps its original action');
    for(const [alias,lang] of [['d','de'],['f','fr'],['i','it'],['e','en']]){
     await page.goto(origin+'/?l='+alias+'&mobile=on');await page.waitForSelector('[data-u5-mobile-icon="search"]');
     check(await page.locator('#webapp_monaclose').getAttribute('aria-label')===names[lang][0],'Legacy language alias '+alias);
    }
    await page.goto(origin+'/?mode=classic-guard&mobile=on');await page.waitForSelector('[data-u5-mobile-icon="search"]');
    check(await page.locator('style[data-u5-classic-tools="1"]').count()===1,'A reused stage guard does not disable classic tools');
    await page.goto(origin+'/?mobile=on');await page.waitForSelector('[data-u5-mobile-icon="search"]');
    await page.waitForTimeout(10200);
    await page.evaluate(()=>{const bar=document.getElementById('webapp_monafloat');bar.querySelector('a').parentElement.remove();bar.insertAdjacentHTML('beforeend','<div><a href="?c=_search&q=late">late search</a></div>');});
    await page.waitForSelector('a[data-u5-mobile-icon="search"]');
    check(await page.locator('a[data-u5-mobile-icon="search"]').getAttribute('href')==='?c=_search&q=late','Late controls are enhanced without changing their URL');
    await context.close();
    console.log(engine+': classic page tools passed; mobile, desktop return, five languages, four widths, keyboard, late rebuilds and excluded layouts');
   } finally {await browser.close();}
  }
  console.log('PASS '+checks+' browser checks');
 } finally {await new Promise(resolve=>server.close(resolve));}
}
run().catch(error=>{console.error(error);process.exitCode=1;});
