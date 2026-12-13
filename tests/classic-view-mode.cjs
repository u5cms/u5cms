const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

// Run the shipped mobile object before the external toolbar helper can change a cookie.
module.exports = async function checkViewMode(browser) {
    const read = ext => fs.readFileSync(path.join(__dirname, '../r/jsmobilespecific.' + ext), 'utf8');
    const previous = fs.readFileSync(path.join(__dirname, 'classic-previous.txt'),'utf8');
    const script = read('css');
    assert.equal(read('tpl'), script, 'The initial object and its template must agree');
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
    for (const source of [previous, script]) {
    let differences = 0;
    for (const [width, query, preference, mobile] of cases) {
        const size = {width, height: 850};
        const context = await browser.newContext({viewport: size, screen: size});
        try {
            if (preference) await context.addCookies([{url: origin + '/', name: 'u5cmsfrcthsvw', value: preference}]);
            await context.route('**/*', route => {
                const url = new URL(route.request().url());
                if (url.origin !== origin) return route.abort();
                if (url.pathname === '/mode.js') return route.fulfill({contentType:'application/javascript', body:source});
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
                assert.equal(await page.evaluate(() => !!document.getElementsByTagName('html')[0]),true);
                if (source === previous) {
                    if (observed[0] !== mobile) differences++;
                    if (width === 390 && query === 'mobile=off') assert.equal(observed[0], true);
                    continue;
                }
                assert.deepEqual(observed, [mobile, mobile, Number(returnTab), true], [width, query, preference, visit].join(' '));
            }
        } finally {
            await context.close();
        }
    }
    if (source === previous) {
        assert.ok(differences > 0);
        console.log('Former view selection discrepancies', differences);
    }
    }
    console.log('PASS classic mode on initial and back navigation for ' + cases.length + ' variants');
    const stored = script.replace(/\r?\n/g, '\n').replace(/[\\'"]/g, c => '\\' + c).replace(/\n/g, '\\r\\n');
    for (const dump of ['u5standard.sql', 'u5conference.sql']) {
        const sql = fs.readFileSync(path.join(__dirname, '..', dump), 'utf8');
        assert.ok(sql.includes("('jsmobilespecific','" + stored + "',"), dump + ' must install the same object');
    }
};
