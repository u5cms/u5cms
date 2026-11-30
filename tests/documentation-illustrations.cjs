const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

function enabled() { return Boolean(process.env.U5_DOCUMENTATION_ILLUSTRATIONS); }

// Optional pictures of the real disposable example, after its assertions.
// Labels are temporary browser overlays, removed before the next action.
async function picture(page, name, options = {}) {
    if (!enabled()) return;
    const directory = process.env.U5_DOCUMENTATION_ILLUSTRATIONS;
    fs.mkdirSync(directory, {recursive: true});
    const target = options.target || page.locator(options.selector || '#content').first();
    await target.waitFor({state: 'visible'});
    await target.scrollIntoViewIfNeeded();
    const marks = [];
    try {
        for (const [index, locator] of (options.marks || []).entries()) {
            await locator.waitFor({state: 'visible'});
            const handle = await locator.evaluateHandle((element, {number, below}) => {
                const document = element.ownerDocument;
                const rectangle = element.getBoundingClientRect();
                const badge = document.createElement('span');
                badge.textContent = String(number);
                badge.setAttribute('data-handbook-label', '');
                Object.assign(badge.style, {
                    position: 'absolute', zIndex: '2147483647',
                    top: Math.max(1, (below ? rectangle.bottom + 5 : rectangle.top - 11) + window.scrollY) + 'px',
                    left: Math.max(1, Math.min(window.innerWidth - 31, rectangle.right + window.scrollX - 8)) + 'px',
                    background: '#8d1844', color: '#fff', border: '2px solid white',
                    borderRadius: '50%', font: 'bold 15px/25px Arial',
                    width: '25px', height: '25px', textAlign: 'center',
                    boxShadow: '0 1px 4px #555', pointerEvents: 'none'
                });
                const outline = element.style.outline;
                element.style.outline = '3px solid #8d1844';
                document.body.appendChild(badge);
                return {element, badge, outline};
            }, {number: index + 1, below: (options.markBelow || []).includes(index + 1)});
            marks.push(handle);
        }
        const box = await target.boundingBox();
        assert.ok(box, 'A visible screenshot target is required');
        const contentHeight = await target.evaluate(element => {
            const top = element.getBoundingClientRect().top;
            let bottom = top;
            const walker = element.ownerDocument.createTreeWalker(element, NodeFilter.SHOW_TEXT);
            for (let node = walker.nextNode(); node; node = walker.nextNode()) {
                if (!node.textContent.trim() || node.parentElement.closest('script,style')) continue;
                const range = element.ownerDocument.createRange();
                range.selectNodeContents(node);
                for (const rect of range.getClientRects()) if (rect.width && rect.height) bottom = Math.max(bottom, rect.bottom);
            }
            for (const control of element.querySelectorAll('input,select,textarea,button,img,iframe')) {
                const rect = control.getBoundingClientRect();
                if (rect.width && rect.height && getComputedStyle(control).visibility !== 'hidden') bottom = Math.max(bottom, rect.bottom);
            }
            return Math.max(48, Math.ceil(bottom - top + 18));
        });
        const viewport = page.viewportSize();
        const x = Math.max(0, Math.floor(box.x));
        const y = Math.max(0, Math.floor(box.y));
        const width = Math.max(1, Math.min(Math.ceil(box.width), viewport.width - x));
        let height = Math.min(Math.ceil(box.height), contentHeight, options.height || 940);
        for (const extra of options.extra || []) {
            const rectangle = await extra.boundingBox();
            if (rectangle) height = Math.max(height, Math.ceil(rectangle.y + rectangle.height - y + 12));
        }
        height = Math.max(1, height);
        await page.screenshot({path: path.join(directory, name + '.png'),
            clip: {x, y, width, height}, animations: 'disabled', scale: 'css'});
        console.log('PICTURE ' + name);
    } finally {
        for (const handle of marks) {
            await handle.evaluate(mark => {mark.element.style.outline = mark.outline; mark.badge.remove();});
            await handle.dispose();
        }
    }
}

async function illustrateSetup({reader, origin}) {
    if (!enabled()) return;
    const page = await reader('alice@example.org');
    await page.setViewportSize({width: 1500, height: 1040});
    try {
        await page.goto(origin + '/u5admin/index.php', {waitUntil: 'domcontentloaded'});
        const resources = page.frameLocator('iframe[name="i3"]');
        await resources.locator('#idp').check();
        const newButton = resources.getByRole('button', {name: 'new', exact: true});
        await newButton.waitFor();
        await picture(page, '01-pages-new', {target: page.locator('#td3'), height: 190,
            marks: [resources.locator('#idp'), newButton]});
        const sourceRoot = process.env.U5_DOCUMENTATION_SOURCE;
        for (const name of ['evaluationthanks', 'workshopevaluation']) {
            const opening = page.waitForEvent('popup');
            await newButton.click();
            const popup = await opening;
            await popup.setViewportSize({width: 760, height: 620});
            await popup.locator('input[name="name"]').fill(name);
            await popup.frameLocator('iframe[name="nc"]').getByText('name is available', {exact: false}).waitFor();
            if (name === 'workshopevaluation') {
                await picture(popup, '02-new-questionnaire', {selector: 'body', height: 555,
                    marks: [popup.locator('input[name="name"]'), popup.locator('#newgo'),
                        popup.getByRole('button', {name: 'insert new item', exact: true})]});
            }
            const closed = popup.waitForEvent('close');
            await popup.getByRole('button', {name: 'insert new item', exact: true}).click();
            await closed;
            await page.goto(origin + '/edit.php?c=' + name + '&l=en', {waitUntil: 'domcontentloaded'});
            const editor = page.frameLocator('iframe[name="i2"]');
            await editor.locator('select[name="page"]').filter({has: editor.locator('option[value="' + name + '"]')}).waitFor();
            await page.waitForFunction(expected => {
                return ['i1', 'i2'].every(name => {
                    const frame = document.querySelector('iframe[name="' + name + '"]');
                    return frame.contentDocument.readyState === 'complete'
                        && frame.contentDocument.querySelector('select[name="page"]')?.value === expected;
                });
            }, name);
            await editor.locator('input[name="view"][value="2"]').click();
            const source = fs.readFileSync(path.join(sourceRoot, 'docs/examples/pages', name + '.txt'), 'utf8');
            await editor.locator('#insertbutton').click();
            await editor.locator('#insert2').getByText('Publicity status', {exact: true}).click();
            await editor.locator('#idlogins').fill('?');
            await editor.locator('#insert2').getByText('Publicity status', {exact: true}).click();
            await editor.locator('#insertbutton').click();
            const sourceField = editor.locator('textarea[name="content_2"]');
            await sourceField.fill(source);
            await sourceField.press('End');
            await sourceField.press('Space');
            await sourceField.press('Backspace');
            const saved = page.waitForResponse(response => new URL(response.url()).pathname.endsWith('/savepage.php'));
            await editor.locator('#savebutton').click();
            const response = await saved;
            assert.equal(response.status(), 200);
            assert.equal(new URLSearchParams(response.request().postData()).get('content_2').replace(/\r\n/g, '\n'), source);
            await page.frameLocator('iframe[name="save"]').getByText('saved ' + name, {exact: false}).waitFor();
            if (name === 'workshopevaluation') {
                await editor.locator('input[name="view"][value="2"]').click();
                await editor.locator('textarea[name="content_2"]').waitFor({state: 'visible'});
                assert.equal(await editor.locator('textarea[name="content_2"]').inputValue(), source);
                await picture(page, '03-questionnaire-editor', {target: page.locator('#td2'), height: 570, markBelow: [2, 4],
                    marks: [editor.locator('select[name="page"]'), editor.locator('input[name="view"][value="2"]'),
                        editor.locator('#savebutton'), editor.locator('a[title="[Ctrl+F12] open real website"]')]});
            }
        }
        console.log('PASS illustrated setup: both questionnaire pages created, protected and saved through the actual backend');
    } catch (error) {
        fs.writeFileSync(path.join(process.env.U5_DOCUMENTATION_OUTPUT, 'illustration-setup-failure.html'), await page.content());
        const editor = page.frames().find(frame => frame.name() === 'i2');
        if (editor) fs.writeFileSync(path.join(process.env.U5_DOCUMENTATION_OUTPUT, 'illustration-editor-failure.html'), await editor.content());
        throw error;
    } finally {
        await page.context().close();
    }
}

module.exports = {picture, illustrateSetup, enabled};
