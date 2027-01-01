const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const {execFileSync}=require('node:child_process');
const {launchBrowser}=require(process.env.U5_DOCUMENTATION_SOURCE+'/tests/browser-runtime.cjs');

async function checkPanning(page,image) {
    const start=await image.boundingBox();
    // The arrows move the viewport, so the displayed picture travels the other way.
    for (const [key,axis,restore] of [
        ['ArrowRight','x',false],['ArrowDown','y',false],
        ['ArrowLeft','x',true],['ArrowUp','y',true],
    ]) {
        await page.keyboard.press(key);
        await page.waitForFunction(({axis,initial,restore})=>{
            const img=document.querySelector('.fancybox-slide--complete .fancybox-image');
            if (!img || window.jQuery.fancybox.getInstance().isAnimating ||
                img.parentElement.getAnimations().some(animation=>animation.playState==='running')) return false;
            const delta=img.getBoundingClientRect()[axis]-initial;
            // One key press must move the image exactly once, even after deferred initialisation.
            return Math.abs(delta - (restore ? 0 : -48)) <= 1;
        },{axis,initial:start[axis],restore},{timeout:5000});
    }
    const end=await image.boundingBox();
    assert.ok(Math.abs(end.x-start.x)<=1 && Math.abs(end.y-start.y)<=1,'Opposite arrows restore the view');
}

// The same rendered button, picture and viewport reproduce the old release
// and exercise the new script. Compare with the visible controls, never with
// dimensions reported by the gesture handler itself.
async function checkImageEdges(page, origin, {caption, touch=false, baseline=false}) {
    const width=touch ? 390 : 1200;
    await page.setViewportSize({width,height:800});
    await page.goto(origin+'/index.php?c=docimagezoom&l=en&mobile='+(touch?'on':'off'));
    const trigger=page.getByRole('button',{name:'Workshop map',exact:true}).first();
    if (caption!==undefined) {
        await trigger.evaluate((button,value)=>{
            if (value) button.dataset.caption=encodeURIComponent(value);
            else button.removeAttribute('data-caption');
        },caption);
    }
    await trigger.press('Enter');
    const dialog=page.getByRole('dialog',{name:'Workshop map'});
    const image=dialog.locator('.fancybox-slide--complete .fancybox-image');
    await image.waitFor({state:'visible',timeout:5000});
    const fit=await image.boundingBox();
    const controls=await dialog.locator('.fancybox-toolbar').boundingBox();
    const label=dialog.locator('.fancybox-caption');
    const labelled=await dialog.evaluate(el=>el.classList.contains('fancybox-show-caption'));
    assert.equal(labelled,caption!=='');
    const lower=labelled ? (await label.boundingBox()).y : page.viewportSize().height;
    if (caption) assert.equal(await label.getByText('Level two',{exact:false}).count(),1);
    const upper=controls.y+controls.height;
    const zoom=dialog.getByRole('button',{name:'Zoom',exact:true});
    await zoom.press('Enter');
    await page.waitForFunction(()=>{
        const img=document.querySelector('.fancybox-slide--complete .fancybox-image');
        return img && !window.jQuery.fancybox.getInstance().isAnimating &&
            Math.abs(img.getBoundingClientRect().width-img.naturalWidth)<1;
    },null,{timeout:5000});
    const actual=await image.boundingBox();
    assert.ok(actual.width>fit.width+1 && actual.height>800);
    async function drag(from,to) {
        const x=width/2;
        if (touch) {
            // Send the one-finger sequence through the browser's touch event
            // path. This is a synthetic gesture, not a physical device test.
            const point=y=>({identifier:1,clientX:x,clientY:y});
            await image.dispatchEvent('touchstart',{touches:[point(from)]});
            await image.dispatchEvent('touchmove',{touches:[point(to)]});
            await image.dispatchEvent('touchend',{touches:[],changedTouches:[point(to)]});
        } else {
            await page.mouse.move(x,from);
            await page.mouse.down();
            await page.mouse.move(x,to,{steps:8});
            await page.mouse.up();
        }
        await page.waitForFunction(()=>{
            const content=document.querySelector('.fancybox-slide--complete .fancybox-content');
            return content && !content.style.transitionDuration &&
                !content.getAnimations().some(animation=>animation.playState==='running');
        },null,{timeout:5000});
        return image.boundingBox();
    }
    const end=await drag(620,70);
    const bottom=end.y+end.height;
    if (baseline) {
        assert.ok(lower<bottom-1 && Math.abs(bottom-800)<=1,JSON.stringify({bottom,lower}));
    } else {
        assert.ok(Math.abs(bottom-lower)<=1,JSON.stringify({bottom,lower}));
        await zoom.press('ArrowDown');
        assert.ok(Math.abs((await image.boundingBox()).y-end.y)<=1,'Down cannot uncover another row');
        const start=await drag(70,620);
        assert.ok(Math.abs(start.y-upper)<=1,JSON.stringify({top:start.y,upper}));
        await zoom.press('ArrowUp');
        assert.ok(Math.abs((await image.boundingBox()).y-start.y)<=1,'Up cannot uncover another row');
    }
    await zoom.press('Space');
    await page.waitForFunction(target=>{
        const img=document.querySelector('.fancybox-slide--complete .fancybox-image');
        return img && !window.jQuery.fancybox.getInstance().isAnimating &&
            Math.abs(img.getBoundingClientRect().width-target)<1;
    },fit.width,{timeout:5000});
    await page.keyboard.press('Escape');
    await dialog.waitFor({state:'detached',timeout:5000});
    assert.ok(await trigger.evaluate(el=>el===document.activeElement));
    console.log('Image edge comparison', {baseline,touch,upper,lower,bottom});
}

async function checkImageControls(page, dialog) {
    assert.equal(await dialog.getAttribute('role'),'dialog');
    assert.equal(await dialog.getAttribute('aria-modal'),'true');
    assert.equal(await dialog.getAttribute('aria-label'),'Workshop map');
    const close=dialog.getByRole('button',{name:'Close',exact:true});
    const zoom=dialog.getByRole('button',{name:'Zoom',exact:true});
    const checkFocus=async control=>{
        assert.equal(await control.count(),1);
        const state=await control.evaluate(b=>({
            focused:b===document.activeElement,disabled:b.disabled,active:document.activeElement.className
        }));
        assert.ok(state.focused && !state.disabled,JSON.stringify(state));
    };
    // Only the zoom and close controls are available for a single large picture.
    await checkFocus(close);
    const switcher=page.locator('#webapp_monadesktop:visible').first();
    if (await switcher.count()) {
        const box=await switcher.boundingBox();
        const x=Math.min(page.viewportSize().width-1,Math.max(0,box.x+box.width/2));
        const y=box.y+box.height/2;
        assert.ok(await dialog.evaluate((d,p)=>d.contains(document.elementFromPoint(p.x,p.y)),{x,y}),
            'The classic view switch must stay behind the open picture');
    }
    assert.equal(await dialog.locator('.fancybox-navigation button:visible').count(),0);
    await page.keyboard.press('Tab');
    await checkFocus(zoom);
    await page.keyboard.press('Shift+Tab');
    await checkFocus(close);
    await page.keyboard.press('Shift+Tab');
    await checkFocus(zoom);

    const image=dialog.locator('.fancybox-slide--complete .fancybox-image');
    const [fit,actual]=await image.evaluate(img=>[img.getBoundingClientRect().width,img.naturalWidth]);
    assert.ok(fit>0 && actual>fit+1,'The fixture must allow a second level of magnification');
    for (const [key,width] of [['Enter',actual],['Space',fit]]) {
        await page.keyboard.press(key);
        await page.waitForFunction(target=>{
            const img=document.querySelector('.fancybox-slide--complete .fancybox-image');
            return img && !window.jQuery.fancybox.getInstance().isAnimating &&
                Math.abs(img.getBoundingClientRect().width-target)<1;
        },width,{timeout:5000});
        if (key==='Enter') await checkPanning(page,image);
        await checkFocus(zoom);
    }
    await page.keyboard.press('Tab');
    await checkFocus(close);
    await page.keyboard.press('Enter');
}

(async()=>{
    const origin=process.env.U5_DOCUMENTATION_ORIGIN,site=process.env.U5_DOCUMENTATION_SITE;
    const observations=[];
    const passed=name=>{observations.push({case:name,passed:true});console.log('PASS '+name);};
    const sql=expression=>JSON.parse(execFileSync(process.env.U5_TEST_PHP||'php',[
        '-d','mysqli.default_port='+process.env.U5CMS_TEST_PORT,'-r',
        "$_SERVER['REQUEST_URI']='/';$_SERVER['HTTP_HOST']='localhost';require 'connect.inc.php';"+expression,
    ],{cwd:site,encoding:'utf8'}));
    const count=()=>sql("$r=mysql_fetch_row(mysql_query(\"SELECT COUNT(*) FROM formdata WHERE formname='docform'\"));echo json_encode((int)$r[0]);");
    const browser=await launchBrowser();
    const context=await browser.newContext({ignoreHTTPSErrors:true});
    await context.route('**/*',route=>['localhost','127.0.0.1'].includes(new URL(route.request().url()).hostname)?route.continue():route.abort());
    const page=await context.newPage();page.on('dialog',dialog=>dialog.dismiss());
    try {
        if (process.argv.includes('--check-old-image-pan')) {
            await checkImageEdges(page,origin,{baseline:true});
            passed('12.10.56 lets the caption obscure the bottom of a dragged picture');
            return;
        }
        if (process.argv.includes('--check-old-image-zoom')) {
            for (const [mode,width] of [['off',1200],['on',390]]) {
                await page.setViewportSize({width,height:800});
                await page.goto(origin+'/index.php?c=docimagezoom&l=en&mobile='+mode);
                await page.waitForFunction(()=>getComputedStyle(document.documentElement).opacity==='1');
                const triggers=page.locator('dt[data-fancybox]').filter({has:page.locator('img[alt="Workshop map"]')});
                assert.equal(await triggers.count(),6);
                assert.ok(await triggers.evaluateAll(items=>items.every(el=>el.tabIndex===-1)));
                await triggers.first().locator('img').click();
                const dialog=page.locator('.fancybox-container');
                await dialog.locator('.fancybox-slide--complete .fancybox-image').waitFor({state:'visible',timeout:5000});
                assert.equal(await dialog.count(),1);
                assert.match(await dialog.locator('.fancybox-caption').textContent(),/North entrance/);
                await page.keyboard.press('Escape');
                await dialog.waitFor({state:'detached',timeout:5000});
                assert.ok(await triggers.first().evaluate(el=>!el.contains(document.activeElement)));
                passed('12.10.54 reproduces six skipped triggers and lost focus after Escape at '+width+' px');
            }
            return;
        }
        await page.goto(origin+'/index.php?c=doclesson&l=en');
        assert.equal(await page.getByRole('heading',{name:'A small workshop',level:1,exact:true}).count(),1);
        assert.equal(await page.getByRole('heading',{name:'Reusable content',level:2,exact:true}).count(),1);
        assert.ok(Number(await page.getByText('precise words',{exact:true}).evaluate(element=>getComputedStyle(element).fontWeight))>=600);
        passed('The worked source produces the intended heading levels and inline emphasis');
        assert.equal(await page.locator('#literal-markers').innerText(),'[b]Keep these markers[/]');
        passed('Encoded brackets display CMS markers verbatim inside an HTML section');
        assert.match(await page.locator('#included-html').innerText(),/A reusable opening\./);
        assert.equal(await page.getByRole('link',{name:'Open the fragment',exact:true}).count(),1);
        passed('An inclusion renders content, while a labelled reference renders a link');
        await page.goto(origin+'/index.php?c=docfallback&l=en');
        assert.match(await page.locator('body').innerText(),/Fallback text from the first language\./);
        passed('An empty language field can display fallback content rather than an empty page');
        await page.goto(origin+'/index.php?c=docform&l=en');
        assert.equal(await page.getByLabel('Your name',{exact:true}).count(),1);
        assert.equal(await page.getByRole('button',{name:'Register for the workshop',exact:true}).count(),1);
        passed('The form markers produce a usable labelled HTML field and submit control');
        const form=await page.locator('form[name="u5form"]').evaluate(f=>({action:f.action,values:Object.fromEntries(new FormData(f))}));
        const missing=await context.request.post(form.action,{form:{...form.values,participant_mandatory:''}});
        assert.equal(count(),0);assert.match(await missing.text(),/mandatory|Please|fill|Required/i);
        passed('An empty mandatory field is rejected before a record is inserted');
        const foreign=await context.request.post(form.action,{form:{...form.values,participant_mandatory:'A visitor',unexpected_field:'outside the declared form'}});
        assert.match(await foreign.text(),/Data cannot be saved/);assert.equal(count(),0);
        passed('A field absent from the stored form is rejected without writing a record');
        const participant='Zürich – 東京 🙂';await page.getByLabel('Your name',{exact:true}).fill(participant);
        await page.getByRole('button',{name:'Register for the workshop',exact:true}).click();
        await page.waitForFunction(()=>document.getElementById('submission-status').textContent==='Your registration was saved.');
        assert.equal(count(),1);
        passed('A successful browser submission invokes its callback and inserts exactly one record');
        await context.request.post(origin+'/loginsave.php?u=/u5admin/formdata2.php?n=docform',{form:{u:'alice@example.org',p:process.env.U5CMS_FIXTURE_PASSWORD}});
        const exported=await context.request.get(origin+'/u5admin/formdata2csv.php?n=docform&f=&s=1');
        assert.equal(exported.status(),200);assert.ok((await exported.text()).includes(participant));
        passed('The actual CSV export preserves accented, CJK and supplementary Unicode characters');
        await page.goto(origin+'/u5admin/formdata2.php?n=docform&f=&s=1');
        const displayed=await page.locator('body').evaluate(body=>body.innerText+'\n'+Array.from(body.querySelectorAll('input,textarea')).map(field=>field.value).join('\n'));
        assert.ok(displayed.includes(participant));passed('The actual backend data view renders the submitted Unicode value');
        const watermark=path.join(site,'fileversions/lastindex.txt');
        const before=fs.existsSync(watermark)?fs.readFileSync(watermark,'utf8'):null;
        const response=await context.request.get(origin+'/indexer.php?n=docsearch',{headers:{'X-U5-Background-Work':'1','Accept':'application/json'}});
        assert.equal(response.status(),200);const state=await response.json();assert.equal(state.state,'done');
        await page.goto(origin+'/index.php?c=_search&l=en&q=atlasquartz');
        assert.ok(await page.locator('a[href*="c=docsearch"]').count()>0);
        passed('A named index update makes the exercise page discoverable by its unique text');
        await page.locator('a[href*="c=docsearch"]').first().click();
        assert.equal(new URL(page.url()).searchParams.get('c'), 'docsearch');
        // A saved search destination must retain its query across language changes.
        await page.goto(origin + '/index.php?c=docsearch&l=en&q=atlasquartz&view=Gen%C3%A8ve');
        const firstLanguage = page.locator('link[rel="alternate"][hreflang]').first();
        const language = await firstLanguage.getAttribute('hreflang');
        assert.ok(language && language !== 'en');
        const alternative = new URL(await firstLanguage.getAttribute('href'));
        assert.equal(alternative.origin, origin);
        assert.equal(alternative.searchParams.get('l'), language);
        assert.equal(alternative.searchParams.get('q'), 'atlasquartz');
        assert.equal(alternative.searchParams.get('view'), 'Genève');
        await page.goto(alternative.href);
        assert.ok((await page.locator('body').innerText()).includes('A search exercise.'));
        const back = await page.locator('link[rel="alternate"][hreflang="en"]').getAttribute('href');
        await page.goto(back);
        assert.ok((await page.locator('body').innerText()).includes('The atlasquartz workshop begins here.'));
        passed('Published alternate links open both translated pages and retain the saved search');
        await page.goto(origin + '/index.php?c=docsearch&l=en&q=formerworkshopname');
        assert.ok((await page.locator('body').innerText()).includes('The atlasquartz workshop begins here.'));
        assert.equal(await page.locator('.hitshilite:visible').count(), 0);
        await page.evaluate(() => window.openshowblocks());
        assert.equal(await page.evaluate(() => window.scrollY), 0);
        passed('A saved search destination with no remaining match stays at the top without an exception');
        assert.equal(fs.existsSync(watermark)?fs.readFileSync(watermark,'utf8'):null,before);
        passed('A named update leaves the last completed full-rebuild watermark unchanged');
        // Each standard layout uses the same image. Focus must return to the exact occurrence.
        for (const [mobile,width] of [['off',1200],['on',390]]) {
            await page.setViewportSize({width,height:800});
            await page.goto(origin+'/index.php?c=docimagezoom&l=en&mobile='+mobile);
            await page.waitForFunction(()=>getComputedStyle(document.documentElement).opacity==='1');
            assert.equal(await page.getByText('Map caption',{exact:true}).count(),6);
            const script = page.locator('script[src*="js/u5_scripts.js"]');
            const revision = require('node:crypto').createHash('sha256')
                .update(fs.readFileSync(path.join(site,'js/u5_scripts.js'))).digest('hex').slice(0,12);
            assert.equal(new URL(await script.getAttribute('src'), page.url()).search, '?u5tools='+revision);
            const buttons=page.getByRole('button',{name:'Workshop map',exact:true});
            assert.equal(await buttons.count(),6);
            await buttons.first().focus();
            for (let index=0;index<6;index++) {
                if (index) await page.keyboard.press('Tab');
                const button=buttons.nth(index);
                assert.ok(await button.evaluate(b=>b===document.activeElement && b.type==='button' && b.tabIndex===0));
                if (index%3===2) await button.locator('img').click();
                else await page.keyboard.press(index%3===0?'Enter':'Space');
                const dialog=page.locator('.fancybox-container');
                await dialog.locator('.fancybox-slide--complete .fancybox-image').waitFor({state:'visible',timeout:5000});
                assert.equal(await dialog.count(),1);
                assert.match(await dialog.locator('.fancybox-caption').textContent(),/North entrance/);
                if (index===0) await checkImageControls(page,dialog);
                else if (index%3===2) await dialog.locator('[data-fancybox-close]:visible').first().click();
                else await page.keyboard.press('Escape');
                await dialog.waitFor({state:'detached',timeout:5000});
                assert.ok(await button.evaluate(b=>b===document.activeElement));
            }
            passed('Standard images support keyboard and pointer activation, focus cycling, zoom, panning and focus return in the '+(mobile==='on'?'mobile':'desktop')+' view');
        }
        await checkImageEdges(page,origin,{});
        await checkImageEdges(page,origin,{caption:''});
        if (browser.browserType().name()==='chromium') {
            await checkImageEdges(page,origin,{caption:'North entrance<br>Level two',touch:true});
        }
        passed('The image edges remain reachable with and without a caption after dragging');
        // A separate viewer can supply its own toolbar, name and focus contract on the same page.
        await page.goto(origin+'/index.php?c=docimagezoom&l=de#content');
        const first=page.locator('button.u5-image-zoom').first();
        await first.waitFor({state:'visible'});
        assert.equal(await first.locator('img').getAttribute('title'),'zum Vergrössern klicken');
        await first.press('Enter');
        const standard=page.getByRole('dialog',{name:'Workshop map'});
        await standard.locator('.fancybox-slide--complete .fancybox-image').waitFor({state:'visible',timeout:5000});
        assert.ok(await standard.getByRole('button',{name:'Schliessen'}).evaluate(b=>b===document.activeElement));
        await page.keyboard.press('Escape');
        await standard.waitFor({state:'detached',timeout:5000});
        assert.ok(await first.evaluate(b=>b===document.activeElement));
        assert.equal(new URL(page.url()).hash,'#content');
        await first.evaluate(b=>{
            window.jQuery.fancybox.open({src:b.dataset.src,type:'image',opts:{
                buttons:['close'],baseClass:'example-view',animationEffect:false,backFocus:false,
                afterShow(box) {
                    box.$refs.container.attr('aria-label','Drawing');
                    box.$refs.toolbar.find('[data-fancybox-close]').attr('aria-label','Dismiss').trigger('focus');
                },
                afterClose() { b.focus(); }
            }});
        });
        const custom=page.getByRole('dialog',{name:'Drawing'});
        await custom.locator('.fancybox-slide--complete .fancybox-image').waitFor({state:'visible',timeout:5000});
        assert.equal(await page.locator('.fancybox-container').count(),1);
        assert.equal(await page.locator('.u5-image-dialog').count(),0);
        assert.equal(await custom.locator('.fancybox-toolbar').getByRole('button').count(),1);
        const dismiss=custom.getByRole('button',{name:'Dismiss'});
        assert.equal(await custom.locator('.fancybox-navigation button:visible').count(),0);
        for (const key of ['Tab','Shift+Tab']) {
            await page.keyboard.press(key);
            assert.ok(await dismiss.evaluate(b=>b===document.activeElement));
        }
        await page.keyboard.press('Escape');
        await custom.waitFor({state:'detached',timeout:5000});
        assert.ok(await first.evaluate(b=>b===document.activeElement));
        passed('Localised image titles, fragments and independent image controls survive opening and closing');
        // A two-picture gallery must still offer navigation in both directions.
        await first.evaluate(b=>{
            const item=caption=>({src:b.dataset.src,type:'image',opts:{caption}});
            window.jQuery.fancybox.open([item('Upper floor'),item('Lower floor')],{
                animationEffect:false,transitionEffect:false,idleTime:false
            });
        });
        const gallery=page.locator('.fancybox-container');
        await gallery.locator('.fancybox-slide--complete .fancybox-image').waitFor({state:'visible',timeout:5000});
        assert.equal(await gallery.locator('.fancybox-navigation button:visible').count(),2);
        for (const [direction,caption] of [['next','Lower floor'],['prev','Upper floor']]) {
            await gallery.locator('[data-fancybox-'+direction+']').click({timeout:5000});
            await gallery.locator('.fancybox-caption').getByText(caption,{exact:true}).waitFor({state:'visible',timeout:5000});
        }
        await page.keyboard.press('Escape');
        await gallery.waitFor({state:'detached',timeout:5000});
        passed('Gallery arrows still move between pictures in both directions');
        // A template may defer the two vendor scripts while loading the CMS script in the head.
        const trigger=await first.evaluate(b=>b.outerHTML);
        const deferred=origin+'/deferred-images.html';
        await page.route(deferred,route=>route.fulfill({contentType:'text/html',body:`<!doctype html>
            <html lang="en"><head><link rel="stylesheet" href="js/jquery.fancybox.min.css">
            <script defer src="js/jquery.js"></script>
            <script defer src="js/jquery.fancybox.min.js"></script>
            <script src="js/u5_scripts.js"></script></head><body>${trigger}</body></html>`}),{times:1});
        await page.goto(deferred);
        const deferredButton=page.getByRole('button',{name:'Workshop map',exact:true});
        await deferredButton.press('Enter');
        const deferredDialog=page.locator('.fancybox-container');
        await deferredDialog.locator('.fancybox-slide--complete .fancybox-image').waitFor({state:'visible',timeout:5000});
        await checkImageControls(page,deferredDialog);
        await deferredDialog.waitFor({state:'detached',timeout:5000});
        assert.ok(await deferredButton.evaluate(b=>b===document.activeElement));
        passed('Standard zoom keeps its name, controls and focus when jQuery and Fancybox are deferred');
        fs.writeFileSync(path.join(process.env.U5_DOCUMENTATION_OUTPUT,'content-observations.json'),JSON.stringify({checks:observations.length,cases:observations},null,2));
    } finally {await context.close();await browser.close();}
})().catch(error=>{console.error(error.stack);process.exitCode=1;});
