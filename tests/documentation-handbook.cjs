const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {spawnSync} = require('node:child_process');
const {picture, enabled: picturesEnabled} = require('./documentation-illustrations.cjs');

async function exerciseHandbook({reader, open, origin}) {
    const participant = await reader('bob@example.org');
    const editor = await reader('alice@example.org');
    const guest = await reader();
    const responses = [
        ['Sample A', '+1', 'Morning', 'Map reading; bring a compass'],
        ['Sample B', '+3', 'Morning', 'Zürich – café'],
        ['Sample C', '+5', 'Afternoon', 'A < B & C > D'],
        ['Sample D', '+9', 'Afternoon', ''],
    ];
    try {
        await open(participant, 'workshopevaluation');
        await participant.getByRole('button', {name: 'Save evaluation', exact: true}).click();
        assert.equal(new URL(participant.url()).searchParams.get('c'), 'workshopevaluation');
        for (const [reference, score, session, comments] of responses) {
            await open(participant, 'workshopevaluation');
            await participant.getByLabel('Practice reference', {exact: false}).fill(reference);
            await participant.getByLabel('The workshop was useful', {exact: false}).selectOption(score);
            await participant.getByLabel('Workshop session', {exact: false}).selectOption(session);
            await participant.getByLabel('What should we improve?', {exact: true}).fill(comments);
            if (reference === 'Sample A') await picture(participant, '04-questionnaire-filled');
            await participant.getByRole('button', {name: 'Save evaluation', exact: true}).click();
            await participant.getByRole('heading', {name: 'Evaluation saved', exact: true}).waitFor();
            if (reference === 'Sample A') await picture(participant, '05-questionnaire-saved');
        }

        if (picturesEnabled()) {
            await editor.setViewportSize({width: 1500, height: 1000});
            await editor.goto(origin + '/u5admin/formdata2.php?n=workshopevaluation&s=1&f=');
            await picture(editor, '06-four-evaluation-records', {selector: 'body', height: 470});
        }

        const chartEvents = [];
        const chartRequest = request => {
            const url = new URL(request.url());
            if (!['/chart2.php', '/mean.php'].includes(url.pathname)) return null;
            return {path: url.pathname, frame: request.frame().name(),
                    series: (url.searchParams.get('m') || '').slice(0,90)};
        };
        editor.on('request', request => {
            const event = chartRequest(request);
            if (event) chartEvents.push({...event, kind: 'request'});
        });
        editor.on('response', response => {
            const event = chartRequest(response.request());
            if (event) chartEvents.push({...event, kind: 'response', status: response.status()});
        });
        editor.on('requestfailed', request => {
            const event = chartRequest(request);
            if (event) chartEvents.push({...event, kind: 'failure', reason: request.failure()?.errorText});
        });
        editor.on('pageerror', error => chartEvents.push({kind: 'script', message: error.message}));
        let failedVisits = 0;
        for (let visit = 1; visit <= 16; visit++) {
            chartEvents.length = 0;
            try {
                await editor.goto(origin + '/chart.php?n=workshopevaluation&s=1&f=');
                await editor.getByRole('heading', {name: /Workshop evaluation.*n=4/}).waitFor();
                const usefulness = editor.frameLocator('iframe[id^="chrtIfr"]').first();
                for (const label of ['Strongly disagree', 'Neither agree nor disagree', 'Strongly agree', 'I do not know']) {
                    const cell = usefulness.getByRole('cell', {name: label, exact: true});
                    await cell.waitFor();
                    assert.match(await cell.locator('..').innerText(), /1\s*\(25%\)/);
                }
                const summary = usefulness.frameLocator('iframe[name="imean"]').getByRole('table');
                await summary.waitFor();
                assert.deepEqual(await summary.locator('b').allTextContents(), ['3', '3.00', '2.00', '3.00']);
            } catch (error) {
                failedVisits++;
                const frames = [];
                for (const frame of editor.frames()) {
                    if (frame.name() !== 'imean' && !frame.name().startsWith('chrtIfr')) continue;
                    try {
                        frames.push({name: frame.name(), parent: frame.parentFrame()?.name(),
                            url: frame.url().replace(origin, ''), detail: await frame.evaluate(() => ({
                                tables: document.querySelectorAll('table').length,
                                body: (document.body?.innerText || '').slice(0,100),
                                series: String(window.mcalc || '').slice(0,90),
                                state: document.readyState,
                            }))});
                    } catch (e) { frames.push({name: frame.name(), reason: e.message}); }
                }
                console.log('CHART VISIT FAILURE', JSON.stringify({visit, frames, events: chartEvents,
                    reason: error.message.split('\n')[0]}));
                if (failedVisits >= 2) throw error;
            }
        }
        console.log('CHART VISITS', JSON.stringify({visits: 16, failed: failedVisits}));
        if (failedVisits) throw new Error('An actual statistics visit failed; see the browser trace above.');
        const categories = editor.frameLocator('iframe[id^="chrtIfr"]').nth(1);
        for (const label of ['Morning', 'Afternoon']) {
            const cell = categories.getByRole('cell', {name: label, exact: true});
            await cell.waitFor();
            assert.match(await cell.locator('..').innerText(), /2\s*\(50%\)/);
        }
        await picture(editor, '07-statistics-four-responses', {height: 940});
        await editor.goto(origin + '/chart.php?n=workshopevaluation&s=1&f=compass&fdb=and');
        await editor.getByRole('heading', {name: /Workshop evaluation.*n=1/}).waitFor();
        assert.match(await editor.frameLocator('iframe[id^="chrtIfr"]').nth(0)
            .getByRole('cell', {name: 'Strongly disagree', exact: true}).locator('..').innerText(), /1\s*\(100%\)/);
        await picture(editor, '08-statistics-compass-filter', {height: 750});
        await guest.goto(origin + '/chart.php?n=workshopevaluation&s=1');
        assert.doesNotMatch(await guest.locator('body').innerText(), /Sample A|Map reading; bring a compass/);
        console.log('PASS questionnaire statistics: four native submissions, 25% scale counts, category counts, n*=3, mean=3, sample SD=2, median=3, filtered n=1 and denied guest chart');

        await open(editor, 'evaluationreport');
        const reportRows = editor.locator('#evaluation-report tbody tr');
        await reportRows.first().waitFor();
        assert.equal(await reportRows.count(), 4);
        for (let i = 0; i < responses.length; i++) {
            const [reference, score, , comment] = responses[i];
            assert.deepEqual(await reportRows.nth(i).locator('td').allTextContents(), [reference, score, comment, 'Not present']);
        }
        await picture(editor, '15-gfdf-report', {height: 380});
        await open(guest, 'evaluationreport');
        assert.doesNotMatch(await guest.locator('body').innerText(), /Sample A|Map reading; bring a compass/);
        console.log('PASS gfdf: actual report query, first field, mandatory names, missing versus empty, semicolon, Unicode, escaped comparisons and restricted page');

        await open(editor, 'evaluationdat');
        const datRows = editor.locator('#evaluation-dat tbody tr');
        assert.equal(await datRows.count(), 4);
        assert.deepEqual(await datRows.nth(2).locator('td').allTextContents(), ['Sample C', '+5', 'Afternoon', 'A < B & C > D']);
        assert.equal(await editor.locator('#evaluation-latest').innerText(), 'Sample D');
        assert.equal((await editor.locator('#evaluation-sentences li').first().innerText()).trim(), 'Sample A attended Morning; score +1');
        assert.equal(await editor.locator('#evaluation-nonanswers').innerText(), 'No numerical answer');
        assert.equal(await editor.locator('#evaluation-reviewed li').count(), 0);
        await picture(editor, '14-dat-recipes', {height: 960});
        await editor.goto(origin + '/u5admin/formdata2.php?n=workshopevaluation&s=1&f=');
        const record = editor.getByRole('row').filter({hasText: 'Sample A'});
        const notes = record.locator('textarea');
        await notes.fill('publish-summary');
        const noteSaved = editor.waitForResponse(response => new URL(response.url()).pathname.endsWith('/notesave.php'));
        await notes.press('Tab');
        // The native view autosaves notes on change through its hidden iframe.
        await noteSaved;
        const statusSaved = editor.waitForResponse(response => new URL(response.url()).pathname.endsWith('/statussave.php'));
        await record.locator('select[id^="sel"]').selectOption('4');
        await statusSaved;
        await picture(editor, '16-review-note-and-status', {selector: 'body', height: 440,
            marks: [record.locator('select[id^="sel"]'), notes]});
        await open(editor, 'evaluationdat');
        assert.equal(await datRows.count(), 3);
        assert.deepEqual(await editor.locator('#evaluation-reviewed li').allTextContents(), ['Sample A']);
        await picture(editor, '17-reviewed-dat-result', {height: 960});
        await editor.goto(origin + '/u5admin/formdata2.php?n=workshopevaluation&s=4&f=');
        const restored = editor.waitForResponse(response => new URL(response.url()).pathname.endsWith('/statussave.php'));
        await editor.getByRole('row').filter({hasText: 'Sample A'}).locator('select[id^="sel"]').selectOption('1');
        await restored;
        await open(editor, 'evaluationdat');
        assert.equal(await datRows.count(), 4);
        assert.equal(await editor.locator('#evaluation-reviewed li').count(), 0);
        console.log('PASS DAT recipes: text table, limit, different separators, conditional label, native note/status review and withdrawal');

        await open(participant, 'evententry');
        await participant.getByLabel('Workshop title', {exact: false}).fill('Map reading');
        await participant.getByLabel('Date* (YYYY-MM-DD)', {exact: true}).fill('2027-02-16');
        await participant.getByRole('button', {name: 'Choose date', exact: true}).click();
        const calendar = participant.locator('div.calendar:visible');
        await calendar.waitFor();
        await picture(participant, '18-calendar-date-picker', {height: 720, extra: [calendar],
            marks: [participant.getByLabel('Date* (YYYY-MM-DD)', {exact: true}),
                calendar.locator('td.day').filter({hasText: /^18$/})]});
        const day = calendar.locator('td.day').filter({hasText: /^18$/});
        await day.click();
        assert.equal(await participant.getByLabel('Date* (YYYY-MM-DD)', {exact: true}).inputValue(), '2027-02-18');
        assert.equal(await participant.getByLabel('Workshop title', {exact: false}).inputValue(), 'Map reading');
        await participant.getByLabel('Venue', {exact: false}).fill('Library');
        await participant.getByRole('button', {name: 'Save workshop date', exact: true}).click();
        await participant.getByRole('heading', {name: 'Workshop date saved', exact: true}).waitFor();
        await participant.getByRole('link', {name: 'View workshop dates', exact: true}).click();
        await participant.waitForURL(url => url.searchParams.get('c') === 'events');
        await participant.locator('#workshop-dates tbody tr td').first().waitFor();
        assert.deepEqual(await participant.locator('#workshop-dates tbody tr').first().locator('td').allTextContents(), ['Map reading', '2027-02-18', 'Library']);
        await open(participant, 'evententry');
        await participant.getByLabel('Workshop title', {exact: false}).fill('Bookbinding');
        await participant.getByLabel('Date* (YYYY-MM-DD)', {exact: true}).fill('2027-01-12');
        await participant.getByLabel('Venue', {exact: false}).fill('Studio');
        await participant.getByRole('button', {name: 'Save workshop date', exact: true}).click();
        await participant.getByRole('heading', {name: 'Workshop date saved', exact: true}).waitFor();
        await open(participant, 'events');
        assert.deepEqual(await participant.locator('#workshop-dates tbody tr').allTextContents(), ['Map reading2027-02-18Library', 'Bookbinding2027-01-12Studio']);
        await picture(participant, '19-calendar-saved-dates', {height: 360});
        console.log('PASS calendar: shipped popup, selected day 18, unchanged title, normal submit, exact stored ISO date and two-row entry-order DAT list');

        const output = process.env.U5_DOCUMENTATION_OUTPUT;
        for (const form of ['workshopchoice', 'workshopformat']) {
            const response = await editor.request.get(origin + '/u5admin/formdata2csv.php?n=' + form + '&s=1&f=');
            assert.equal(response.status(), 200);
            fs.writeFileSync(path.join(output, form + '.csv'), await response.body());
        }
        const script = path.join(process.env.U5_DOCUMENTATION_SOURCE, 'docs/examples/survey/join-survey.py');
        const inputs = ['workshopchoice.csv', 'workshopformat.csv'].map(file => path.join(output, file));
        const joinOutput = fs.mkdtempSync(path.join(output, 'survey-join-'));
        const joined = path.join(joinOutput, 'workshop-joined.csv');
        const run = spawnSync('python3', [script, ...inputs, joined], {encoding: 'utf8'});
        assert.equal(run.status, 0, run.stderr);
        assert.match(run.stdout, /3 starts; 2 finishes; 1 incomplete/);
        assert.match(fs.readFileSync(joined, 'utf8'), /lee@example.org;Map reading;;;no/);
        assert.notEqual(spawnSync('python3', [script, ...inputs, joined]).status, 0);
        const repeated = path.join(output, 'repeated-finishes.csv');
        const finishLines = fs.readFileSync(inputs[1], 'utf8').trim().split(/\r?\n/);
        fs.writeFileSync(repeated, [...finishLines, finishLines[1]].join('\n') + '\n');
        const rejected = spawnSync('python3', [script, inputs[0], repeated, path.join(joinOutput, 'rejected-join.csv')], {encoding: 'utf8'});
        assert.notEqual(rejected.status, 0);
        assert.match(rejected.stderr, /repeated addresses/);
        assert.equal(fs.existsSync(path.join(joinOutput, 'rejected-join.csv')), false);
        console.log('PASS survey join: actual CSV exports, preserved plus address, three starts/two finishes, incomplete retained and overwrite refused');

        await exerciseImportedMail(editor, origin);
    } catch (error) {
        fs.writeFileSync(path.join(process.env.U5_DOCUMENTATION_OUTPUT, 'handbook-failure.html'), await editor.content());
        fs.writeFileSync(path.join(process.env.U5_DOCUMENTATION_OUTPUT, 'handbook-participant-failure.html'), await participant.content());
        throw error;
    } finally {
        await participant.context().close();
        await editor.context().close();
        await guest.context().close();
    }
}

async function exerciseImportedMail(editor, origin) {
    const guide = fs.readFileSync(path.join(process.env.U5_DOCUMENTATION_SOURCE, 'docs/serial-mail.md'), 'utf8');
    const cells = guide.match(/```tsv\n(.*?)\n```/s)[1];
    const importedGuide = guide.split('### Copy a concrete spreadsheet example')[1].split('## 2. Compose the job')[0];
    const template = importedGuide.match(/^```text\nFrom: ([^\n]+)\nTo: ([^\n]+)\nSubject: ([^\n]+)\n\n(.+?)\n```$/ms);
    const [, from, to, subject, message] = template;
    const mailbox = process.env.U5_DOCUMENTATION_MAILBOX;
    const before = fs.readdirSync(mailbox).length;

    await editor.goto(origin + '/u5admin/formdata.php');
    const importing = editor.waitForEvent('popup');
    await editor.getByRole('link', {name: 'import from Excel'}).click();
    const sheet = await importing;
    await sheet.locator('input[name="target"]').fill('workshopcontacts');
    await sheet.locator('select[name="h"]').selectOption({label: '1st row in my data'});
    await sheet.locator('#csv').fill(cells);
    await picture(sheet, '24-spreadsheet-import', {selector: 'body', height: 620,
        marks: [sheet.locator('input[name="target"]'), sheet.locator('select[name="h"]'),
            sheet.locator('#csv'), sheet.getByRole('button', {name: 'start import now'})]});
    await sheet.getByRole('button', {name: 'start import now'}).click();
    await sheet.waitForURL(url => url.pathname.endsWith('/formdata2.php') && url.searchParams.get('s') === '7');
    assert.equal(await sheet.locator('select[id^="sel"]').count(), 2);
    await sheet.close();
    await editor.reload();
    const mailing = editor.waitForEvent('popup');
    await editor.getByRole('row').filter({hasText: 'workshopcontacts'}).getByRole('link', {name: 'mail', exact: true}).click();
    const mail = await mailing;
    await mail.getByRole('combobox').filter({has: mail.getByRole('option', {name: /copy.*paste csv.excel import/})}).selectOption('7');
    await mail.getByText(/Serial mail will be sent to all 2 records/).waitFor();
    await mail.getByRole('link', {name: 'Send serial mails to the above data selection'}).click();
    await mail.getByText('[email]', {exact: true}).waitFor();
    const list = mail.frameLocator('iframe[name="ml"]');
    const fields = mail.frameLocator('iframe[name="me"]').locator('form[name="form"]');
    const previewArea = mail.frameLocator('iframe[name="mp"]');
    const shown = previewArea.frameLocator('frame[name="mapr_view"]');
    const controls = previewArea.frameLocator('frame[name="mapr_menu"]');
    mail.once('dialog', dialog => dialog.accept(subject));
    await list.getByRole('button', {name: /new mailjob/}).click();
    await fields.locator('[name="mfrom"]').fill(from);
    await fields.locator('[name="mto"]').fill(to);
    await fields.locator('[name="mmessage"]').fill(message);
    await shown.locator('#mmessage').filter({hasText: 'Thank you for registering'}).waitFor();
    const visited = new Set();
    for (let i = 0; i < 2; i++) {
        const address = (await shown.locator('#mto').innerText()).trim();
        const name = address === 'jo@example.org' ? 'Jo' : 'Alex';
        assert.ok(['jo@example.org', 'alex+workshop@example.org'].includes(address));
        assert.equal(await shown.locator('#mailsubject').innerText(), 'Workshop arrangements for ' + name);
        assert.ok((await shown.locator('#mmessage').innerText()).includes('Dear ' + name + ','));
        visited.add(address);
        if (i === 0) {
            await controls.getByRole('button', {name: '>', exact: true}).click();
            await shown.locator('#mto').filter({hasText: address === 'jo@example.org' ? 'alex+workshop@example.org' : 'jo@example.org'}).waitFor();
        }
    }
    assert.equal(visited.size, 2);
    await fields.getByRole('button', {name: /save mailjob/}).click();
    await list.getByRole('link', {name: 'test', exact: true}).click();
    await list.getByRole('button', {name: /TESTED, NOTHING SENT/}).waitFor();
    assert.equal((await list.locator('#errors').innerText()).trim(), '');
    assert.equal(fs.readdirSync(mailbox).length, before);
    await mail.close();
    console.log('PASS spreadsheet mailing: printed TSV, status 7, unstarred variables, two actual personalised previews, saved job and dry run without extra delivery');
}

module.exports = {exerciseHandbook};
