const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

// Run the shipped mobile object before the external toolbar helper can change a cookie.
module.exports = async function checkViewMode(browser) {
    const read = file => fs.readFileSync(path.join(__dirname, '../r', file), 'utf8');
    const script = read('mobile.js');
    const template = read('mobile!js.tpl');
    assert.equal(script.replace(/^\uFEFF/, '').replace(/mobilebase\.js\?u5v=\d+/, 'mobilebase.js'), template);
    const editor = fs.readFileSync(path.join(__dirname, '../u5admin/metav.php'), 'utf8');
    const revision = editor.split('\n').find(line => line.includes('name="coco"'));
    assert.ok(revision && revision.includes("$row_a['lastmut']") && !revision.includes('time()'),
        'Video metadata must submit the loaded resource revision');
    const origin = 'https://fixture.example';
    const cases = [
        [390, 'mobile=off', '', false],
        [1280, 'mobile=off', 'mobile', false],
        [1280, 'mobile=on', 'desktop', true],
        [390, 'l=rm', '', true],
        [1280, 'l=rm', '', false],
        [390, 'l=rm', 'desktop', false],
        [1280, 'l=rm', 'mobile', true],
        [1280, 'note=mobile=on', '', false],
        [1280, 'l=rm#mobile=on', '', false],
        [390, 'note=mobile=off', '', true],
        [999, 'l=de', '', true],
        [1000, 'l=fr', '', false],
        [390, 'note=mobile=off&mobile=off&l=it#section', 'mobile', false],
        [1280, 'l=en&mobile=on#section', 'desktop', true],
        [390, 'mobile=offline', '', true],
        [1280, 'mobile=online', '', false]
    ];
    for (const [width, query, preference, mobile] of cases) {
        const size = {width, height: 850};
        const context = await browser.newContext({viewport: size, screen: size});
        try {
            if (preference) await context.addCookies([{url: origin + '/', name: 'u5cmsfrcthsvw', value: preference}]);
            await context.route('**/*', route => {
                const url = new URL(route.request().url());
                if (url.origin !== origin) return route.abort();
                if (url.pathname === '/mode.js') return route.fulfill({contentType:'application/javascript', body:script});
                if (url.pathname === '/next') return route.fulfill({contentType:'text/html', body:'Next'});
                return route.fulfill({contentType:'text/html', body:
                    '<!doctype html><script src="/mode.js"></script><footer id="footer"><input id="draft"></footer>' +
                    '<script>window.original=document.getElementById("draft");window.original.value="kept";window.jQuery={ajax:()=>{window.requestedMobile=true}};u5mkmobile()</script>'});
            });
            const page = await context.newPage();
            const start = origin + '/?' + query;
            await page.goto(start);
            for (const visit of ['initial', 'back']) {
                if (visit === 'back') {
                    await page.goto(origin + '/next');
                    await page.goBack();
                }
                assert.equal(page.url(), start);
                const observed = await page.evaluate(() => [
                    window.u5cmsswitchtowebapp, !!window.requestedMobile,
                    document.querySelectorAll('#footer #webapp_monadesktop').length,
                    window.original === document.getElementById('draft') && window.original.value === 'kept'
                ]);
                const returnTab = !mobile && (preference === 'desktop' || query.split('#')[0].split('&').includes('mobile=off'));
                assert.deepEqual(observed, [mobile, mobile, Number(returnTab), true], [width, query, preference, visit].join(' '));
            }
        } finally {
            await context.close();
        }
    }
    console.log('PASS classic mode on initial and back navigation for ' + cases.length + ' variants');

    for (const dump of ['u5standard.sql', 'u5conference.sql']) {
        const sql = fs.readFileSync(path.join(__dirname, '..', dump), 'utf8');
        const row = /\('mobile!js','((?:[^'\\]|\\.)*)',/.exec(sql);
        assert.ok(row, dump + ' must contain the mobile object');
        const stored = row[1].replace(/\\(.)/g, (_, c) => ({r:'\r', n:'\n', t:'\t'}[c] ?? c));
        const normal = text => text.replace(/\r\n/g, '\n').replace(/} *\n+\/\* u5CMS mobile controls/, '}\n/* u5CMS mobile controls');
        assert.equal(normal(stored), normal(template), dump + ' must install the same object');
    }
};
