const playwright=require(process.env.U5_TEST_PLAYWRIGHT || 'playwright');
async function launchBrowser() {
 const engine=process.env.U5_TEST_ENGINE || 'chromium';
 if(!['chromium','firefox','webkit'].includes(engine))throw new Error('Unsupported test browser engine: '+engine);
 const executablePath=engine==='chromium' ? (process.env.U5_TEST_BROWSER || process.env.U5_TEST_CHROMIUM || undefined) : (process.env.U5_TEST_ENGINE_PATH || undefined);
 const constrained=process.env.U5_TEST_DISABLE_BROWSER_SANDBOX==='1';
 const extra=engine==='firefox' && constrained ? {firefoxUserPrefs:{'security.sandbox.content.level':0},env:{...process.env,MOZ_DISABLE_CONTENT_SANDBOX:'1',MOZ_DISABLE_RDD_SANDBOX:'1',MOZ_DISABLE_GMP_SANDBOX:'1'}} : {};
 const args=engine==='chromium' ? ['--no-sandbox','--disable-dev-shm-usage'] : [];
 if(engine==='chromium' && process.env.U5_DOCUMENTATION_CERT) {
  // Trust only the ephemeral handbook key here. Otherwise Chromium rejects
  // each new TLS connection before Playwright can retry it.
  const {X509Certificate,createHash}=require('node:crypto');
  const cert=new X509Certificate(require('node:fs').readFileSync(process.env.U5_DOCUMENTATION_CERT));
  const spki=cert.publicKey.export({type:'spki',format:'der'});
  args.push('--ignore-certificate-errors-spki-list='+createHash('sha256').update(spki).digest('base64'));
 }
 return playwright[engine].launch({headless:true,executablePath,args,...extra});
}
module.exports={launchBrowser};
