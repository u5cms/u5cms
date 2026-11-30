// Exercise the scripts emitted by the real handler against the still-open parent form.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium, firefox } = require(process.env.U5_TEST_PLAYWRIGHT || 'playwright');

async function check(engine) {
    const browser = await engine.launch({
        headless: true,
        executablePath: process.env.U5_TEST_BROWSER_BINARY || undefined,
    });
    try {
        const page = await browser.newPage();
        const alerts = [];
        const errors = [];
        page.on('dialog', async dialog => { alerts.push(dialog.message()); await dialog.dismiss(); });
        page.on('pageerror', error => errors.push(error.message));
        await page.setContent(`<form name="u5form">
            <input name="youremail" value="person@" style="background:lavender">
            <textarea name="message_mandatory"></textarea>
            <select name="consent_mandatory"><option></option><option>Yes</option></select>
            <input name="reference" value="Retain this text">
        </form><iframe name="response"></iframe>`);
        const field = name => page.locator('[name="' + name + '"]');
        async function feedback(scenario, focused, invalidFields) {
            const output = fs.readFileSync(path.join(process.argv[2], scenario + '.html'), 'latin1');
            await page.frame({ name: 'response' }).setContent(output);
            assert.equal(await page.evaluate(() => document.activeElement.name), focused, scenario);
            for (const name of ['youremail','message_mandatory','consent_mandatory']) {
                const marked = await field(name).evaluate(el => el.style.background === 'yellow' && el.style.borderColor === 'red');
                assert.equal(marked, invalidFields.includes(name), scenario + ': ' + name);
            }
            assert.equal(await field('reference').inputValue(), 'Retain this text');
            assert.deepEqual(alerts, []);
            assert.deepEqual(errors, []);
        }
        await feedback('legacy-blank', 'message_mandatory', ['message_mandatory']);
        assert.equal(await field('youremail').evaluate(el => el.style.background), 'lavender');
        await feedback('several-fields', 'youremail', ['youremail','message_mandatory','consent_mandatory']);
        await field('youremail').fill('person@example.org');
        await field('message_mandatory').fill('Keep my correction');
        await feedback('blank-consent', 'consent_mandatory', ['consent_mandatory']);
        assert.equal(await field('message_mandatory').inputValue(), 'Keep my correction');
        assert.equal(await field('youremail').evaluate(el => el.style.background), 'lavender');
        for (const scenario of ['invalid-option-group', 'missing-consent', 'invalid-consent']) {
            await feedback(scenario, 'consent_mandatory', ['consent_mandatory']);
        }
    } finally {
        await browser.close();
    }
}

(async () => {
    const engines = process.env.U5_TEST_BROWSER_BINARY ? [chromium] : [chromium, firefox];
    for (const engine of engines) {
        await check(engine);
        console.log(engine.name() + ': native field feedback, focus and corrections passed');
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
