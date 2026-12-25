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
