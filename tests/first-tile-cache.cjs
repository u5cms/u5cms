// Exercise the first decoded image and a subsequent update with a warm cache.
// The page is synthetic. The view decision, file redirect and browser cache are real.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {launchBrowser} = require('./browser-runtime.cjs');
const [, , origin, site] = process.argv;
const languages = ['rm', 'de', 'fr', 'it', 'en'];

async function run() {
    const browser = await launchBrowser();
    try {
        const root = process.env.U5_MEDIA_SOURCE || path.resolve(__dirname, '..');
        const classic = path.join(root, 'r/jsmobilespecific.tpl');
        const helper = fs.existsSync(classic) ? fs.readFileSync(classic, 'latin1') :
            fs.readFileSync(path.join(root, 'r/mobile.js'), 'utf8');
        fs.writeFileSync(path.join(site, 'view.js'), helper);
        fs.writeFileSync(path.join(site, 'tile.html'),
            '<!doctype html><script src="/view.js"></script><img id="first" alt="Tile">');
        const stale = [];
        let iteration = 0;
        for (const [width, query, mobile] of [[390, '', true], [1280, '', false],
                                             [1280, '&mobile=on', true], [1280, '&mobile=off', false]]) {
            const size = {width, height: 800};
            const page = await browser.newPage({viewport: size, screen: size});
            for (const language of languages) {
                await page.goto(origin + '/tile.html?l=' + language + query);
                assert.equal(await page.evaluate(() => window.u5cmsswitchtowebapp), mobile);
                // Start with the desktop tile, then apply the view and update its bytes in place.
                for (const [stage, small] of [[0, false], [1, mobile], [2, mobile]]) {
                    const name = small ? '!tiles' : 'tiles';
                    const file = 'r/' + name + '/' + name + '_' + language + '.svg';
                    const pixels = 100 + ++iteration;
                    fs.mkdirSync(path.dirname(path.join(site, file)), {recursive: true});
                    fs.writeFileSync(path.join(site, file),
                        '<svg xmlns="http://www.w3.org/2000/svg" width="' + pixels +
                        '" height="24"><rect width="100%" height="100%"/></svg>');
                    const stamp = 1700000000 + iteration;
                    const actual = await page.evaluate(async t => {
                        const prefix = t.stage && window.u5cmsswitchtowebapp ? '!' : '';
                        const lang = new URLSearchParams(location.search).get('l');
                        const resource = 'r/' + prefix + 'tiles/' + prefix + 'tiles_' + lang + '.svg';
                        const image = document.images[0];
                        // During replacement a browser can still decode the previous image.
                        // Wait for the new request to load before checking its decoded dimensions.
                        const url = new URL('/f.php', location.origin);
                        url.searchParams.set('f', resource + '?t=' + t.stamp);
                        await new Promise((resolve, reject) => {
                            image.onload = resolve;
                            image.onerror = () => reject(new Error('Image failed to load: ' + url.href));
                            image.src = url.href;
                        });
                        await image.decode();
                        if (image.currentSrc !== url.href) throw new Error('Unexpected tile: ' + image.currentSrc);
                        return [image.naturalWidth, image.naturalHeight];
                    }, {stage, stamp});
                    if (actual[0] !== pixels || actual[1] !== 24) {
                        stale.push({width, query, file, stage, expected: [pixels, 24], actual});
                    }
                }
            }
            await page.close();
        }
        assert.equal(stale.length, 0, JSON.stringify(stale));
        console.log('PASS', iteration, 'first tile decodes including delayed selection and cache refresh');
    } finally {
        await browser.close();
    }
}
run().catch(error => { console.error(error); process.exitCode = 1; });
