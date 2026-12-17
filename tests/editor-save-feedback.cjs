'use strict';
// R08/R09: interrupt one browser request before it reaches the disposable CMS.
const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const {fixturePassword} = require('./fixture-environment.cjs');
const {launchBrowser} = require('./browser-runtime.cjs');
const [base, database] = process.argv.slice(2);
assert.match(database, /^u5rename_web_[a-f0-9]+$/);
assert.match(base, /^http:\/\/127\.0\.0\.1:\d+$/);

function query(sql) {
    const command = `
        $db = new mysqli('127.0.0.1',getenv('U5CMS_TEST_USER') ?: 'root',
            getenv('U5CMS_TEST_PASSWORD') ?: '', $argv[1], (int)getenv('U5CMS_TEST_PORT'));
        $result = $db->query(stream_get_contents(STDIN));
        echo json_encode($result === true ? [] : $result->fetch_all());
    `;
    return JSON.parse(execFileSync(process.env.U5_TEST_PHP || 'php',
        [...JSON.parse(process.env.U5_TEST_PHP_ARGS || '[]'), '-r', command, database], {input:sql}));
}

(async () => {
    query("INSERT INTO resources(name,typ,hidden,deleted,logins,title_1,content_1,content_2,lastmut) VALUES('retryexample','p',0,0,'','Example','Original','Other',100)");
    const read = () => query("SELECT content_1,content_2 FROM resources WHERE name='retryexample' AND deleted=0");
    const browser = await launchBrowser();
    try {
        const page = await browser.newPage({viewport:{width:1480,height:950},
            httpCredentials:{username:'auditadmin',password:fixturePassword,origin:base}});
        let writes = 0;
        await page.route('**/*', route => {
            const request = route.request();
            const url = new URL(request.url());
            if (url.origin !== base) return route.abort();
            if (url.pathname === '/u5admin/savepage.php' && request.method() === 'POST' && ++writes === 1) {
                return route.abort('connectionreset');
            }
            return route.continue();
        });
        // Let the disposable installation complete its one-time update before editing.
        assert.ok((await page.request.get(base + '/u5admin/index.php')).ok());
        await page.goto(base + '/u5admin/index.php');
        const pane = page.frameLocator('iframe[name=i2]');
        await pane.locator('select[name=page]').selectOption('retryexample');
        const field = pane.locator('#ta1');
        const save = pane.locator('#savebutton');
        const alert = pane.locator('#savefeedback');
        await pane.locator('input[name=view][value="1"]').click();
        await field.click();
        assert.equal(await field.inputValue(), 'Original');
        await field.press('Control+End');
        await field.pressSequentially(' & test 123');
        await save.click();
        await alert.waitFor({state:'visible',timeout:15000});
        assert.match(await alert.innerText(), /Save not confirmed/);
        assert.equal(writes, 1);
        assert.match(await save.innerText(), /\*/);
        assert.deepEqual(read(), [['Original','Other']]);
        assert.equal(await field.inputValue(), 'Original & test 123');
        await field.press('Control+s');
        await pane.locator('#star').waitFor({state:'detached',timeout:10000});
        await alert.waitFor({state:'hidden'});
        // A late timer must not replace a confirmed result with a warning.
        await page.waitForTimeout(8500);
        assert.equal(await alert.innerText(), '');
        assert.equal(writes, 2);
        assert.deepEqual(read(), [['Original & test 123','Other']]);
        console.log('PASS interrupted editor save, visible notice, keyboard retry and second language');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
