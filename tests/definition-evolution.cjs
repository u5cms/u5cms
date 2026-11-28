const assert=require('node:assert/strict');
const {execFileSync}=require('node:child_process');
const {launchBrowser}=require('./browser-runtime.cjs');
function db(command,kind){return JSON.parse(execFileSync('php',['-d','mysqli.default_port='+process.env.U5CMS_TEST_PORT,process.env.U5_PREFILL_SNAPSHOT,...(command?[command,kind]:[])],{cwd:process.env.U5_PREFILL_SITE,encoding:'utf8'}));}
async function main(){
for(const engine of ['chromium','firefox']){
 process.env.U5_TEST_ENGINE=engine;const browser=await launchBrowser();
 try{for(const kind of ['shared','personal']){
  db('reset',kind);const origin=process.env.U5_PREFILL_ORIGIN;
  const context=await browser.newContext({httpCredentials:{username:'auditadmin',password:process.env.U5CMS_FIXTURE_PASSWORD}});
  await context.route('**/*',r=>new URL(r.request().url()).origin===origin?r.continue():r.abort());
  const old=await context.newPage();old.on('dialog',d=>d.dismiss());
  const open=async(page,lang='de')=>{await page.goto(origin+'/index.php?c=prefillaudit&l='+lang);await page.waitForFunction(()=>document.forms.u5form.title_mandatory.value.startsWith('Saved Genève')||document.forms.u5form.title_mandatory.value.startsWith('Updated Genève'));};
  await open(old);assert.equal(await old.locator('[name=state]').inputValue(),'open');assert.equal(await old.locator('[name=optional]').inputValue(),'');
  const before=db();db('evolve',kind);assert.deepEqual(db(),before);
  const page=await context.newPage();page.on('dialog',d=>d.dismiss());await open(page,'fr');
  assert.equal(await page.locator('[name=state]').inputValue(),'open');
  assert.deepEqual(await page.locator('[name=state] option').evaluateAll(es=>es.map(e=>[e.value,e.textContent])),[['open','Ouvert'],['done','Terminé'],['later','Plus tard']]);
  assert.equal(await page.locator('[name=added]').inputValue(),'');assert.equal(await page.locator('[name=optional]').inputValue(),'');
  await page.locator('[name=title_mandatory]').fill('Updated Genève Müller');await page.locator('[name=state]').selectOption('later');await page.locator('[name=added]').fill("O'Connor & Zürich");
  await page.waitForTimeout(1200);
  const saved=page.waitForResponse(r=>new URL(r.url()).pathname==='/formsave.php');await page.getByRole('button',{name:'Save',exact:true}).click();assert.equal((await saved).status(),200);
  const after=db();assert.equal(after.length,2);assert.equal(after.filter(r=>Number(r.status)===1).length,1);
  await old.locator('[name=title_mandatory]').fill('STALE MUST NOT WIN');const refused=old.waitForResponse(r=>new URL(r.url()).pathname==='/formsave.php');await old.getByRole('button',{name:'Save',exact:true}).click();await refused;assert.deepEqual(db(),after);
  await open(page,'de');assert.equal(await page.locator('[name=state]').inputValue(),'later');assert.equal(await page.locator('[name=added]').inputValue(),"O'Connor & Zürich");assert.equal(await page.locator('[name=optional]').inputValue(),'');
  await page.locator('[name=added]').fill('UNSAVED');await page.close();assert.deepEqual(db(),after);
  const reopened=await context.newPage();await open(reopened,'fr');assert.equal(await reopened.locator('[name=added]').inputValue(),"O'Connor & Zürich");assert.equal(await reopened.locator('[name=state]').inputValue(),'later');
  const csv=await context.request.get(origin+'/u5admin/formdata2csv.php?n=prefillaudit&f=&s=1');assert.equal(csv.status(),200);const body=await csv.text();assert.ok(body.includes('Updated Genève Müller'),body);assert.ok(body.includes('later'),body);assert.ok(body.includes("O'Connor & Zürich"),body);assert.ok(!body.includes('STALE MUST NOT WIN'));assert.ok(!body.includes('UNSAVED'));
  const rows=db(),historic=rows.find(r=>Number(r.status)===6);assert.ok(historic);assert.equal(historic.id==='900001',false);
  console.log('DEFINITION_EVOLUTION_PASS '+JSON.stringify({revision:process.env.U5_AUDIT_REVISION,engine,kind,rows:rows.length,active:rows.filter(r=>Number(r.status)===1).length,definitionOnlyUnchanged:true,staleRejected:true,discardPreserved:true,csvMatched:true}));
  await context.close();
 }}finally{await browser.close();}
}}
main().catch(e=>{console.error(e);process.exitCode=1;});
