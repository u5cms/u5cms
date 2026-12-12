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
        await page.setContent('<form>' + widget + '<button>Save</button></form>');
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
        const forms = ['A','B'].map(name => '<form id="'+name+'">'+widget+'<button>Save</button></form>').join('');
        await page.setContent(forms);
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
};
