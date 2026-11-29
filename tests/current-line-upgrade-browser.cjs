const assert=require('node:assert/strict');
const {chromium}=require(process.env.U5_TEST_PLAYWRIGHT || 'playwright');
(async()=>{
 const origin=process.env.U5_CHAIN_ORIGIN;
 const browser=await chromium.launch({headless:true,executablePath:process.env.U5_TEST_CHROMIUM || undefined,args:['--no-sandbox','--disable-dev-shm-usage']});
 try {
  const context=await browser.newContext({httpCredentials:{username:'auditadmin',password:process.env.U5CMS_FIXTURE_PASSWORD}});
  await context.route('**/*',r=>new URL(r.request().url()).origin===origin?r.continue():r.abort());
  for(const width of [1440,375]){
   const page=await context.newPage();await page.setViewportSize({width,height:900});
   const errors=[];page.on('pageerror',e=>errors.push(e.message));
   const response=await page.goto(origin+'/?c=upgradeproof',{waitUntil:'networkidle'});assert.equal(response.status(),200);
   await page.locator('#upgradeproof').waitFor();
   assert.match(await page.locator('#upgradeproof').innerText(),/upgradeneedle/);
   assert.equal(await page.locator('#upgradeproof').evaluate(e=>getComputedStyle(e).color),'rgb(19, 35, 51)');
   assert.equal(await page.locator('#upgradeproof').evaluate(e=>getComputedStyle(e).borderTopWidth),'3px');
   assert.deepEqual(errors,[]);
   await page.goto(origin+'/?c=_search&q=upgradeneedle&qv=2',{waitUntil:'networkidle'});
   assert.ok(await page.locator('a[href*="upgradeproof"]').count()>0,'Upgraded page remains discoverable');
   assert.deepEqual(errors,[]);
   await page.close();
  }
  await context.close();
  console.log('CHAIN_BROWSER_PASS '+JSON.stringify({seed:process.env.U5_CHAIN_SEED,line:process.env.U5_CHAIN_LINE,viewports:[1440,375],customContent:true,customCss:true,visibleSearch:true,pageErrors:0,version:browser.version()}));
 } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
