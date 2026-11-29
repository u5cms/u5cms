const assert=require('node:assert/strict');
const {execFileSync}=require('node:child_process');
const {launchBrowser}=require('./browser-runtime.cjs');
const origin=process.env.U5_COMPOSER_ORIGIN;
const room="Bob Genève 東京 🙂";
function db(command){return JSON.parse(execFileSync('php',['-d','mysqli.default_port='+process.env.U5CMS_TEST_PORT,process.env.U5_COMPOSER_SNAPSHOT,...(command?[command]:[])],{cwd:process.env.U5_COMPOSER_SITE,encoding:'utf8'}));}
const answers=rows=>rows.filter(r=>r.formname==='df!room!rdr');
const definitions=rows=>rows.filter(r=>r.formname==='df!room!edit');
async function main(){
 for(const engine of ['chromium','firefox']){
  process.env.U5_TEST_ENGINE=engine;const browser=await launchBrowser();db('reset');
  const contexts=[];
  async function actor(user){
   const context=await browser.newContext({httpCredentials:{username:user,password:process.env.U5CMS_FIXTURE_PASSWORD}});
   await context.route('**/*',route=>new URL(route.request().url()).origin===origin?route.continue():route.abort());
   contexts.push(context);const page=await context.newPage();page.on('dialog',d=>d.dismiss());return {context,page};
  }
  async function open(page,name,lang='de'){const r=await page.goto(origin+'/index.php?c='+name+'&l='+lang);assert.equal(r.status(),200);return r;}
  async function submit(page,button,endpoint,destination){
   const response=page.waitForResponse(r=>new URL(r.url()).pathname==='/'+endpoint&&r.request().method()==='POST');
   await page.getByRole('button',{name:button,exact:true}).click();assert.equal((await response).status(),200);
   if(destination)await page.waitForURL(u=>u.searchParams.get('c')===destination);
  }
  async function newDefinition(page,field){
   await open(page,'df!room!design');await page.getByRole('link',{name:'Add a question',exact:true}).click();
   await page.locator('[name=position_mandatory]').fill(field.position);
   await page.locator('[name=name_mandatory]').fill(field.name);
   await page.locator('[name=label]').fill(field.label);await page.locator('[name=type]').selectOption(field.type);
   await page.locator('[name=attributes]').fill(field.attributes||'');await page.locator('[name=values]').fill(field.values||'');
   await submit(page,'Save question','formsave.php','df!room!design');
  }
  async function questionLink(page,key){
   await open(page,'df!room!design');const row=page.getByRole('row').filter({has:page.getByRole('cell',{name:key,exact:true})});
   assert.equal(await row.count(),1);return new URL(await row.getByRole('link',{name:'Edit',exact:true}).getAttribute('href'),page.url()).href;
  }
  async function editDefinition(page,href,key){
   await page.goto(href);await page.waitForFunction(k=>document.forms.u5form?.name_mandatory?.value===k&&Number(document.forms.u5form.firstsaverwins.value)>0,key);
   assert.equal(new URL(page.url()).pathname,'/formdataedit.php');
  }
  async function loadAnswer(page,expected,lang='de'){
   await open(page,'df!room!rdr',lang);
   await page.waitForFunction(value=>document.forms.u5form&&new URL(document.forms.u5form.action).searchParams.has('o')&&document.forms.u5form.N_room_mandatory.value===value,expected);
  }
  try{
   const alice=await actor('auditadmin'),bob=await actor('bob'),clara=await actor('clara');
   const initial=[
    {position:'10',name:'room_mandatory',label:'Raum|||Salle|||Room',type:'INPUT',attributes:'type="text" maxlength="100"'},
    {position:'20',name:'condition_mandatory',label:'Zustand|||État|||Condition',type:'SELECT',values:'Offen==open|Fertig==done|||Ouvert==open|Terminé==done|||Open==open|Done==done'},
    {position:'30',name:'accessnotes',label:'Notiz|||Note|||Note',type:'TEXTAREA',values:'DEFAULT MUST NOT FILL A SAVED EMPTY FIELD',attributes:'rows="3"'}
   ];
   for(const field of initial)await newDefinition(alice.page,field);
   assert.equal(definitions(db()).filter(r=>Number(r.status)===1).length,3);
   await loadAnswer(bob.page,'');
   assert.equal(await bob.page.locator('[name=N_accessnotes]').inputValue(),'DEFAULT MUST NOT FILL A SAVED EMPTY FIELD');
   await bob.page.locator('[name=N_room_mandatory]').fill(room);await bob.page.locator('[name=N_condition_mandatory]').selectOption('open');await bob.page.locator('[name=N_accessnotes]').fill('');
   await submit(bob.page,'Save handover','formsave.php','df!room!pub');assert.ok((await bob.page.locator('dl').innerText()).includes(room));
   const firstBob=answers(db()).find(r=>r.author==='bob'&&Number(r.status)===1);assert.ok(firstBob);
   await loadAnswer(clara.page,'');await clara.page.locator('[name=N_room_mandatory]').fill('Clara Zürich');await clara.page.locator('[name=N_condition_mandatory]').selectOption('done');await clara.page.locator('[name=N_accessnotes]').fill('Clara only');
   await submit(clara.page,'Save handover','formsave.php','df!room!pub');
   const oldBob=await bob.context.newPage(),staleBob=await bob.context.newPage();for(const p of [oldBob,staleBob]){p.on('dialog',d=>d.dismiss());await loadAnswer(p,room);assert.equal(await p.locator('[name=N_accessnotes]').inputValue(),'');}
   const href=await questionLink(alice.page,'condition_mandatory');
   const staleDesigner=await alice.context.newPage();staleDesigner.on('dialog',d=>d.dismiss());await editDefinition(staleDesigner,href,'condition_mandatory');
   const beforeDefinitionChange=answers(db());
   await editDefinition(alice.page,href,'condition_mandatory');
   await alice.page.locator('[name=position_mandatory]').fill('5');
   await alice.page.locator('[name=label]').fill('Neuer Zustand|||Nouvel état|||New condition');
   await alice.page.locator('[name=values]').fill('Offen==open|Fertig==done|Später==later|||Ouvert==open|Terminé==done|Plus tard==later|||Open==open|Done==done|Later==later');
   await alice.page.waitForTimeout(1200);await submit(alice.page,'Save question','editformsave.php','df!room!design');
   const afterDefinitionEdit=db();await staleDesigner.locator('[name=label]').fill('STALE DESIGN MUST NOT WIN');
   await submit(staleDesigner,'Save question','editformsave.php');assert.deepEqual(db(),afterDefinitionEdit);await staleDesigner.close();
   await newDefinition(alice.page,{position:'40',name:'keycount',label:'Schlüssel|||Clés|||Keys',type:'INPUT',attributes:'type="number" min="0" max="20"'});
   assert.deepEqual(answers(db()),beforeDefinitionChange);
   const access=await bob.context.request.get(alice.page.url());assert.equal(access.status(),401);
   const forbidden=await bob.context.request.get(new URL('/formdataedit.php',href).href+new URL(href).search);assert.equal(forbidden.status(),401);
   // Finishing a form opened before a non-breaking definition change remains allowed.
   await oldBob.locator('[name=N_accessnotes]').fill('Begonnen; Genève');await oldBob.waitForTimeout(1200);
   await submit(oldBob,'Save handover','formsave.php','df!room!pub');
   await loadAnswer(bob.page,room,'fr');assert.equal(await bob.page.locator('[name=N_accessnotes]').inputValue(),'Begonnen; Genève');assert.equal(await bob.page.locator('[name=N_keycount]').inputValue(),'');
   assert.equal(await bob.page.locator('[name=N_condition_mandatory]').inputValue(),'open');
   assert.deepEqual(await bob.page.locator('[name=N_condition_mandatory] option').evaluateAll(es=>es.map(e=>[e.value,e.textContent])),[['',''],['open','Ouvert'],['done','Terminé'],['later','Plus tard']]);
   const order=await bob.page.locator('.df-question input,.df-question select,.df-question textarea').evaluateAll(es=>es.map(e=>e.name));
   assert.deepEqual(order,['N_condition_mandatory','N_room_mandatory','N_accessnotes','N_keycount']);
   await bob.page.locator('[name=N_condition_mandatory]').selectOption('later');await bob.page.locator('[name=N_keycount]').fill('2');await bob.page.locator('[name=N_accessnotes]').fill("Genève; O'Connor & Zürich");await bob.page.waitForTimeout(1200);
   await submit(bob.page,'Save handover','formsave.php','df!room!pub');
   const stored=db();await staleBob.locator('[name=N_room_mandatory]').fill('STALE ANSWER MUST NOT WIN');await submit(staleBob,'Save handover','formsave.php');assert.deepEqual(db(),stored);await staleBob.close();
   await loadAnswer(bob.page,room,'de');assert.equal(await bob.page.locator('[name=N_keycount]').inputValue(),'2');assert.equal(await bob.page.locator('[name=N_condition_mandatory]').inputValue(),'later');assert.equal(await bob.page.locator('[name=N_accessnotes]').inputValue(),"Genève; O'Connor & Zürich");
   await bob.page.locator('[name=N_keycount]').fill('19');await bob.page.close();assert.deepEqual(db(),stored);
   const reopened=await bob.context.newPage();await loadAnswer(reopened,room,'fr');assert.equal(await reopened.locator('[name=N_keycount]').inputValue(),'2');
   await clara.page.goto(origin+'/index.php?c=df!room!pub&l=fr&id='+firstBob.id+'&user=bob');const publicText=await clara.page.locator('dl').innerText();assert.ok(publicText.includes('Clara Zürich'));assert.ok(!publicText.includes(room));
   const csv=await alice.context.request.get(origin+'/u5admin/formdata2csv.php?n=df!room!rdr&f=&s=1');assert.equal(csv.status(),200);const text=await csv.text();
   for(const expected of [room,'Clara Zürich','later','N_keycount',"Genève,. O'Connor & Zürich"])assert.ok(text.includes(expected),{expected,text});
   for(const forbidden of ['STALE ANSWER MUST NOT WIN','STALE DESIGN MUST NOT WIN','DEFAULT MUST NOT FILL A SAVED EMPTY FIELD'])assert.ok(!text.includes(forbidden));
   const rows=answers(db());assert.equal(rows.filter(r=>Number(r.status)===1).length,2);assert.equal(rows.filter(r=>Number(r.status)===6).length,2);
   assert.equal(rows.filter(r=>r.author==='bob').length,3);assert.equal(rows.filter(r=>r.author==='clara').length,1);
   assert.ok(rows.some(r=>Number(r.status)===6&&r.author==='bob'&&r.head===firstBob.head&&r.data===firstBob.data&&r.time===firstBob.time));
   assert.ok(rows.every(r=>!Buffer.from(r.head,'hex').toString('latin1').includes('u5cms_formversion')));
   console.log('COMPOSER_EVOLUTION_PASS '+JSON.stringify({revision:process.env.U5_AUDIT_REVISION,engine,definitionUI:true,answersUnchangedByDefinitions:true,allowedOldFormCompleted:true,staleDefinitionRejected:true,staleAnswerRejected:true,independentReaders:true,translatedStableCodes:true,discardPreserved:true,csvMatched:true,originalHistoryPayload:true,answerRows:rows.length,acceptedPOSTs:9,rejectedStalePOSTs:2}));
  }finally{for(const c of contexts)await c.close();await browser.close();}
 }
}
main().catch(e=>{console.error(e);process.exitCode=1;});
