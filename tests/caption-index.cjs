const assert=require('node:assert/strict');
const fs=require('node:fs'),path=require('node:path');
const {execFileSync}=require('node:child_process');
const {launchBrowser}=require('./browser-runtime.cjs');
const origin=process.env.U5_CAPTION_ORIGIN,site=process.env.U5_CAPTION_SITE;
function sql(q){return JSON.parse(execFileSync('php',['-d','mysqli.default_port='+process.env.U5CMS_TEST_PORT,process.env.U5_CAPTION_QUERY,q],{cwd:site,encoding:'utf8'}));}
const fields=['name','typ','deleted','logins',...Array.from({length:5},(_,i)=>['key_','title_','desc_','content_'].map(k=>k+(i+1))).flat()];
const stored=n=>sql("SELECT "+fields.join(',')+" FROM resources WHERE name='"+n+"'")[0];
const history=n=>sql("SELECT * FROM resources_log WHERE name='"+n+"'").sort((a,b)=>JSON.stringify(a).localeCompare(JSON.stringify(b)));
async function index(context,route){const r=await context.request.get(origin+route,{headers:{'Accept':'application/json','X-U5-Background-Work':'1'}});assert.equal(r.status(),200);const t=await r.text();assert.ok(!/Fatal error|Parse error|Query failed/i.test(t),t.slice(-1000));return t;}
async function search(context,n,language,token){const p=await context.newPage();try{const r=await p.goto(origin+'/index.php?c=_search&l='+language+'&q='+token);assert.equal(r.status(),200);assert.ok(await p.locator('a[href*="c='+n+'"]').count()>0,'missing '+n+' '+language+' '+token);}finally{await p.close();}}
(async()=>{
const pending=[];
for(const engine of ['chromium','firefox']){
 process.env.U5_TEST_ENGINE=engine;const browser=await launchBrowser();const context=await browser.newContext({httpCredentials:{username:'auditadmin',password:process.env.U5CMS_FIXTURE_PASSWORD}});
 await context.route('**/*',r=>new URL(r.request().url()).origin===origin?r.continue():r.abort());
 try{
 for(const editor of ['meta','metai']){
 const n='caption'+editor+engine,token='atlascaption'+editor+engine;const p=await context.newPage();p.on('dialog',d=>d.dismiss());
 await p.goto(origin+'/u5admin/'+editor+'.php?name='+n+'&typ=a');
 await p.locator('[name=title_1]').fill("Genève & O'Connor");
 await p.locator('[name=content_1]').fill(token+' Müller & Genève 中文 🙂');
 const response=p.waitForResponse(r=>r.request().method()==='POST'&&new URL(r.url()).pathname==='/u5admin/meta2.php');
 await p.locator('input[type=submit]').first().click();assert.equal((await response).status(),200);
 for(let i=0;i<100;i++){if(stored(n).content_1.includes(token))break;await new Promise(r=>setTimeout(r,40));}
 const before=stored(n),h=history(n);assert.ok(before.content_1.includes(token));assert.equal(before.content_2,'');
 await index(context,'/indexer.php?n='+n);
 assert.deepEqual(stored(n),before);assert.deepEqual(history(n),h);
 const row=sql("SELECT search_1,search_2,search_3,search_4,search_5 FROM resources WHERE name='"+n+"'")[0];
 assert.ok(row.search_1.includes(token));assert.ok(!row.search_1.includes('obsoletecaptiontoken'));
 await search(context,n,'de',token);
 pending.push({n,token,before,h,engine,editor});
 console.log('CAPTION_NAMED_SEARCH_PASS '+JSON.stringify({revision:process.env.U5_AUDIT_REVISION,engine,editor,token,indexValues:row}));
 await p.close();
 }
 }finally{await context.close();await browser.close();}
}
const engine='chromium';process.env.U5_TEST_ENGINE=engine;const browser=await launchBrowser();const context=await browser.newContext({httpCredentials:{username:'auditadmin',password:process.env.U5CMS_FIXTURE_PASSWORD}});
await context.route('**/*',r=>new URL(r.request().url()).origin===origin?r.continue():r.abort());
try{
 const dir=path.join(site,'fileversions'),state=path.join(dir,'indexer-progress.php');
 fs.writeFileSync(path.join(dir,'indexerrunning.txt'),'0');fs.writeFileSync(path.join(dir,'lastindex.txt'),'100');fs.writeFileSync(path.join(dir,'lastsave.txt'),String(Math.floor(Date.now()/1000)-3200));
 let body=await index(context,'/indexer.php'),requests=1;
 while(fs.existsSync(state)&&requests<1000){const v=JSON.parse(fs.readFileSync(state,'utf8').split('\n').slice(1).join('\n'));assert.equal(v.failures,0);v.next=0;fs.writeFileSync(state,'<?php exit; ?>\n'+JSON.stringify(v));body=await index(context,'/indexer.php?u5indexcontinue=1');requests++;}
 assert.ok(!fs.existsSync(state));assert.ok(body.includes('doneaudio')||JSON.parse(body).state==='done');
 assert.ok(Number(fs.readFileSync(path.join(dir,'lastindex.txt'),'utf8'))>100);
 for(const c of pending){
 assert.deepEqual(stored(c.n),c.before);assert.deepEqual(history(c.n),c.h);
 const row=sql("SELECT search_1,search_2,search_3,search_4,search_5 FROM resources WHERE name='"+c.n+"'")[0];
 for(const [i,l] of ['de','fr','it','rm','en'].entries()){assert.ok(row['search_'+(i+1)].includes(c.token),'fallback '+l);await search(context,c.n,l,c.token);}
 console.log('CAPTION_FULL_SEARCH_PASS '+JSON.stringify({revision:process.env.U5_AUDIT_REVISION,sourceEngine:c.engine,editor:c.editor,searchEngine:engine,languages:5,fullRequests:requests,unchangedStoredFields:true,unchangedHistory:true}));
 }
}finally{await context.close();await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
