const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const path = require('node:path');

module.exports = async function verifyTurnstile(browser) {
    const root = path.resolve(__dirname, '..');
    const php = process.env.U5_TEST_PHP || 'php';
    const widget = execFileSync(php, ['-r', "include $argv[1];", path.join(root, 'grc.php')], {encoding:'utf8'});
    // Exercise an actual PHP rejection response without using provider credentials.
    const rejection = execFileSync(php, ['-r', "$_POST['u5-turnstile-widget']='2'; include $argv[1];", path.join(root, 'grc2.php')], {encoding:'utf8'});
    const page = await browser.newPage();
    try {
        let downloads = 0;
        await page.route('https://challenges.cloudflare.com/**', async route => {
            ++downloads;
            await route.fulfill({contentType:'application/javascript', body:`
                window.callbacks = [];
                window.resets = [];
                window.turnstile = {
                    ready: () => { throw new Error('ready() is unavailable with an asynchronous script'); },
                    render: (el, options) => { callbacks.push(options); return 'widget-' + callbacks.length; },
                    reset: id => resets.push(id)
                };`});
        });
        // Firefox can navigate on a synthetic submit event. Keep the real
        // cancellation result, but send allowed submissions to a local frame.
        const target = '<iframe name="receipt" hidden></iframe>';
        await page.setContent(target + '<form target="receipt">' + widget + '<button>Save</button></form>');
        await page.waitForFunction(() => window.callbacks && callbacks.length === 1);
        const single = page.getByRole('button', {includeHidden:true});
        assert.equal(await single.isVisible(), false);
        await page.evaluate(() => callbacks[0].callback('local-single'));
        assert.equal(await single.isVisible(), true);
        await page.evaluate(() => callbacks[0]['timeout-callback']());
        assert.equal(await single.isVisible(), false);
        // A cached rejection can omit the widget number on a single form.
        await page.evaluate(() => { callbacks[0].callback('local-retry'); window.u5turnstileReset(); });
        assert.deepEqual(await page.evaluate(() => resets), ['widget-1']);
        const singleSubmit = () => page.locator('form').evaluate(form =>
            form.dispatchEvent(new Event('submit', {cancelable:true})));
        assert.equal(await single.isVisible(), false);
        assert.equal(await singleSubmit(), false);
        await page.evaluate(() => callbacks[0].callback('local-recovered'));
        assert.equal(await single.isVisible(), true);
        assert.equal(await singleSubmit(), true);
        await page.goto('about:blank');
        downloads = 0;
        const forms = ['A','B'].map(name => '<form target="receipt" id="'+name+'">'+widget+'<button>Save</button></form>').join('');
        await page.setContent(target + forms);
        await page.waitForFunction(() => window.callbacks && callbacks.length === 2);
        assert.equal(downloads, 1);
        const buttons = () => page.locator('button').evaluateAll(items => items.map(b => getComputedStyle(b).visibility));
        const submits = () => page.locator('form').evaluateAll(items => items.map(f => f.dispatchEvent(new Event('submit', {cancelable:true}))));
        assert.deepEqual(await buttons(), ['hidden','hidden']);
        assert.deepEqual(await submits(), [false,false]);
        await page.evaluate(() => callbacks[1].callback('local-B'));
        assert.deepEqual(await buttons(), ['hidden','visible']);
        assert.deepEqual(await submits(), [false,true]);
        await page.evaluate(() => { callbacks[0].callback('local-A'); callbacks[1]['expired-callback'](); });
        assert.deepEqual(await buttons(), ['visible','hidden']);
        assert.deepEqual(await page.locator('form').evaluateAll(items => items.map(f => new FormData(f).get('u5-turnstile-widget'))), ['1','2']);
        await page.evaluate(() => { callbacks[1].callback('local-B2'); window.alert = () => {}; });
        // Use the returned script in its own frame, as the production POST does.
        await page.evaluate(body => {
            const frame = document.createElement('iframe');
            frame.srcdoc = '<script>window.alert=function(){};<\/script>' + body;
            document.body.appendChild(frame);
        }, rejection);
        await page.waitForFunction(() => resets.length === 1);
        assert.deepEqual(await page.evaluate(() => resets), ['widget-2']);
        assert.deepEqual(await buttons(), ['visible','hidden']);
        await page.evaluate(() => window.u5turnstileReset());
        assert.deepEqual(await buttons(), ['visible','hidden']);
        // After the PHP rejection only a fresh verification may enable B again.
        assert.deepEqual(await submits(), [true,false]);
        await page.evaluate(() => callbacks[1].callback('local-B3'));
        assert.deepEqual(await buttons(), ['visible','visible']);
        assert.deepEqual(await submits(), [true,true]);
        await page.evaluate(() => callbacks[1]['expired-callback']());
        assert.deepEqual(await submits(), [true,false]);
        assert.deepEqual(await page.evaluate(() => resets), ['widget-2']);
        // A form added after the provider has loaded must render immediately.
        await page.evaluate(markup => {
            const form = document.createElement('form');
            document.body.appendChild(form);
            form.appendChild(document.createRange().createContextualFragment(markup + '<button>Save</button>'));
        }, widget);
        await page.waitForFunction(() => callbacks.length === 3);
        assert.equal(downloads, 1);
        assert.deepEqual(await buttons(), ['visible','hidden','hidden']);
        await page.evaluate(() => callbacks[2].callback('local-C'));
        assert.deepEqual(await buttons(), ['visible','hidden','visible']);
        await page.evaluate(() => callbacks[2]['error-callback']());
        assert.deepEqual(await buttons(), ['visible','hidden','hidden']);
        console.log('Turnstile: independent forms, expiry, submit and recovery after rejection passed.');
    } finally { await page.close(); }
    await checkKeyboard(browser, widget, 'unavailable');
    await checkKeyboard(browser, widget, 'delayed');
    // A missing verification callback must fail the same assertion as a lost update.
    await assert.rejects(checkKeyboard(browser, widget, 'suppressed'),
        {code: 'ERR_ASSERTION', message: 'Verification did not reveal the submit button'});
    console.log('Turnstile: delayed and missing provider, keyboard retry and negative control passed.');
};

async function checkKeyboard(browser, widget, mode) {
    const page = await browser.newPage({viewport: {width: 390, height: 640}});
    let release;
    const delayed = new Promise(resolve => { release = resolve; });
    const provider = 'https://challenges.cloudflare.com/**';
    try {
        await page.route('**/*', async route => {
            if (!route.request().url().startsWith('https://challenges.cloudflare.com/') ||
                mode === 'unavailable') return route.abort();
            await delayed;
            return route.fulfill({contentType: 'application/javascript', body: `
                window.turnstile = {
                    render: (el, options) => { window.testWidget = options; return 'local'; },
                    reset: () => {}
                };`});
        });
        const requested = page.waitForRequest(provider, {timeout: 5000});
        await page.setContent('<form><label>Message<input required></label>' + widget +
            '<button type="submit">Send</button></form>', {waitUntil: 'domcontentloaded'});
        await requested;
        await page.evaluate(() => {
            window.accepted = 0;
            document.addEventListener('submit', event => {
                if (!event.defaultPrevented) window.accepted++;
                event.preventDefault();
            });
        });
        const button = page.locator('button');
        const field = page.getByLabel('Message');
        const accepted = () => page.evaluate(() => window.accepted);
        await field.fill('Sample text');
        await field.press('Enter');
        assert.equal(await accepted(), 0);
        assert.equal(await button.isVisible(), false);
        if (mode === 'unavailable') return;

        release();
        await page.waitForFunction(() => window.testWidget);
        await page.evaluate(() => testWidget['error-callback']());
        assert.equal(await button.isVisible(), false);
        if (mode !== 'suppressed') await page.evaluate(() => testWidget.callback('local'));
        assert.ok(await button.isVisible(), 'Verification did not reveal the submit button');
        await field.press('Tab');
        assert.ok(await button.evaluate(el => document.activeElement === el));
        await page.evaluate(() => testWidget['expired-callback']());
        await field.press('Enter');
        assert.equal(await accepted(), 0);
        assert.equal(await field.inputValue(), 'Sample text');

        await page.evaluate(() => testWidget.callback('renewed'));
        await field.fill('');
        await field.press('Enter');
        assert.equal(await accepted(), 0);
        assert.ok(await field.evaluate(el => el.matches(':invalid')));
        await field.fill('Corrected');
        await field.press('Tab');
        await page.keyboard.press('Enter');
        assert.equal(await accepted(), 1);
    } finally {
        release();
        await page.close();
    }
}

if (require.main === module) {
    (async () => {
        const browser = await require('./browser-runtime.cjs').launchBrowser();
        try { await module.exports(browser); }
        finally { await browser.close(); }
    })().catch(error => { console.error(error); process.exitCode = 1; });
}
