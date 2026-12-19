const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {randomBytes} = require('node:crypto');
const {launchBrowser} = require(process.env.U5_DOCUMENTATION_SOURCE + '/tests/browser-runtime.cjs');

(async () => {
    const origin = process.env.U5_DOCUMENTATION_ORIGIN;
    const site = process.env.U5_DOCUMENTATION_SITE;
    const configuration = fs.readFileSync(path.join(site, 'config.php'), 'latin1');
    const results = [];
    const browser = await launchBrowser();
    const contexts = [];
    const record = name => { results.push({case:name,passed:true}); console.log('PASS ' + name); };
    const management = '/u5admin/trusteddevice.php';
    async function context(options = {}) {
        const c = await browser.newContext({ignoreHTTPSErrors:true, viewport:{width:1120,height:900}, ...options});
        await c.route('**/*', route => {
            const hostname = new URL(route.request().url()).hostname;
            return ['localhost','127.0.0.1'].includes(hostname) ? route.continue() : route.abort();
        });
        contexts.push(c); return c;
    }
    async function login(c, user='alice@example.org', password=process.env.U5CMS_FIXTURE_PASSWORD) {
        const response = await c.request.post(origin + '/loginsave.php?u=' + management,
            {form:{u:user,p:password}});
        assert.equal(response.status(),200);
        const p = await c.newPage(); await p.goto(origin + management);
        assert.match(await p.locator('body').innerText(),new RegExp(user.replaceAll('.','\\.')));
        return p;
    }
    async function clearSession(c) {
        await c.clearCookies({name:'u'}); await c.clearCookies({name:'p'});
    }
    async function registered(p,count,maximum) {
        assert.match(await p.locator('body').innerText(),new RegExp(count+' of '+maximum+' permitted browsers'));
    }
    function config(extra='') { fs.writeFileSync(path.join(site,'config.php'),configuration+'\n'+extra,'latin1'); }
    async function missingLogin(p) {
        assert.doesNotMatch(await p.locator('body').innerText(),/Account:\s+alice@example\.org/);
        assert.equal(await p.locator('input[name="p"]').count(),1);
    }
    async function checkRetainedProfile() {
        // A real browser restart, without copying cookies or exporting storage state.
        const profile=fs.mkdtempSync(path.join(require('node:os').tmpdir(),'u5-browser-'));
        const app=fs.mkdtempSync(path.join(site,'example-'));
        const target=origin+'/'+path.basename(app)+'/index.php';
        const provider=origin.replace('localhost','127.0.0.1')+'/example-provider';
        let retained;
        async function openProfile(version) {
            const engine=browser.browserType();
            const executablePath=engine.name()==='chromium' ?
                (process.env.U5_TEST_BROWSER || process.env.U5_TEST_CHROMIUM) : process.env.U5_TEST_ENGINE_PATH;
            const context=await engine.launchPersistentContext(profile,{
                executablePath, headless:true, ignoreHTTPSErrors:true, userAgent:'ExampleBrowser/'+version
            });
            await context.route('**/*', route => {
                const url=route.request().url();
                if(url===provider) return route.fulfill({contentType:'text/html',body:'<a href="'+target+'">Return</a>'});
                return new URL(url).origin===origin ? route.continue() : route.abort();
            });
            return context;
        }
        try {
            fs.writeFileSync(path.join(app,'index.php'), `<?php
require dirname(__DIR__) . '/trusted-request.inc.php';
header('Cache-Control: no-store');
if (u5TrustedRequestIdentity() !== 'alice@example.org') {
    http_response_code(403);
    echo '<a href="./index.php?retry">Retry</a>';
    exit;
}
echo 'Example workspace';`);
            retained=await openProfile(1);
            const editor=await login(retained);
            assert.equal((await retained.request.get(target)).status(),403);
            await editor.getByRole('button',{name:'Trust this browser',exact:true}).click();
            await registered(editor,1,2);
            await clearSession(retained);
            await retained.close();
            retained=await openProfile(2);
            const page=await retained.newPage();
            const direct=await page.goto(target);
            assert.equal(direct.status(),200);
            assert.equal(await page.locator('body').innerText(),'Example workspace');
            assert.equal((await direct.headerValues('set-cookie')).length,0);
            record('A restarted profile with a changed user agent can open the separate application directly');
            await page.goto(provider);
            await page.getByText('Return',{exact:true}).click();
            await page.getByText('Retry',{exact:true}).click();
            assert.equal(await page.locator('body').innerText(),'Example workspace');
            record('Strict cookies stay off the cross-site return and work on the next same-site request');
            // Age only the single active registration in the disposable walkthrough database.
            require('node:child_process').execFileSync(process.env.U5_TEST_PHP || 'php',[
                '-d','mysqli.default_port='+process.env.U5CMS_TEST_PORT,'-r',`
                $_SERVER['REQUEST_URI']='/'; $_SERVER['HTTP_HOST']='localhost';
                require 'config.php';
                if ($host!=='127.0.0.1' || !preg_match('/^u5rename_web_[a-f0-9]{12}$/D',$db)) exit(1);
                $connection = new mysqli($host,$username,$password,$db);
                $connection->query("UPDATE u5trusteddevices SET last_used_at=1 WHERE revoked_at=0 AND username='alice@example.org'");
                if ($connection->affected_rows!==1) exit(2);`
            ],{cwd:site,stdio:'pipe'});
            const responses=await Promise.all(Array.from({length:3},()=>retained.request.get(origin+management)));
            const renewals=responses.flatMap(r=>r.headersArray()).filter(h=>
                h.name.toLowerCase()==='set-cookie' && h.value.startsWith('__Host-u5td-'));
            assert.ok(responses.every(r=>r.status()===200));
            assert.equal(renewals.length,1);
            assert.ok(/expires=Fri, 31 Dec 9999 23:59:59 GMT/i.test(renewals[0].value));
            const normal=await page.goto(origin+management);
            assert.ok(!(await normal.headerValues('set-cookie')).some(v=>v.startsWith('__Host-u5td-')));
            await registered(page,1,2);
            record('After a long interval three requests receive one maximum renewal and the next receives none');
            await page.goto(origin+'/logout.php');
            assert.equal((await retained.request.get(target)).status(),403);
            record('Logout denies the separate application on a new request');
        } finally {
            if(retained) await retained.close();
            fs.rmSync(app,{recursive:true,force:true});
            fs.rmSync(profile,{recursive:true,force:true});
        }
    }
    try {
        await checkRetainedProfile();
        const a=await context(), b=await context(), c=await context();
        let ap = await a.newPage();
        await ap.goto(origin + management);
        await ap.locator('input[name="u"]').fill('alice@example.org');
        await ap.locator('input[name="p"]').fill(process.env.U5CMS_FIXTURE_PASSWORD);
        await ap.getByRole('button', {name:'log in'}).click();
        await ap.getByRole('heading', {name:'Trusted browsers'}).waitFor();
        assert.equal(new URL(ap.url()).pathname, management);
        await registered(ap,0,2);
        record('Opening the management page while signed out returns here after a normal form login');
        await ap.getByRole('button',{name:'Trust this browser',exact:true}).click();
        assert.match(await ap.locator('body').innerText(),/This browser is now trusted/);
        await registered(ap,1,2); record('A normal login can register the intended browser');
        const token=(await a.cookies()).find(x=>x.name.startsWith('__Host-u5td-'));
        assert.ok(token && token.secure && token.httpOnly && token.sameSite==='Strict' && token.path==='/');
        assert.equal(token.domain,'localhost');
        assert.ok(token.expires>Date.now()/1000+399*86400);
        assert.ok(!(await ap.evaluate(()=>document.cookie)).includes(token.name));
        record('The real HTTPS cookie is host-only, HttpOnly, Secure and Strict, with at least 399 days remaining');
        await ap.reload();await registered(ap,1,2);record('Revisiting does not allocate another place');
        let bp=await login(b);await bp.getByRole('button',{name:'Trust this browser',exact:true}).click();
        await registered(bp,2,2);record('A second independent profile fills the two-place allowance');
        await bp.locator('body').screenshot({path:path.join(process.env.U5_DOCUMENTATION_OUTPUT,'trusted-browser-list.png')});
        let cp=await login(c);assert.match(await cp.locator('body').innerText(),/browser limit has been reached/);
        assert.equal(await cp.getByRole('button',{name:'Trust this browser',exact:true}).count(),0);
        record('A third profile is not silently substituted for an existing registration');
        await clearSession(a);await ap.reload();await registered(ap,2,2);
        assert.match(await ap.locator('body').innerText(),/Account:\s+alice@example\.org/);
        record('Removing ordinary session cookies still resumes through the trusted credential');
        await ap.close();ap=await a.newPage();await ap.goto(origin+management);await registered(ap,2,2);
        record('Closing and reopening a tab retains registration in the same profile');
        const alias=await a.newPage();await alias.goto(origin.replace('localhost','127.0.0.1')+management);
        await missingLogin(alias);await alias.close();record('A host alias does not receive the registered host cookie');
        await ap.goto(origin+'/logout.php');
        assert.equal((await a.cookies()).filter(x=>x.name.startsWith('__Host-u5td-')).length,0);
        await clearSession(a);await ap.goto(origin+management);await missingLogin(ap);
        await bp.reload();await registered(bp,1,2);assert.match(await bp.locator('body').innerText(),/this browser/);
        record('CMS logout revokes only the current browser, while another profile remains trusted');
        ap=await login(a);await ap.getByRole('button',{name:'Trust this browser',exact:true}).click();
        config("$u5trusteddeviceenabled='no';");
        const disabled=await cp.goto(origin+management);assert.equal(disabled.status(),404);
        await clearSession(a);await ap.goto(origin+management);await missingLogin(ap);
        config();await clearSession(a);await ap.reload();await registered(ap,2,2);
        record('Disabling prevents resumption, but re-enabling restores an unrevoked registration');
        config("$u5trusteddeviceusers=array('alice@example.org'=>0,'bob@example.org'=>1);");
        const noQuota=await cp.goto(origin+management);assert.equal(noQuota.status(),404);
        config();await cp.reload();await registered(cp,2,2);
        record('An eligible login with zero allowance receives 404; restoring the allowance retains records');
        await a.clearCookies();ap=await login(a);await registered(ap,2,2);
        assert.doesNotMatch(await ap.locator('body').innerText(),/this browser/);
        record('Clearing cookies loses the local credential without freeing the server place');
        await bp.reload();await bp.getByRole('row').filter({hasText:/Browser 1\b/}).getByRole('button',{name:'Revoke'}).click();
        await ap.reload();await ap.getByRole('button',{name:'Trust this browser',exact:true}).click();
        await registered(ap,2,2);record('Revoking the stale place permits a replacement profile');
        config("$u5trusteddeviceusers=array('alice@example.org'=>1,'bob@example.org'=>1);");
        await clearSession(b);await bp.goto(origin+management);await missingLogin(bp);
        await clearSession(a);await ap.reload();await registered(ap,1,1);
        record('Reducing the allowance rejects place 2 and preserves place 1');
        config();bp=await login(b);await bp.getByRole('button',{name:'Trust this browser',exact:true}).click();
        ap=await login(a,'bob@example.org');await registered(ap,0,1);
        await bp.reload();await registered(bp,1,2);
        record('An explicit account switch revokes the previous profile identity, not another profile');
        await ap.getByRole('button',{name:'Trust this browser',exact:true}).click();await registered(ap,1,1);
        record('The new account has its own registration allowance');
        await bp.getByRole('row').filter({hasText:/this browser/}).getByRole('button',{name:'Revoke'}).click();
        await registered(bp,0,2);assert.match(await bp.locator('body').innerText(),/Account:\s+alice@example\.org/);
        record('Individual revocation leaves the already established ordinary session usable');
        await bp.getByRole('button',{name:'Trust this browser',exact:true}).click();
        const csrf=await bp.locator('input[name="csrf"]').first().inputValue();
        const badCsrf=await b.request.post(origin+management,{form:{action:'enrol',csrf:'incorrect'}});
        assert.equal(badCsrf.status(),403);
        const cross=await b.request.post(origin+management,{headers:{Origin:'https://attacker.invalid','Sec-Fetch-Site':'cross-site'},form:{action:'enrol',csrf}});
        assert.equal(cross.status(),403);record('Bad CSRF tokens and cross-origin registration are rejected');
        config("$u5trusteddeviceusers=array('alice@example.org'=>'2','bob@example.org'=>1);");
        const invalid=await bp.goto(origin+management);assert.equal(invalid.status(),404);
        config();await bp.reload();record('A numeric string is not a valid configured browser limit');
        const changeContext = await context({javaScriptEnabled:false});
        const changePage = await login(changeContext, 'bob@example.org');
        const newPassword = randomBytes(32).toString('hex');
        await changePage.goto(origin + '/u5admin/pwd.php');
        await changePage.locator('[name="old"]').fill(process.env.U5CMS_FIXTURE_PASSWORD);
        await changePage.locator('[name="new1"]').fill(newPassword);
        await changePage.locator('[name="new2"]').fill(newPassword);
        // The password page loads a child frame using the old session. Finish
        // that navigation before starting a separate login in the same context.
        const [changed, child] = await Promise.all([
            changePage.waitForResponse(response =>
                response.url() === origin + '/u5admin/pwd2.php' && response.request().method() === 'POST'),
            changePage.waitForResponse(response =>
                response.url() === origin + '/u5admin/intranetmembershtaccess.php' &&
                response.frame().parentFrame() === changePage.mainFrame()),
            changePage.getByRole('button', {name:'change password'}).click(),
        ]);
        for (const response of [changed, child]) {
            assert.equal(response.status(), 200);
            assert.equal(await response.finished(), null);
        }
        await changePage.waitForLoadState('load');
        const replacement = await login(changeContext, 'bob@example.org', newPassword);
        await registered(replacement, 0, 1);
        await replacement.getByRole('button', {name:'Trust this browser',exact:true}).click();
        await registered(replacement, 1, 1);
        await clearSession(a);
        await ap.goto(origin + management);
        await missingLogin(ap);
        await bp.reload();
        await registered(bp, 1, 2);
        record('Changing a password releases the old profile place before the old browser returns and preserves another account');

        const plainContext = await context({javaScriptEnabled:false});
        const plainPage = await plainContext.newPage();
        await plainPage.goto(origin + management);
        await plainPage.locator('[name="u"]').fill('alice@example.org');
        await plainPage.locator('[name="p"]').fill(process.env.U5CMS_FIXTURE_PASSWORD);
        await plainPage.getByRole('button', {name:'log in'}).click();
        assert.equal(new URL(plainPage.url()).pathname, management);
        await registered(plainPage, 1, 2);
        record('The direct login form returns to browser management with JavaScript disabled');
        const form = plainPage.getByRole('button', {name:'Trust this browser'}).locator('..');
        const enrol = await plainContext.request.post(origin + management, {
            form:{action:'enrol', csrf:await form.locator('[name="csrf"]').inputValue()},
            maxRedirects:0,
        });
        assert.equal(enrol.status(),303);
        const issued = enrol.headersArray().filter(h =>
            h.name.toLowerCase() === 'set-cookie' && h.value.startsWith('__Host-u5td-'));
        assert.equal(issued.length,1);
        const attributes=issued[0].value.split(';').slice(1).map(v=>v.trim().toLowerCase());
        assert.ok(attributes.includes('expires=fri, 31 dec 9999 23:59:59 gmt'));
        assert.ok(attributes.some(v=>v.startsWith('max-age=') && Number(v.slice(8)) > 400 * 86400));
        for (const expected of ['secure','httponly','samesite=strict','path=/']) assert.ok(attributes.includes(expected));
        assert.ok(!attributes.some(v=>v.startsWith('domain=')));
        record('The registration response requests the maximum 64-bit expiry with host-only protection');
        const confirmation = new URL(enrol.headers().location, origin + management);
        assert.equal(confirmation.origin, new URL(origin).origin);
        await plainContext.clearCookies({name:/^__Host-u5td-/});
        await plainPage.goto(confirmation.href);
        await registered(plainPage,2,2);
        assert.match(await plainPage.locator('body').innerText(),/did not return a matching trusted cookie/);
        assert.doesNotMatch(await plainPage.locator('body').innerText(),/This browser is now trusted/);
        record('A normal session cannot confirm enrolment when the browser drops its trusted cookie');
        fs.writeFileSync(path.join(process.env.U5_DOCUMENTATION_OUTPUT,'trusted-browser-observations.json'),JSON.stringify({checks:results.length,cases:results},null,2));
    } finally {
        config();for (const c of contexts) await c.close();await browser.close();
    }
})().catch(error=>{console.error(error.stack);process.exitCode=1;});
