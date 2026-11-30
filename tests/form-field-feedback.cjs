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
        // Legacy templates may use DOM property names as ordinary control names.
        await page.locator('form').evaluate(form => {
            const control = form.ownerDocument.createElement('input');
            control.name = 'elements';
            form.prepend(control);
        });
        await feedback('several-fields', 'youremail', ['youremail','message_mandatory','consent_mandatory']);
        for (const attribute of ['hidden', 'disabled', 'inert']) {
            await field('youremail').evaluate((email, attribute) => {
                const group = email.ownerDocument.createElement('fieldset');
                group.setAttribute(attribute, '');
                email.replaceWith(group);
                group.append(email);
            }, attribute);
            await feedback('several-fields', 'message_mandatory', ['youremail','message_mandatory','consent_mandatory']);
            await field('youremail').evaluate(email => email.parentElement.replaceWith(email));
        }
        for (const scenario of ['invalid-option-group', 'missing-consent', 'invalid-consent']) {
            await feedback(scenario, 'consent_mandatory', ['consent_mandatory']);
        }
        for (const action of ['edit', 'delete']) {
            await page.setContent('<form name="u5form"><input name="arrival-time_mandatory"></form><iframe name="response"></iframe>');
            const output = fs.readFileSync(path.join(process.argv[2], 'legacy-amend-' + action + '-invalid.html'), 'latin1');
            await page.frame({ name: 'response' }).setContent(output);
            assert.equal(await page.evaluate(() => document.activeElement.name), 'arrival-time_mandatory');
            assert.equal(await field('arrival-time_mandatory').evaluate(el => el.style.background), 'yellow');
        }

        // Drive the native form and its target iframe, including the return POST.
        const ordinaryForm = '<form name="u5form" method="post" action="/save" target="response">' +
            '<input name="elements" value="3"><input name="message_mandatory" value="Monday">' +
            '<input type="submit" name="submit" value="Send"></form><iframe name="response"></iframe>';
        for (const scenario of ['off', 'copy', 'legacy-amend-edit-ok', 'legacy-amend-delete-ok']) {
            const requests = [];
            const testOrigin = 'https://fixture.example';
            const output = fs.readFileSync(path.join(process.argv[2], scenario + '.html'));
            await page.route(testOrigin + '/**', async route => {
                const request = route.request();
                const target = new URL(request.url());
                if (request.method() === 'POST') requests.push(target.pathname);
                const body = target.pathname === '/save' ? output :
                    target.pathname === '/index.php' ? '<h1>Received</h1>' : ordinaryForm;
                await route.fulfill({ contentType: 'text/html; charset=windows-1252', body });
            });
            await page.goto(testOrigin + '/form');
            await page.getByRole('button', { name: 'Send' }).click();
            await page.getByRole('heading', { name: 'Received' }).waitFor({ timeout: 5000 });
            assert.deepEqual(requests, ['/save', '/index.php'], scenario);
            assert.equal(new URL(page.url()).searchParams.get('f'), 'caseform');
            assert.deepEqual(errors, []);
            await page.unroute(testOrigin + '/**');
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
