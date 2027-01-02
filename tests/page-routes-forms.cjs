// Run with node --test tests/page-routes-forms.cjs. No CMS or browser needed.
const {test} = require('node:test');
const assert = require('node:assert/strict');
const {readFileSync} = require('node:fs');
const {join} = require('node:path');
const vm = require('node:vm');
const html = readFileSync(join(__dirname, '../u5admin/page-routes.html'), 'utf8');
const script = html.match(/<script>([\s\S]*?)<\/script>/)[1];

// Exercise the actual event handlers. These doubles only model the controls
// used by the rehearsal. The HTML suite covers real templates and uploads.
function checker() {
  class Option {
    constructor(text, value) { this.text = text; this.value = value; }
  }
  class Control {
    value = '';
    events = {};
    addEventListener(type, fn) { this.events[type] = fn; }
    replaceChildren(...options) { this.options = options; }
    add(option) { this.options.push(option); }
    get selectedOptions() { return this.options.filter(o => o.value === this.value); }
  }
  const fields = new Map([...html.matchAll(/ id="([^"]+)"/g)].map(m => [m[1], new Control()]));
  const get = id => fields.get(id);
  const context = vm.createContext({document: {getElementById: get}, Option, URL, URLSearchParams});
  vm.runInContext(script, context);
  function click(id, name) {
    if (name !== undefined) {
      get('new-name').value = name;
      get('new-name').events.input();
    }
    assert.equal(!!get(id).disabled, false);
    const selected = get('old-name').selectedOptions[0];
    get(id).events.click();
    if (id === 'try-name') get('old-name').value = selected.value;
  }
  return {context, click, get, report: () => get('open-forms').textContent};
}

test('the original name follows a different path from the bookmark', () => {
  const {click, get, report} = checker();
  assert.match(report(), /still match/);
  click('try-name', 'trails');
  assert.match(get('arrival').textContent, /One hop/);
  assert.match(report(), /walks × 1 → walks.*now trails.*missing name/);
  click('try-name', 'paths');
  assert.match(report(), /now paths/);
  click('try-name', 'walks');
  assert.match(report(), /still match/);
  click('try-name', 'trails');
  click('try-draft', 'walks');
  assert.match(report(), /offline replacement/);
  click('try-publish');
  assert.match(get('arrival').textContent, /Direct/);
  assert.match(report(), /replacement now owns/);
  assert.match(report(), /thanks page.*both sets of records/);
  click('undo-name');
  assert.match(report(), /still match/);
  assert.equal(get('before').textContent, 'home → walks → maps');
});

test('recognise only unambiguous POST targets in this installation and language', () => {
  const {context} = checker();
  const base = new URL('https://example.org/site/index.php?c=home&l=en');
  const address = context.siteAddress(base.href);
  function target(action, method = 'POST') {
    return context.formTarget({getAttribute(key) {
      assert.ok(['action', 'method'].includes(key));
      return {method, action}[key];
    }}, base, address);
  }
  assert.equal(target('formsave.php?n=walks&l=en'), 'walks');
  assert.equal(target('/site/formsave.php?extra=unused&n=%77alks'), 'walks');
  assert.equal(target('formsave.php?n=walks', 'get'), null);
  for (const action of ['https://other.example/site/formsave.php?n=walks', '../formsave.php?n=walks',
    'https://user@example.org/site/formsave.php?n=walks', 'index.php?n=walks', 'http://[',
    'formsave.php?n=walks&l=fr', 'formsave.php?n=one&n=two', 'formsave.php?n=one&n[]=two',
    'formsave.php?n=one&l=en&l=en', 'formsave.php?n=', 'formsave.php?n=a%20b', 'formsave.php']) {
    assert.equal(target(action), null, action);
  }
});

test('count by source and report a target missing from the captures separately', () => {
  const {context} = checker();
  const forms = context.openForms([['home', {posts: Array(10000).fill('walks')}],
    ['walks', {posts: ['walks', 'unknown']}]]);
  const page = {name: 'trails'};
  const plan = {original: new Map([['walks', page]]), live: new Map([['trails', page]]), offline: new Set()};
  const result = context.formRisk(forms, plan);
  assert.match(result, /home × 10000, walks × 1 → walks/);
  assert.match(result, /walks × 1 → unknown\. No matching page/);
  assert.match(context.formRisk(new Map(), plan), /No matching POST/);
});

function freshChecker() {
  const tool = checker();
  const {context, get} = tool;
  // Supply only the recognised form targets. The HTML suite checks parsing.
  context.readPage = posts => ({links: [], menu: [], details: {posts}});
  function check(...files) {
    get('checked-pages').files = files.map(([name, posts]) => ({name: name + '.html', text: async () => posts}));
    get('checked-pages').events.change();
    return get('check-links').events.click();
  }
  return {...tool, check, fresh: () => get('fresh-forms').textContent};
}

test('follow a renamed source, separate a fresh correction from an open tab and clear stale results', async () => {
  const {click, check, get, fresh, report} = freshChecker();
  click('try-name', 'trails');
  await check(['walks', ['walks']]);
  assert.match(fresh(), /Missing form captures: trails/);
  await check(['trails', []]);
  assert.match(fresh(), /trails expected 1 to trails, found 0/);
  await check(['trails', ['trails']]);
  assert.match(fresh(), /Form target counts match/);
  assert.match(report(), /missing name/);
  await check(['trails', []], ['trails', []]);
  assert.match(get('checked').textContent, /Duplicate page/);
  assert.equal(fresh(), '');
  const pending = check(['trails', ['trails']]);
  click('undo-name');
  await pending;
  assert.equal(fresh(), '');
});

test('keep intermediate names visible when a replacement takes over', async () => {
  const {click, check, get, fresh} = freshChecker();
  click('try-name', 'trails');
  click('try-name', 'paths');
  const sample = ['paths', ['paths', 'trails', 'walks', 'walks']];
  await check(sample);
  assert.match(fresh(), /paths × 2 → walks \(former name\)/);
  click('try-draft', 'trails');
  await check(sample);
  assert.match(fresh(), /trails \(an offline replacement exists\)/);
  click('try-publish');
  await check(sample);
  assert.match(fresh(), /trails \(another page now owns this name\)/);
  assert.doesNotMatch(fresh(), /counts match/);
  get('old-name').value = 'trails';
  get('old-name').events.change();
  await check(sample);
  assert.match(fresh(), /no original capture/);
});

test('check each form source even without links and keep counts separate on large pages', () => {
  const {context} = checker();
  const page = {first: 'walks', name: 'trails', former: new Set(['walks'])};
  const plan = {original: new Map([['home', {name: 'start'}], ['maps', {name: 'maps'}]]),
    live: new Map(), offline: new Set()};
  const forms = new Map([['walks', new Map([['home', 10000], ['maps', 1]])]]);
  const posts = Array(10000).fill('trails');
  const fresh = new Map([['start', posts], ['maps', ['trails']]]);
  const compare = () => context.compareForms(page, fresh, forms, plan);
  assert.match(compare(), /2 source pages/);
  posts.pop();
  fresh.get('maps').push('trails');
  assert.match(compare(), /start expected 10000 to trails, found 9999.*maps expected 1 to trails, found 2/);
  posts.push('walks');
  assert.match(compare(), /start × 1 → walks/);
});

// Run both file pickers with the same parsed-page fixtures. The HTML suite
// exercises readPage with actual markup, including two forms with the same field.
function rehearsalChecker() {
  const tool = checker();
  const {context, get} = tool;
  const address = 'https://example.org/index.php?c=home&l=en';
  const site = context.siteAddress(address);
  context.readPage = page => page;
  function file(name, links = [], posts = [], menu = []) {
    const parse = entry => {
      const [target, text] = Array.isArray(entry) ? entry : [entry, ''];
      return {...context.visitorLink('?c=' + target, site.url, site), text};
    };
    const details = {body: links.map(parse), menu: menu.map(parse), posts};
    const targets = rows => rows.map(row => row.target);
    return {name: name + '.html', text: async () =>
      ({details, links: targets(details.body), menu: targets(details.menu)})};
  }
  function load(...files) {
    get('site').value = address;
    get('files').files = files;
    return get('load').events.click();
  }
  function check(...files) {
    get('before-pages').files = files;
    get('before-pages').events.change();
    return get('recheck-name').events.click();
  }
  return {...tool, file, load, check, result: () => get('rechecked').textContent};
}

test('find new sources and offsetting edits without replacing the preview', async () => {
  const {click, file, load, check, result, get, report} = rehearsalChecker();
  const walks = file('walks');
  const baseline = [file('home', ['walks'], ['walks']), walks, file('maps')];
  await load(...baseline);
  assert.equal(get('recheck-name').disabled, true);
  click('try-name', 'trails');
  const preview = get('outcome').textContent, forms = report();
  await check(file('home'), walks, file('maps', ['walks'], ['walks']));
  assert.match(result(), /home body links to walks: 1 → 0/);
  assert.match(result(), /maps body links to walks: 0 → 1/);
  assert.match(result(), /home forms to walks: 1 → 0/);
  assert.match(result(), /maps forms to walks: 0 → 1/);
  await check(...baseline, file('guides', ['walks'], ['walks']));
  assert.match(result(), /guides body links to walks: no baseline → 1/);
  assert.match(result(), /guides forms to walks: no baseline → 1/);
  assert.equal(get('outcome').textContent, preview);
  assert.equal(report(), forms);
  await check(...baseline);
  assert.match(result(), /No change.*3 pages/);
  click('try-name', 'paths');
  assert.equal(result(), '');
  assert.equal(get('recheck-name').disabled, true);
});

test('compare menu and body details, omit values and flag a newly occupied name', async () => {
  const {click, file, load, check, result} = rehearsalChecker();
  const walks = file('walks'), tag = 'walks&tag=red&tag=blue#hill';
  const home = file('home', [tag, 'walks'], [], [tag]);
  await load(home, walks);
  click('try-name', 'trails');
  await check(walks, file('home', ['walks', tag], [], [tag]));
  assert.match(result(), /No change/);
  await check(walks, file('home', ['walks', 'walks&tag=blue#hill'], [], [tag.replace('hill', 'lake')]));
  assert.match(result(), /home body.*query of fresh link 2/);
  assert.match(result(), /home menu.*fragment of fresh link 1/);
  assert.doesNotMatch(result(), /blue|red|hill|lake/);
  await check(walks, file('home', [tag, 'walks&c=other']));
  assert.match(result(), /ambiguous address/);
  assert.match(result(), /home menu links to walks: 1 → 0/);
  await check(walks, home, file('Trails'));
  assert.match(result(), /Trails.*conflicts with the proposed name trails/);
  assert.doesNotMatch(result(), /No change/);
});

test('reject incomplete or duplicate captures and discard late reads', async () => {
  const {click, file, load, check, get, result} = rehearsalChecker();
  const home = file('home'), walks = file('walks');
  await load(home, walks);
  click('try-name', 'trails');
  await check(home);
  assert.match(result(), /Missing captures: walks/);
  await check(home, walks, walks);
  assert.match(result(), /Duplicate page walks/);
  await check(home, walks, file('bad name'));
  assert.match(result(), /Name each file/);
  await check({name: 'home.html', text: async () => { throw new Error('Read failed'); }}, walks);
  assert.match(result(), /incomplete.*Read failed/);
  const pending = check(file('home', ['walks']), walks);
  await check(home, walks);
  await pending;
  assert.match(result(), /No change/);
  const late = check(home, walks);
  click('undo-name');
  await late;
  assert.equal(result(), '');
  assert.equal(get('before-pages').disabled, true);
  click('try-name', 'paths');
  await check(home, walks);
  get('before-pages').events.change();
  assert.equal(result(), '');
  await check(home, walks);
  const invalid = load(walks);
  assert.equal(result(), '');
  await invalid;
  assert.match(get('load-status').textContent, /Could not load/);
  assert.equal(result(), '');
  const obsolete = check(home, walks);
  await load(walks);
  await obsolete;
  assert.equal(result(), '');
  await load(home, walks);
  assert.equal(get('recheck-name').disabled, true);
});

test('recheck every original page even when only the last one gains a form', async () => {
  const {click, file, load, check, result} = rehearsalChecker();
  const pages = [file('home'), file('walks')];
  for (let n = 2; n < 10000; n++) pages.push(file('page' + n));
  await load(...pages);
  click('try-name', 'trails');
  pages[9999] = file('page9999', [], ['walks']);
  await check(...pages);
  assert.match(result(), /page9999 forms to walks: 0 → 1/);
});

function linkChecker() {
  const tool = rehearsalChecker();
  const {get} = tool;
  async function inspect(...files) {
    get('checked-pages').files = files;
    get('checked-pages').events.change();
    await get('check-links').events.click();
    return get('checked').textContent;
  }
  return {...tool, inspect};
}

test('keep both sets of links when the proposed name already occurs, even after reordering', async () => {
  const {file, load, click, get, inspect} = linkChecker();
  const old = 'walks&tag=red&tag=blue#hill', moved = old.replace('walks', 'trails');
  const early = 'trails&tag=blue&tag=red#hill';
  await load(file('home', [old, early], [], [early]), file('walks', [early]), file('maps', [early]));
  get('new-name').value = 'trails';
  get('new-name').events.input();
  assert.match(get('impact').textContent, /Already naming trails: home body × 1, home menu × 1, walks body × 1, maps body × 1/);
  click('try-name');
  assert.match(get('outcome').textContent, /Already naming trails/);
  const home = file('home', [early, moved], [], [early]), self = file('trails', [early]);
  assert.match(await inspect(home, self), /Missing captures: maps/);
  const report = await inspect(home, self, file('maps', [early]));
  assert.match(report, /Sources checked for trails: 3.*Link counts match/);
  assert.match(report, /home body.*already named trails.*fresh link 1/);
  assert.match(report, /home menu.*already named trails/);
  assert.match(report, /trails body.*already named trails/);
  assert.doesNotMatch(report, /red|blue|hill/);
});

test('a surviving early link must never stand in for a lost rewrite', async () => {
  const {file, load, click, inspect} = linkChecker();
  await load(file('home', ['walks', 'trails']), file('walks'));
  click('try-name', 'trails');
  const lost = await inspect(file('home', ['trails']));
  assert.match(lost, /expected 2 to trails, found 1/);
  assert.doesNotMatch(lost, /Link counts match|fresh link/);
  const both = await inspect(file('home', ['trails', 'trails']));
  assert.match(both, /home body.*cannot tell.*apart/);
  assert.doesNotMatch(both, /Link counts match|fresh link 1/);
  assert.match(await inspect(file('home', ['trails', 'trails&c=other'])), /ambiguous address/);
  const changed = await inspect(file('home', ['trails', 'trails#private']));
  assert.match(changed, /check the fragment/);
  assert.doesNotMatch(changed, /private|already named/);
});

test('recheck both names and detect a rename back that takes the earlier link with it', async () => {
  const {file, load, click, check, result, get, inspect} = linkChecker();
  const home = file('home', ['walks', 'trails#east']), walks = file('walks');
  await load(home, walks);
  click('try-name', 'trails');
  await check(walks, file('home', ['walks', 'trails#west']), file('maps', [], [], ['trails']));
  assert.match(result(), /home body.*fragment.*trails/);
  assert.doesNotMatch(result(), /east|west|maps menu/);
  await check(walks, home, file('guides', ['trails']));
  assert.match(result(), /guides body links to trails: no baseline → 1/);
  click('try-name', 'walks');
  const swept = await inspect(file('home', ['walks', 'walks#east']));
  assert.match(swept, /expected 1 to walks, found 2/);
  assert.match(swept, /expected 1 to trails, found 0/);
  assert.match(await inspect(home), /Link counts match/);
  const pending = inspect(home);
  click('undo-name');
  await pending;
  assert.equal(get('checked').textContent, '');
  click('try-name', 'paths');
  assert.doesNotMatch(get('outcome').textContent, /trails/);
});

test('report the last of 10,000 links and bound the result even when all are early', async () => {
  const {file, load, click, inspect} = linkChecker();
  const many = Array(9999).fill('walks');
  await load(file('home', [...many, 'trails#hill']), file('walks'), file('maps', Array(10000).fill('trails')));
  click('try-name', 'trails');
  const report = await inspect(file('home', [...many.fill('trails'), 'trails#hill']), file('maps', Array(10000).fill('trails')));
  assert.match(report, /home body.*fresh link 10000/);
  assert.match(report, /maps body.*10000/);
  assert.ok(report.length < 600);
  click('try-name', 'paths');
  assert.match(await inspect(file('home', Array(9999).fill('paths'))), /longer plan/);
});

test('keep the two names separate on return, even with the right totals', async () => {
  const {file, load, click, get, inspect, check, result} = linkChecker();
  const home = file('home', ['maps', 'walks#north', 'trails#south']);
  const maps = file('maps'), walks = file('walks');
  await load(home, maps, walks);
  click('try-name', 'trails');
  await check(home, walks, file('maps', [], ['trails']));
  assert.match(result(), /maps forms to trails: 0 → 1/);
  const moved = file('home', ['maps', 'trails#south', 'trails#north']);
  assert.match(await inspect(moved), /fresh link 1.*original link 3/);
  assert.match(await inspect(moved, moved), /Duplicate page home/);
  assert.match(await inspect(home), /still links to walks/);
  get('new-name').value = 'walks';
  get('new-name').events.input();
  assert.match(get('impact').textContent, /already named trails/);
  click('try-name');
  const swapped = await inspect(file('home', ['maps', 'trails#north', 'walks#south']));
  assert.match(swapped, /to walks: check the fragment.*to trails: check the fragment/);
  assert.doesNotMatch(swapped, /north|south|Link counts match/);
  await load(file('home', ['walks']), walks);
  click('try-name', 'trails');
  assert.doesNotMatch(get('outcome').textContent, /Already naming/);
  assert.match(await inspect(file('home', ['trails'])), /Link counts match/);
});

test('the example positions refer to the same address even with several earlier links', async () => {
  const {file, load, click, inspect} = linkChecker();
  const walks = file('walks');
  await load(file('home', ['trails#one', 'walks', 'trails#two']), walks);
  click('try-name', 'trails');
  const fresh = file('home', ['trails#two', 'trails', 'trails#one']);
  assert.match(await inspect(fresh), /2 already named trails.*fresh link 3.*original link 1/);
  await load(file('home', ['trails#one', 'walks#two', 'trails#two']), walks);
  click('try-name', 'trails');
  const ambiguous = await inspect(file('home', ['trails#two', 'trails#two', 'trails#one']));
  assert.match(ambiguous, /cannot tell.*original link 3/);
  assert.doesNotMatch(ambiguous, /fresh link/);
});

test('a relabelled twin cannot identify the other link, even if its position has not changed', async () => {
  const {file, load, click, inspect} = linkChecker();
  const visit = ['trails', 'Fictional visit'];
  await load(file('home', [['walks', visit[1]], visit]), file('walks'));
  click('try-name', 'trails');
  const report = await inspect(file('home', [['trails', 'Revised wording'], visit]));
  assert.match(report, /Link text differs for 1 of 2.*fresh link 1 to trails/);
  assert.match(report, /cannot tell.*original link 2.*address and text.*2 before, 1 now/);
  assert.doesNotMatch(report, /Fictional|Revised|Link counts match|fresh link 2/);
  const restored = await inspect(file('home', [visit, visit]));
  assert.match(restored, /2 before, 2 now/);
  assert.doesNotMatch(restored, /Link text differs|fresh link/);
});

test('a third link above the pair changes the count without displacing the original evidence', async () => {
  const {file, load, click, inspect} = linkChecker();
  const planned = ['trails', 'Winter'], moved = ['trails', 'Summer'];
  await load(file('home', [['walks', 'Summer'], planned]), file('walks'));
  click('try-name', 'trails');
  const distinct = await inspect(file('home', [['trails', 'Autumn'], moved, planned]));
  assert.match(distinct, /expected 2 to trails, found 3/);
  assert.match(distinct, /original link 2.*address and text.*1 before, 1 now.*fresh link 3 to trails/);
  assert.doesNotMatch(distinct, /Winter|Summer|Autumn|Link counts match/);
  const repeated = await inspect(file('home', [planned, moved, planned]));
  assert.match(repeated, /1 before, 2 now/);
  assert.doesNotMatch(repeated, /fresh link|Link text differs/);
});

test('a moved paragraph has a position in the whole area and another among links to the target', async () => {
  const {file, load, click, inspect} = linkChecker();
  const planned = ['trails', 'Future'], moved = ['trails', 'Present'];
  await load(file('home', [['walks', moved[1]], planned]), file('walks'), file('maps'));
  click('try-name', 'trails');
  const report = await inspect(file('home', ['maps', 'maps', planned, moved]));
  assert.match(report, /original link 2.*fresh link 1 to trails \(link 3 in this area\)/);
  assert.match(report, /cannot tell/);
  assert.doesNotMatch(report, /Link text differs|Future|Present/);
  await load(file('home', ['walks', 'trails#east']), file('walks'), file('maps'));
  click('try-name', 'trails');
  assert.match(await inspect(file('home', ['maps', 'trails#east', 'trails'])),
    /fresh link 1 to trails \(link 2 in this area\).*original link 2/);
});

test('keep words paired with filters, areas and each name before a move and on return', async () => {
  const {file, load, click, check, result, inspect} = linkChecker();
  const a = 'walks&tag=red#hill', b = 'walks&tag=blue#lake', walks = file('walks');
  const original = file('home', [[a, 'Alpha'], [b, 'Beta']], [], [['trails', 'Gamma']]);
  await load(original, walks);
  click('try-name', 'trails');
  await check(file('home', [[b, 'Beta'], [a, 'Alpha']], [], [['trails', 'Gamma']]), walks);
  assert.match(result(), /No change/);
  const swapped = file('home', [[a, 'Beta'], [b, 'Alpha']], [], [['trails', 'Delta']]);
  await check(swapped, walks);
  assert.match(result(), /home body.*Link text differs for 2 of 2/);
  assert.match(result(), /home menu.*Link text differs for 1 of 1.*trails/);
  assert.doesNotMatch(result(), /No change|Alpha|Beta|Gamma|Delta|red|blue|hill|lake/);
  click('try-name', 'walks');
  const report = await inspect(swapped);
  assert.match(report, /home body.*Link text differs for 2 of 2.*home menu.*Link text differs for 1 of 1/);
  assert.doesNotMatch(report, /Alpha|Beta|Gamma|Delta|red|blue|hill|lake/);
  assert.doesNotMatch(await inspect(original), /Link text differs/);
});

test('do not infer identity from empty text, numbering, an ambiguous address or a missing fragment', async () => {
  const {file, load, click, inspect} = linkChecker();
  await load(file('home', [['walks', 'Tour'], 'trails']), file('walks'));
  click('try-name', 'trails');
  const empty = await inspect(file('home', ['trails', ['trails', 'Tour']]));
  assert.match(empty, /no link text/);
  assert.doesNotMatch(empty, /fresh link|Tour/);
  for (const target of ['trails#hill', 'trails&c=other']) {
    const changed = await inspect(file('home', [[target, 'Tour'], 'trails']));
    assert.match(changed, /check the fragment|ambiguous address/);
    assert.doesNotMatch(changed, /address and text|Link text differs|Tour|hill/);
  }
});

test('a changed label on an ordinary link is visible once among 10,000 without quoting it', async () => {
  const {file, load, click, inspect} = linkChecker();
  const links = Array(10000).fill(['walks', 'Fictional visit']);
  await load(file('home', links), file('walks'));
  click('try-name', 'trails');
  links.fill(['trails', 'Fictional visit']);
  links[9999] = ['trails', 'Revised wording'];
  const report = await inspect(file('home', links));
  assert.match(report, /Link text differs for 1 of 10000.*fresh link 10000 to trails/);
  assert.doesNotMatch(report, /Fictional|Revised/);
  assert.ok(report.length < 500);
});

test('link text follows the order of nested words and ignores hidden content and form values', () => {
  const {context} = checker();
  const word = data => ({nodeType: 3, data});
  function element(localName, ...childNodes) {
    return {nodeType: 1, localName, childNodes,
      matches: selector => selector.split(', ').includes(localName)};
  }
  const hidden = element('span', word('ignored'));
  hidden.style = {visibility: 'hidden'};
  const anchor = element('a', word('  Win'), element('strong', word('ter')), element('br'),
    element('span', word(' hill\n\tpaths ')), hidden, element('textarea', word('ignored')),
    element('script', word('ignored')), element('[hidden]', word('ignored')), {nodeType: 8, data: 'ignored'});
  assert.equal(context.linkText(anchor), 'Winter hill paths');
  assert.equal(context.linkText(element('a', element('img'))), '');
});

test('surplus copies of identical text have no unique position and the warning clears on reset', async () => {
  const {file, click, load, get, inspect} = linkChecker();
  await load(file('home', [['walks', 'May'], ['walks', 'June']]), file('walks'));
  click('try-name', 'trails');
  const twice = file('home', [['trails', 'May'], ['trails', 'May']]);
  const report = await inspect(twice);
  assert.match(report, /Link text differs for 1 of 2.*Review repeated wording/);
  assert.doesNotMatch(report, /May|June|fresh link/);
  const pending = inspect(twice);
  click('undo-name');
  await pending;
  assert.equal(get('checked').textContent, '');
});

test('two earlier links at one address must not point to the first occurrence after a move', async () => {
  const {file, load, click, inspect, context} = linkChecker();
  const sunrise = ['trails#east', 'Sunrise'], picnic = ['trails#east', 'Picnic'];
  await load(file('home', ['walks#top', sunrise, picnic]), file('walks'));
  click('try-name', 'trails');
  const report = await inspect(file('home', [picnic, sunrise, 'trails#top']));
  assert.match(report, /original link 2.*1 before, 1 now.*fresh link 2 to trails/);
  assert.doesNotMatch(report, /fresh link 1|east|Sunrise|Picnic|top/);
  const repeated = await inspect(file('home', [sunrise, sunrise, 'trails#top']));
  assert.match(repeated, /1 before, 2 now/);
  assert.doesNotMatch(repeated, /fresh link/);
  const twice = Array(2).fill({target: 'trails', key: 'east', text: 'Sunrise'});
  const notes = [], warnings = [];
  context.checkSharedArea({name: 'trails', shared: 'trails', first: 'walks'}, 'home body',
    twice, twice, warnings, notes);
  assert.match(notes.join(' '), /2 before, 2 now/);
  assert.doesNotMatch(notes.join(' '), /fresh link/);
});

function picturesChecker() {
  const tool = checker();
  const {context, get} = tool;
  const address = context.siteAddress('https://example.org/site/index.php?c=home&l=en');
  const parse = (url, base = address.url) => context.pictureAddress(url, base, address);
  const picture = (name, kind = 'pictures', area = 'body', suffix = 'en.jpg') =>
    ({...parse('r/' + name + '/' + name + '_' + suffix), kind, area});
  context.readPage = page => page;
  function file(name, ...pictures) {
    const details = {body: [], menu: [], posts: [], pictures};
    return {name: name + '.html', text: async () => ({details, links: [], menu: []})};
  }
  function plan(from = 'walks', to = 'trails') {
    get('picture-old').value = from;
    get('picture-old').events.change();
    get('picture-new').value = to;
    get('picture-new').events.input();
  }
  async function load(...files) {
    get('site').value = address.url.href;
    get('files').files = files;
    await get('load').events.click();
    assert.equal(get('load-status').textContent, 'Loaded the published pages.');
    plan();
  }
  function check(...files) {
    get('picture-pages').files = files;
    get('picture-pages').events.change();
    assert.equal(get('check-pictures').disabled, false);
    return get('check-pictures').events.click();
  }
  return {...tool, parse, picture, file, load, plan, check, result: () => get('picture-result').textContent};
}

test('recognise local picture directories and thumbnails with one file parameter', () => {
  const {parse} = picturesChecker();
  const path = 'r/walks/walks_en.jpg';
  assert.equal(parse(path).target, 'walks');
  assert.equal(parse(path).key, parse('/site/r/trails/trails_en.jpg').key);
  const thumb = 'thumb.php?w=320&f=' + path;
  assert.equal(parse(thumb).key, parse('thumb.php?w=320&f=r%2Ftrails%2Ftrails_en.jpg').key);
  assert.notEqual(parse(path).key, parse(thumb).key);
  assert.notEqual(parse(path).key, parse(path + '#detail').key);
  assert.notEqual(parse(thumb).key, parse(thumb.replace('320', '640')).key);
  assert.equal(parse(path, new URL('https://other.example/')), null);
  for (const bad of ['../' + path, '/sites/' + path, 'https://user@example.org/site/' + path,
    'r/walks/trails_en.jpg', 'r/walks/walks_en.pdf', 'r/walks/walks_en.jpg/extra', '?c=walks',
    path + '?l=fr', path + '?l=en&l=fr', thumb + '&f=other', thumb + '&f[]=other', 'http://[']) {
    assert.equal(parse(bad), null, bad);
  }
});

test('count earlier picture links separately from indistinguishable embedded pictures', async () => {
  const {get, file, load, check, result, picture} = picturesChecker();
  const old = picture('walks'), fresh = picture('trails'), link = picture('trails', 'picture links');
  await load(file('home', old, fresh, link));
  assert.equal(get('coverage').textContent, '');
  assert.match(get('picture-plan').textContent, /home body pictures.*1 to walks.*1 already to trails.*same address/);
  assert.match(get('picture-plan').textContent, /home body picture links.*0 to walks.*1 already to trails/);
  await check(file('home', link, fresh, fresh));
  assert.match(result(), /home body pictures.*expected 2.*found 2/);
  assert.match(result(), /home body picture links.*expected 1.*found 1/);
  assert.match(result(), /same address.*cannot tell/i);
  assert.match(result(), /Picture addresses match/);
  await check(file('home', fresh, link, link));
  assert.match(result(), /home body pictures.*expected 2.*found 1/);
  assert.match(result(), /home body picture links.*expected 1.*found 2/);
  assert.doesNotMatch(result(), /Picture addresses match/);
});

test('a picture left at the old name and a missing menu link each need attention', async () => {
  const {file, load, check, result, picture} = picturesChecker();
  const old = picture('walks'), link = picture('walks', 'picture links', 'menu');
  await load(file('home', old, link));
  await check(file('home', old, picture('trails', 'picture links')));
  assert.match(result(), /home body pictures.*1 still to walks/);
  assert.match(result(), /home menu picture links.*expected 1.*found 0/);
  assert.match(result(), /home body picture links.*expected 0.*found 1/);
  assert.doesNotMatch(result(), /Picture addresses match/);
});

test('keep suffixes, repeated parameters and fragments together without printing values', async () => {
  const {file, load, check, result, picture} = picturesChecker();
  const pair = name => ['en.jpg?tag=red&tag=blue#hill', 'fr.jpg?t=42#lake'].map(
    suffix => picture(name, 'pictures', 'body', suffix));
  await load(file('home', ...pair('walks')));
  const [one, two] = pair('trails');
  await check(file('home', two, one));
  assert.match(result(), /Picture addresses match/);
  await check(file('home', two, picture('trails', 'pictures', 'body', 'en.jpg?tag=blue#hill')));
  assert.match(result(), /1 unmatched/);
  assert.doesNotMatch(result(), /red|blue|hill|lake|jpg|Picture addresses match/);
});

test('reject invalid names and forget the previous report when the plan or dataset changes', async () => {
  const {get, file, load, plan, check, picture, result} = picturesChecker();
  const home = file('home', picture('walks'));
  await load(home);
  for (const name of ['', 'walks', 'Walks', 'home', 'meta', 'x', 'a/bb']) {
    plan('walks', name);
    assert.equal(get('check-pictures').disabled, true, name);
  }
  plan();
  await check(home);
  assert.match(result(), /still to walks/);
  plan('walks', 'paths');
  assert.equal(result(), '');
  const pending = check(home);
  plan();
  await pending;
  assert.equal(result(), '');
  await check(home);
  get('files').files = [file('home')];
  await get('load').events.click();
  assert.equal(result(), '');
  assert.equal(get('check-pictures').disabled, true);
});

test('report missing and duplicate files and a new source supplied after the move', async () => {
  const {file, load, check, picture, result} = picturesChecker();
  const home = file('home', picture('walks'));
  await load(home, file('maps'));
  await check(file('maps'));
  assert.match(result(), /Missing captures: home/);
  assert.doesNotMatch(result(), /found 0|Picture addresses match/);
  await check(home, home);
  assert.match(result(), /Duplicate page home/);
  await check(file('home', picture('trails')), file('maps'), file('news', picture('trails')));
  assert.match(result(), /news body pictures.*expected 0.*found 1/);
  assert.doesNotMatch(result(), /Picture addresses match/);
});

test('notice one changed address amongst 10,000 embedded pictures', async () => {
  const {file, load, check, picture, result} = picturesChecker();
  const copies = name => Array(10000).fill(picture(name));
  await load(file('home', ...copies('walks')));
  const after = copies('trails');
  after[9999] = picture('trails', 'pictures', 'body', 'en.png');
  await check(file('home', ...after));
  assert.match(result(), /expected 10000.*found 10000.*1 unmatched/);
  assert.doesNotMatch(result(), /Picture addresses match/);
});

// Each fixture is a saved page with counts for one area. The HTML cases
// exercise the corresponding markup and links using the same controls.
function withText(file, plain, labelled = 0, area = 'body') {
  return {...file, async text() {
    const page = await file.text();
    page.details.literals = {body: new Map(), menu: new Map()};
    page.details.literals[area].set('trails', {'[name]': plain, '[…:name]': labelled});
    return page;
  }};
}

test('compare a first picture with two kinds of earlier text, even without an old image address', async () => {
  const {get, file, load, plan, check, result, picture} = picturesChecker();
  await load(withText(file('home'), 1, 1));
  plan('');
  assert.equal(get('check-pictures').disabled, false);
  assert.equal(get('picture-old').options[0]?.text, 'Proposed name only');
  assert.match(get('picture-plan').textContent, /home body.*\[trails\] × 1.*\[…:trails\] × 1/);
  await check(file('home', picture('trails')));
  assert.match(result(), /home body pictures · trails · 0 before, 1 now/);
  assert.match(result(), /\[trails\] × 1 before, 0 now.*\[…:trails\] × 1 before, 0 now/);
  assert.match(result(), /no page route.*cannot tell whether anyone edited the page/);
  assert.equal(get('coverage').textContent, '');
  assert.equal(get('changes').textContent, '0 lost · 0 newly reachable');
  await check(withText(file('home', picture('trails')), 1));
  assert.match(result(), /\[trails\] × 1 before, 1 now.*\[…:trails\] × 1 before, 0 now/);
});

test('keep disappearing words separate from the address balance in a rename', async () => {
  const {file, load, check, result, picture} = picturesChecker();
  const fresh = picture('trails');
  await load(withText(file('home', picture('walks'), fresh), 2));
  await check(withText(file('home', fresh, fresh, fresh), 1));
  assert.match(result(), /expected 2 to trails, found 3.*1 unmatched.*\[trails\] × 2 before, 1 now/);
  assert.doesNotMatch(result(), /Picture addresses match/);
  await check(file('home', fresh));
  assert.match(result(), /expected 2 to trails, found 1.*\[trails\] × 2 before, 0 now/);
  await check(file('home', fresh, fresh));
  assert.match(result(), /expected 2 to trails, found 2.*\[trails\] × 2 before, 0 now/);
  assert.doesNotMatch(result(), /0 before, 2 now/);
});

test('avoid joining text across pages, regions, file links and missing captures', async () => {
  const {file, load, plan, check, result, picture} = picturesChecker();
  await load(withText(file('home'), 2, 0, 'menu'), withText(file('maps'), 1));
  plan('');
  await check(file('home', picture('trails'), picture('trails', 'picture links', 'menu')),
    file('extra', picture('trails')));
  assert.match(result(), /Missing captures: maps/);
  assert.match(result(), /home menu pictures · trails · 0 before, 0 now.*\[trails\] × 2 before, 0 now/);
  assert.match(result(), /home menu picture links · trails · 0 before, 1 now/);
  assert.match(result(), /home body pictures · trails · 0 before, 1 now/);
  assert.match(result(), /extra body pictures.*no original capture/i);
  assert.doesNotMatch(result(), /maps body|home body.*\[trails\] × 2|extra body.*0 before|Picture addresses match/);
});

test('compare just one name with no evidence, a missing picture and an unchanged file link', async () => {
  const {file, load, plan, check, result, picture} = picturesChecker();
  await load(file('home', picture('trails'), picture('trails', 'picture links')));
  plan('');
  await check(file('home', picture('trails', 'picture links')));
  assert.match(result(), /home body pictures · trails · 1 before, 0 now/);
  assert.match(result(), /home body picture links · trails · 1 before, 1 now/);
  assert.doesNotMatch(result(), /\[trails/);
  plan('', 'paths');
  await check(file('home'));
  assert.match(result(), /No pictures, picture links or bracketed text found for paths/);
});

test('count only complete bracketed names in plain text without keeping the label', () => {
  const {context} = checker();
  const content = {contains: () => true, closest: () => null};
  const text = data => ({nodeType: 3, data, parentElement: content});
  content.nodeType = 1;
  content.childNodes = [
    text('trails [Trails] [trails2] [trails|trip] [Spring outing:trails] [trails] [[trails|Spring outing]]'),
    text('[[Trails]] [[trails|]] [[trails2]] [[[trails]]] [[:trails]] [[trails] [trails]]'),
    text('[[tra'), text('ils]]'), {nodeType: 8, data: '[[trails]]'},
    text('[[trails]]'.repeat(10000))
  ];
  const root = {childNodes: [content], querySelector: s => s === '#content' ? content : null, querySelectorAll: () => []};
  context.document.createElement = () => ({content: root});
  const address = context.siteAddress('https://example.org/site/?c=home&l=en');
  const {links, details} = context.readPage('', 'home', address);
  assert.equal(links.length, 0);
  const report = context.comparePictures(new Map([['home', details]]),
    new Map([['home', {pictures: []}]]), '', 'trails');
  assert.equal(report.split('\n')[0], 'home body pictures · trails · 0 before, 0 now. ' +
    '[trails] × 1 before, 0 now. […:trails] × 1 before, 0 now. ' +
    '[[trails]] × 10000 before, 0 now. [[trails|…]] × 1 before, 0 now.');
});

// Comparing the two copies is a different question from checking the plan.
function savedLinkChecker() {
  const tool = linkChecker();
  return {...tool, changes: () => tool.get('link-changes')?.textContent || ''};
}

test('show the change in the visitor copy even when every link matches the preview', async () => {
  const {file, load, click, inspect, changes, get} = savedLinkChecker();
  const link = name => [name + '&tag=red&tag=blue#hill', 'Stay'];
  await load(file('home', [link('hut')]), file('hut'));
  click('try-name', 'cabin');
  const fresh = file('home', [link('cabin')]);
  const plan = await inspect(fresh);
  assert.equal(plan, 'Sources checked for cabin: 1. Link counts match. Queries and fragments match.');
  const evidence = changes();
  assert.match(evidence, /Link target counts changed in the saved HTML \(before → now\)/);
  assert.match(evidence, /home body · hut × 1 → 0 · cabin × 0 → 1/);
  assert.match(evidence, /rename elsewhere.*edit.*same links.*history/);
  assert.doesNotMatch(evidence, /red|blue|hill|Stay|home menu/);
  await inspect(fresh);
  assert.equal(changes(), evidence);
  assert.equal(get('links').value, 'hut');
  assert.equal(get('changes').textContent, '0 lost · 0 newly reachable');
});

test('count both names once per area, even when the total is unchanged or one early link survives', async () => {
  const {file, load, click, inspect, changes} = savedLinkChecker();
  const home = file('home', ['hut', 'cabin'], [], ['hut']);
  await load(home, file('hut'), file('maps', ['cabin'], [], ['hut']));
  click('try-name', 'cabin');
  const maps = file('maps', ['cabin'], [], ['cabin']);
  await inspect(file('home', ['cabin', 'cabin'], [], ['cabin']), maps);
  assert.deepEqual(changes().split('\n').slice(1, -1), [
    'home body · hut × 1 → 0 · cabin × 1 → 2',
    'home menu · hut × 1 → 0 · cabin × 0 → 1'
  ]);
  assert.match(await inspect(file('home', ['cabin'], [], ['hut']), maps), /expected 2 to cabin, found 1/);
  assert.deepEqual(changes().split('\n').slice(1, -1), ['home body · hut × 1 → 0']);
  assert.match(await inspect(home, maps), /still links to hut/);
  assert.equal(changes(), '');
});

test('show losses and gains on different pages without matching individual links or guessing a baseline', async () => {
  const {file, load, click, inspect, changes, get} = savedLinkChecker();
  await load(file('home', ['hut']), file('hut'), file('maps', [], ['hut']));
  click('try-name', 'cabin');
  const fresh = file('maps', ['cabin'], ['cabin'], ['cabin']);
  const report = await inspect(file('home'), fresh, file('extra', ['cabin']));
  assert.match(report, /home body: expected 1 to cabin, found 0/);
  assert.match(changes(), /home body · hut × 1 → 0/);
  assert.match(changes(), /maps body · cabin × 0 → 1/);
  assert.doesNotMatch(changes(), /extra body · cabin × 0|maps menu|forms/);
  assert.match(get('fresh-forms').textContent, /Form target counts match/);
  assert.match(await inspect(fresh), /Missing captures: home/);
  assert.doesNotMatch(changes(), /home body/);
});

test('keep the original source across renames and avoid treating a replacement as its own predecessor', async () => {
  const {file, load, click, inspect, changes, get} = savedLinkChecker();
  await load(file('home'), file('walks', ['walks']));
  click('try-name', 'trails');
  click('try-name', 'paths');
  await inspect(file('paths', ['trails']));
  assert.match(changes(), /paths body · walks × 1 → 0 · trails × 0 → 1/);
  click('try-draft', 'walks');
  click('try-publish');
  await inspect(file('paths', ['paths']), file('walks', ['paths']));
  assert.match(changes(), /paths body · walks × 1 → 0 · paths × 0 → 1/);
  assert.doesNotMatch(changes(), /walks body · walks × 1/);
  get('old-name').value = 'walks';
  get('old-name').events.change();
  assert.equal(changes(), '');
  await inspect(file('walks', ['paths']));
  assert.equal(changes(), '');
});

test('leave no stale change after ambiguous inputs, a failed import, a changed selection or a reset', async () => {
  const {file, load, click, inspect, changes, get} = savedLinkChecker();
  const fresh = file('home', ['cabin']);
  await load(file('home', ['hut']), file('hut'));
  click('try-name', 'cabin');
  await inspect(fresh);
  assert.match(changes(), /home body/);
  assert.match(await inspect(file('home', ['cabin&c=hut'])), /ambiguous address/);
  assert.doesNotMatch(changes(), /hut ×|cabin ×/);
  assert.match(await inspect(fresh, fresh), /Duplicate page/);
  assert.equal(changes(), '');
  const pending = inspect(fresh);
  get('checked-pages').events.change();
  await pending;
  assert.equal(changes(), '');
  await inspect(fresh);
  click('undo-name');
  assert.equal(changes(), '');
  click('try-name', 'cabin');
  const late = inspect(fresh);
  await load(file('other'));
  await late;
  assert.equal(changes(), '');
});

test('keep one target change among 10,000 links separate from link text and query checks', async () => {
  const {file, load, click, inspect, changes} = savedLinkChecker();
  const others = Array(9999).fill('maps');
  await load(file('home', [...others, 'hut#hill']), file('hut'), file('maps'));
  click('try-name', 'cabin');
  const report = await inspect(file('home', ['cabin#lake', ...others]));
  assert.match(report, /check the fragment/);
  assert.match(changes(), /home body · hut × 1 → 0 · cabin × 0 → 1/);
  assert.doesNotMatch(changes(), /maps|hill|lake/);
  assert.ok(changes().length < 300);
});

test('a return can swap two fragments without changing either target count', async () => {
  const {file, load, click, inspect, changes} = savedLinkChecker();
  const home = file('home', ['walks#north', 'trails#south']);
  await load(home, file('walks'));
  click('try-name', 'trails');
  await inspect(file('home', ['trails#south', 'trails#north']));
  assert.match(changes(), /home body · walks × 1 → 0 · trails × 1 → 2/);
  click('try-name', 'walks');
  const swapped = await inspect(file('home', ['trails#north', 'walks#south']));
  assert.match(swapped, /to walks: check the fragment.*to trails: check the fragment/);
  assert.equal(changes(), '');
  await inspect(file('home', ['walks#north', 'walks#south']));
  assert.match(changes(), /home body · walks × 1 → 2 · trails × 1 → 0/);
  await inspect(home);
  assert.equal(changes(), '');
});

test('skip an ambiguous area alone and discard the result during a new import', async () => {
  const {file, load, click, inspect, changes, get} = savedLinkChecker();
  const home = file('home', ['hut&l=en&l=fr'], [], ['hut']);
  await load(home, file('hut'));
  click('try-name', 'cabin');
  const fresh = file('home', ['cabin'], [], ['cabin']);
  assert.match(await inspect(fresh), /ambiguous address/);
  assert.match(changes(), /home menu · hut × 1 → 0 · cabin × 0 → 1/);
  assert.doesNotMatch(changes(), /home body · hut ×/);
  assert.match(changes(), /Counts omitted for areas with ambiguous addresses · home body\./);
  let finish;
  const reading = load({name: 'maps.html', text: () => new Promise(resolve => { finish = resolve; })});
  assert.equal(changes(), '');
  await inspect(fresh);
  finish(await file('maps').text());
  await reading;
  assert.match(get('load-status').textContent, /Could not load/);
  assert.equal(changes(), '');
  await inspect(fresh);
  assert.match(changes(), /home menu/);
  await load(file('home'));
  assert.equal(changes(), '');
});

test('flag skipped counts even if an unrelated ambiguous link leaves the plan looking correct', async () => {
  const {file, load, click, inspect, changes} = savedLinkChecker();
  const other = 'park&c=lake';
  await load(file('home', ['hut', other]), file('hut'), file('maps', ['hut']), file('news', [other]));
  click('try-name', 'cabin');
  const plan = await inspect(file('home', ['cabin']), file('maps', ['cabin', other]), file('news', [other]));
  assert.match(plan, /Link counts match/);
  assert.equal(changes(), 'Counts omitted for areas with ambiguous addresses · home body, maps body.');
});

test('check the words at a matching address without previewing a rename or inferring an edit', async () => {
  const {file, load, inspect, changes, get} = savedLinkChecker();
  const link = ['cabin', 'Stay'];
  const home = file('home', [['cabin', 'Cabin open in May'], link]);
  await load(home, file('cabin'));
  const current = file('home', [link, ['cabin', 'Cabin open in June']]);
  const plan = await inspect(current);
  assert.equal(changes(), [
    'Link text differs at matching addresses in the saved HTML.',
    'home body · cabin · Unmatched wording · 1 before, 1 now. Check original link 1 and fresh link 2 in this area.',
    'These copies cannot show where the words came from. Check the history of both pages.'
  ].join('\n'));
  assert.match(plan, /Link counts match. Queries and fragments match/);
  assert.doesNotMatch(plan, /Link text differs/);
  assert.equal(get('new-name').value, '');
  assert.match(get('impact').textContent, /compare link text without a rename/);
  assert.equal(get('try-name').disabled, true);
  assert.equal(get('links').value, 'cabin\ncabin');
  await inspect(home);
  assert.equal(changes(), '');
});

test('a different filter or count elsewhere must not hide the text at the unchanged address', async () => {
  const {file, load, inspect, changes} = savedLinkChecker();
  const first = ['cabin&tag=red&tag=blue#hill', 'Old words'];
  const second = ['cabin&tag=blue&tag=red#hill', 'New words'];
  await load(file('home', [first, ['cabin#east', 'Walk']]), file('cabin'));
  const revised = ['cabin#east', 'Stroll'];
  assert.match(await inspect(file('home', [revised, second])), /check the query/);
  assert.match(changes(), /1 before, 1 now.*original link 2 and fresh link 1/);
  assert.doesNotMatch(changes(), /tag|blue|hill|east|Stroll|Walk|Old words|New words/);
  assert.match(await inspect(file('home', [revised])), /expected 2 to cabin, found 1/);
  assert.match(changes(), /home body · cabin × 2 → 1/);
  assert.match(changes(), /home body · cabin · Unmatched wording · 1 before, 1 now/);
  await inspect(file('home', [second, ['cabin#west', 'Stroll']]));
  assert.equal(changes(), '');
});

test('keep each label with its decoded query and fragment when links move or swap words', async () => {
  const {file, load, inspect, changes} = savedLinkChecker();
  const a = 'cabin&q=a%20b#hill', b = 'cabin&q=a+b#lake';
  await load(file('home', [[a, 'Hill'], [b, 'Lake']]), file('cabin'));
  await inspect(file('home', [[b, 'Lake'], ['cabin&q=a+b#hill', 'Hill']]));
  assert.equal(changes(), '');
  await inspect(file('home', [[a, 'Lake'], [b, 'Hill']]));
  assert.match(changes(), /2 before, 2 now. Review the links/);
  assert.doesNotMatch(changes(), /original link|fresh link|hill|lake|a\+b/i);
});

test('a repeated label on either side leaves no unique pair of positions', async () => {
  const {file, load, inspect, changes} = savedLinkChecker();
  const a = ['cabin', 'Early'], b = ['cabin', 'Later'];
  for (const [before, after] of [[[a, a], [a, b]], [[a, b], [b, b]], [['cabin'], [b]], [[a], ['cabin']]]) {
    await load(file('home', before), file('cabin'));
    await inspect(file('home', after));
    assert.match(changes(), /1 before, 1 now. Review the links/);
    assert.doesNotMatch(changes(), /original link|fresh link|Early|Later/);
  }
});

test('show both unmatched counts at one address and leave additions or removals alone', async () => {
  const {file, load, inspect, changes} = savedLinkChecker();
  const a = ['cabin', 'Early'], b = ['cabin', 'Later'], c = ['cabin', 'Afterwards'];
  await load(file('home', [a, b]), file('cabin'));
  for (const links of [[a], [b, c, a], [b, a]]) {
    await inspect(file('home', links));
    assert.doesNotMatch(changes(), /wording/);
  }
  await inspect(file('home', [b, c, c]));
  assert.match(changes(), /cabin × 2 → 3/);
  assert.match(changes(), /1 before, 2 now. Review the links/);
  assert.doesNotMatch(changes(), /original link|fresh link/);
});

test('isolate each body and the homepage menu and skip just the ambiguous area', async () => {
  const {file, load, inspect, changes} = savedLinkChecker();
  const a = ['cabin', 'Alpha'], b = ['cabin', 'Beta'];
  await load(file('home', [a], [], [b]), file('cabin'), file('maps', [b], [], [a]));
  const maps = file('maps', [a], [], [b]);
  await inspect(file('home', [b], [], [a]), maps);
  for (const part of ['home body', 'home menu', 'maps body']) {
    assert.ok(changes().includes(part + ' · cabin · Unmatched wording · 1 before, 1 now.'));
  }
  assert.doesNotMatch(changes(), /maps menu|Alpha|Beta/);
  for (const other of ['other&c=cabin', 'other&l=en&l=fr']) {
    await inspect(file('home', [b, other], [], [a]), maps);
    assert.match(changes(), /ambiguous addresses · home body/);
    assert.match(changes(), /home menu · cabin/);
    assert.doesNotMatch(changes(), /home body · cabin/);
  }
});

test('compare each name as written in the copies, separately from the planned move', async () => {
  const {file, load, click, inspect, changes} = savedLinkChecker();
  const original = file('home', [['hut', 'Sleep'], ['cabin', 'Stay']]);
  await load(original, file('hut'));
  click('try-name', 'cabin');
  const report = await inspect(file('home', [['cabin', 'Sleep'], ['cabin', 'Stay']]));
  assert.match(report, /cannot tell these links apart/);
  assert.doesNotMatch(changes(), /Unmatched wording/);
  await inspect(file('home', [['hut', 'Stay'], ['cabin', 'Sleep']]));
  assert.match(changes(), /home body · hut · Unmatched wording/);
  assert.match(changes(), /home body · cabin · Unmatched wording/);
  assert.doesNotMatch(changes(), /Sleep|Stay|target counts changed/);
});

test('follow a moved source, skipping a replacement and a page without a baseline', async () => {
  const {file, load, click, inspect, get, changes} = savedLinkChecker();
  await load(file('home'), file('walks', [['cabin', 'Stay']]), file('cabin'));
  click('try-name', 'trails');
  click('try-draft', 'walks');
  click('try-publish');
  get('old-name').value = 'cabin';
  get('old-name').events.change();
  const page = name => file(name, [['cabin', 'Book']]);
  await inspect(page('trails'), page('walks'), page('extra'));
  assert.match(changes(), /trails body · cabin · Unmatched wording/);
  assert.doesNotMatch(changes(), /walks|extra/);
  assert.match(await inspect(page('walks')), /Missing captures: trails/);
  assert.equal(changes(), '');
});

test('discard the wording report after a failed, duplicate, superseded or interrupted read', async () => {
  const {file, load, click, inspect, changes, get} = savedLinkChecker();
  const home = file('home', [['cabin', 'Stay']]), fresh = file('home', [['cabin', 'Book']]);
  await load(home, file('cabin'));
  await inspect(fresh);
  assert.match(changes(), /Unmatched wording/);
  assert.match(await inspect(fresh, fresh), /Duplicate page/);
  assert.equal(changes(), '');
  const broken = {name: 'maps.html', text: async () => { throw new Error('Read failed'); }};
  assert.match(await inspect(fresh, broken), /incomplete.*Read failed/);
  assert.equal(changes(), '');
  const pending = inspect(fresh);
  await inspect(home);
  await pending;
  assert.equal(changes(), '');
  await inspect(fresh);
  get('checked-pages').events.change();
  assert.equal(changes(), '');
  const late = inspect(fresh);
  click('undo-name');
  await late;
  assert.equal(changes(), '');
});

test('locate one distinct change among 10,000 links without printing labels or filters', async () => {
  const {file, load, inspect, changes} = savedLinkChecker();
  const address = 'cabin&tag=secret#point';
  const links = Array(9999).fill([address, 'Repeated']);
  await load(file('home', [...links, [address, 'Original']]), file('cabin'));
  await inspect(file('home', [[address, 'Revised'], ...links]));
  assert.match(changes(), /1 before, 1 now. Check original link 10000 and fresh link 1/);
  assert.doesNotMatch(changes(), /secret|point|Repeated|Original|Revised/);
  assert.ok(changes().length < 350);
});

// Round 14: a review list before editing the destination.
function incomingChecker() {
  const tool = rehearsalChecker(), {get} = tool;
  function select(page) {
    get('source').value = page;
    get('source').events.change();
  }
  function find(words) {
    get('link-words').value = words;
    get('link-words').events.input();
  }
  return {...tool, select, find, review: () => get('incoming').textContent};
}

test('find four matching links on two pages without assuming where the words came from', async () => {
  const {load, file, select, find, review, get} = incomingChecker();
  const snow = ['cabin', 'Snow lies until April . . .'];
  await load(file('home', ['news']), file('news', [snow, ['cabin', 'Stay'], snow]),
    file('walks', [snow, snow]), file('cabin'));
  select('cabin');
  assert.match(review(), /5 links to cabin/);
  find('  Snow  lies until April . . . ');
  assert.match(review(), /Matching text: 4 of 5/);
  assert.match(review(), /news body × 3 · matches 2/);
  assert.match(review(), /walks body × 2 · matches 2/);
  assert.match(review(), /hand-written/);
  assert.doesNotMatch(review(), /Snow|Stay|April/);
  assert.equal(get('links').value, '');
  select('news');
  assert.equal(get('link-words').value, '');
  assert.match(review(), /1 link to news/);
  assert.doesNotMatch(review(), /matches|walks/);
});

test('even identical hand-written words are candidates, with case and punctuation preserved', async () => {
  const {load, file, select, find, review} = incomingChecker();
  await load(file('home', ['Stay', 'Stay', 'stay', 'Stay!', ''].map(s => ['cabin', s])), file('cabin'));
  select('cabin');
  find('Stay');
  assert.match(review(), /Matching text: 2 of 5/);
  find('STAY');
  assert.match(review(), /Matching text: 0 of 5/);
  find('  ');
  assert.doesNotMatch(review(), /Matching text/);
});

test('separate menu, body and self-links, skipping ambiguous addresses and repeated menus', async () => {
  const {load, file, select, find, review, click, get} = incomingChecker();
  const x = ['cabin&tag=private#hill', 'Stay'];
  await load(file('home', [x, 'cabin&c=other', 'other&l=en&l=de'], [], [x]),
    file('cabin', [x], [], [x]), file('news', ['other']));
  select('cabin');
  find('Stay');
  const before = review();
  assert.match(before, /Matching text: 3 of 3/);
  for (const area of ['home body', 'home menu', 'cabin body']) assert.ok(before.includes(area + ' × 1'));
  assert.match(before, /Ambiguous addresses skipped: 2/);
  assert.doesNotMatch(before, /other|hill|private|cabin menu|news/);
  get('links').value = '';
  get('links').events.input();
  click('try-name', 'trails');
  assert.equal(review(), before);
});

test('name missing referrers after a partial reload and never count them as current', async () => {
  const {load, file, select, review, get} = incomingChecker();
  const home = file('home'), cabin = file('cabin');
  await load(home, cabin, file('news', ['cabin', 'cabin']), file('walks', ['cabin']),
    file('other', ['cabin&c=hut']), file('maps', ['cabin']));
  await load(home, cabin, file('maps'));
  select('cabin');
  assert.match(review(), /No confirmed links to cabin/);
  assert.match(review(), /Missing since the previous load: news, walks\./);
  assert.doesNotMatch(review(), /maps|other/);
  assert.match(review(), /cannot rule out/);
  get('forget-sources').events.click();
  assert.doesNotMatch(review(), /news|walks/);
  select('home');
  select('cabin');
  assert.doesNotMatch(review(), /news|walks/);
});

test('retain only the previous successful batch, never transferring names between sites or languages', async () => {
  for (const url of ['https://example.org/index.php?c=home&l=fr', 'https://example.org/two/?c=home&l=en',
    'https://example.com/?c=home&l=en', 'https://example.org/?c=start&l=en']) {
    const {load, file, select, review, get} = incomingChecker();
    await load(file('home'), file('cabin'), file('news', ['cabin']));
    get('site').value = url;
    get('files').files = [file('home'), file('start'), file('cabin')];
    await get('load').events.click();
    select('cabin');
    assert.doesNotMatch(review(), /news/);
    assert.match(review(), /No confirmed links/);
  }
});

test('a failed or superseded read supplies no names and does not replace the last good evidence', async () => {
  const {load, file, select, review, find, get} = incomingChecker();
  const home = file('home'), cabin = file('cabin');
  await load(home, cabin, file('news', ['cabin']));
  select('cabin');
  find('Stay');
  const bad = load(home, home);
  assert.match(review(), /Reading/);
  await bad;
  assert.match(review(), /news body/);
  assert.match(review(), /previous selection/);
  const slow = load(home, cabin, file('other', ['cabin']));
  await load(home, cabin);
  await slow;
  select('cabin');
  assert.match(review(), /Missing since the previous load: news/);
  assert.equal(get('link-words').value, '');
  await load(home, cabin);
  select('cabin');
  assert.doesNotMatch(review(), /news|other|previous selection/);
});

test('show the limits of the example and keep a large repeated set compact', async () => {
  const {load, file, select, find, review} = incomingChecker();
  assert.match(review(), /Load saved visitor pages/);
  const links = Array(10000).fill(['cabin', 'Stay']);
  await load(file('home', links), file('cabin'));
  select('cabin');
  find('Stay');
  assert.match(review(), /Matching text: 10000 of 10000/);
  assert.ok(review().length < 500);
});
