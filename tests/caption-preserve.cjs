const assert=require('node:assert/strict');
const {execFileSync}=require('node:child_process');
const {launchBrowser}=require('./browser-runtime.cjs');
const origin=process.env.U5_CAPTION_ORIGIN;
function sql(query){return JSON.parse(execFileSync('php',['-d','mysqli.default_port='+process.env.U5CMS_TEST_PORT,process.env.U5_CAPTION_QUERY,query],{cwd:process.env.U5_CAPTION_SITE,encoding:'utf8'}));}
(async()=>{
for(const engine of ['chromium','firefox']){
process.env.U5_TEST_ENGINE=engine;const browser=await launchBrowser();
const context=await browser.newContext({httpCredentials:{username:'auditadmin',password:process.env.U5CMS_FIXTURE_PASSWORD}});
await context.route('**/*',r=>new URL(r.request().url()).origin===origin?r.continue():r.abort());
try{
for(const editor of ['meta','metai']){
const name='caption'+editor+engine;const page=await context.newPage();page.on('dialog',d=>d.dismiss());
const before=sql("SELECT * FROM resources WHERE name='"+name+"'")[0];
const posts=[];page.on('response',r=>{if(r.request().method()==='POST')posts.push(r.url());});
const response=await page.goto(origin+'/u5admin/'+editor+'.php?name='+name+'&typ=a');
assert.equal(response.status(),200);
assert.equal(await page.locator('form[name=form1]').count(),1);
assert.equal(await page.locator('[name=logins]').count(),0);
for(let i=1;i<=5;i++)assert.equal(await page.locator('[name=key_'+i+']').count(),0);
await page.locator('[name=title_1]').fill("Changed Genève & O'Connor");
await page.locator('[name=content_1]').fill('中文 🙂 long caption');
const posted=page.waitForResponse(r=>r.request().method()==='POST'&&new URL(r.url()).pathname==='/u5admin/meta2.php');
await page.locator('input[type=submit]').first().click();assert.equal((await posted).status(),200);
let after;
for(let i=0;i<100;i++){after=sql("SELECT * FROM resources WHERE name='"+name+"'")[0];if(after.title_1!==before.title_1)break;await new Promise(r=>setTimeout(r,50));}
assert.equal(after.title_1,"Changed Genève & O'Connor");
const reopened=await context.newPage();await reopened.goto(origin+'/u5admin/'+editor+'.php?name='+name+'&typ=a');assert.equal(await reopened.locator('[name=title_1]').inputValue(),"Changed Genève & O'Connor");assert.equal(await reopened.locator('[name=content_1]').inputValue(),'中文 🙂 long caption');await reopened.close();
const keys=['logins',...Array.from({length:5},(_,i)=>'key_'+(i+1))];
const lost=Object.fromEntries(keys.filter(k=>before[k]!==after[k]).map(k=>[k,{before:before[k],after:after[k]}]));
const history=sql("SELECT logins,key_1,key_2,key_3,key_4,key_5 FROM resources_log WHERE name='"+name+"'");
console.log('CAPTION_BROWSER_DIAGNOSIS '+JSON.stringify({revision:process.env.U5_AUDIT_REVISION,engine,editor,posts:posts.length,unposted_changes:lost,history}));
if(process.env.U5_EXPECT_PRESERVED==='1'){assert.deepEqual(lost,{});assert.deepEqual(history.at(-1),Object.fromEntries(keys.map(k=>[k,before[k]])));}
await page.close();
}
}finally{await context.close();await browser.close();}
}
})().catch(e=>{console.error(e);process.exitCode=1;});
