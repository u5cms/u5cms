'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {launchBrowser} = require('./browser-runtime.cjs');

// Run the same browser fixture against another checkout for a negative control.
const root = path.resolve(process.argv[2] || path.join(__dirname, '..'));
const source = fs.readFileSync(path.join(root, 'u5admin/filterfield.inc.php'), 'utf8');
const escapeAttribute = value => value.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');

(async () => {
    const browser = await launchBrowser();
    const page = await browser.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    try {
        await page.route('**/*', route => {
            const url = new URL(route.request().url());
            const body = url.pathname.endsWith('fautomatch.ifr.php') ? '<!doctype html><title>Match fixture</title>' :
                '<!doctype html><meta charset="utf-8">' + source.replace(
                    '<?php echo htmlXspecialchars($_GET[\'f\'])?>', escapeAttribute(url.searchParams.get('f') || '')) +
                    '<button id="next-control">Continue</button>';
            return route.fulfill({contentType:'text/html', body});
        });
        const open = async (suffix = '') => {
            await page.goto('https://filter.example.org/u5admin/p.php' + suffix);
            return page.locator('#idgdf');
        };
        let field = await open();
        await field.click();
        // insertText emits input without keyup, as paste and mobile input do.
        await page.keyboard.insertText('[ABC:12$] !* /_-.?&=\t\u00a0\u00e4\ud83d\ude00');
        if (process.argv[3] === '--expect-legacy') {
            assert.equal(await field.inputValue(), '[ABC:12$] !* /_-.?&=\t\u00a0\u00e4\ud83d\ude00');
            console.log('Previous release: input without keyup leaves unsupported characters unchanged (confirmed defect).');
            return;
        }
        assert.equal(await field.inputValue(), 'abc12!*', 'input must normalise before focus or keyup');
        await field.fill('');
        await field.pressSequentially('AZ09!* :_-$[]');
        assert.equal(await field.inputValue(), 'az09!*');

        // Real clipboard paste in Chromium; input without keyup is covered in both engines.
        if ((process.env.U5_TEST_ENGINE || 'chromium') === 'chromium') {
            await page.context().grantPermissions(['clipboard-read', 'clipboard-write']);
            await page.evaluate(() => navigator.clipboard.writeText('[PASTE:123$]!*'));
            await field.fill('');
            await field.press('ControlOrMeta+V');
            assert.equal(await field.inputValue(), 'paste123!*', 'clipboard paste must normalise immediately');
        }

        await field.fill('abef');
        await field.evaluate(el => el.setSelectionRange(2, 2));
        await page.keyboard.insertText('C :D');
        assert.equal(await field.inputValue(), 'abcdef');
        assert.deepEqual(await field.evaluate(el => [el.selectionStart, el.selectionEnd]), [4, 4]);
        await page.keyboard.insertText('!');
        assert.equal(await field.inputValue(), 'abcd!ef', 'typing must continue at the preserved caret');

        await field.fill('abcdef');
        await field.evaluate(el => el.setSelectionRange(2, 4, 'backward'));
        await page.keyboard.insertText('[XY]*');
        assert.equal(await field.inputValue(), 'abxy*ef');
        assert.deepEqual(await field.evaluate(el => [el.selectionStart, el.selectionEnd]), [5, 5]);

        // Drop, replacement, undo and redo all use input rather than keyboard events.
        for (const inputType of ['insertFromDrop', 'insertReplacementText', 'historyUndo', 'historyRedo']) {
            await field.evaluate((el, type) => {
                el.value = '[REPLACE:9$]!*';
                el.setSelectionRange(11, 11);
                el.dispatchEvent(new InputEvent('input', {bubbles:true, inputType:type}));
            }, inputType);
            assert.equal(await field.inputValue(), 'replace9!*', inputType);
        }

        await field.evaluate(el => {
            el.dispatchEvent(new CompositionEvent('compositionstart', {bubbles:true}));
            el.value = 'A\u00e4B';
            el.dispatchEvent(new InputEvent('input', {bubbles:true, isComposing:true}));
        });
        assert.equal(await field.inputValue(), 'A\u00e4B', 'do not interrupt an unfinished composition');
        await field.dispatchEvent('compositionend');
        assert.equal(await field.inputValue(), 'ab', 'normalise as soon as composition finishes');

        await field.fill('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!*');
        assert.equal(await field.inputValue(), 'abcdefghijklmnopqrstuvwxyz0123456789!*');
        assert.equal(await field.evaluate(el => el.style.width), '228px');
        await field.fill('');
        assert.equal(await field.evaluate(el => el.style.width), '35px');
        await field.fill('ABC*');
        await field.press('Tab');
        await page.waitForURL('**/p.php?f=abc*');
        assert.equal(await page.locator('#idgdf').inputValue(), 'abc*');

        field = await open('?f=%5BINCOMING%3A7%24%5D!*');
        assert.equal(await field.inputValue(), 'incoming7!*', 'initial query value must also normalise');
        await field.fill('Remember!*');
        await field.dblclick();
        await page.waitForURL('**/p.php?f=');
        field = page.locator('#idgdf');
        await field.fill('**');
        await field.dblclick();
        await page.waitForURL('**/p.php?f=remember!*');
        assert.equal(await page.locator('#idgdf').inputValue(), 'remember!*');
        await page.goto('https://filter.example.org/u5admin/a.php');
        assert.equal(await page.locator('#idgdf').isVisible(), false);
        assert.deepEqual(errors, []);
        console.log('Backend filter: input, typing, paste, drop/replacement, undo/redo, caret, composition, wildcard, navigation and restore passed.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
