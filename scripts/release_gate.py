"""Verify release inputs against live repository state. No network writes by default."""
import argparse
from io import BytesIO
from zipfile import ZipFile
import hashlib
import json
import os
from pathlib import Path
import re
import subprocess

BRANCHES = ('main', 'V13-more-Img-Formats', 'V14-JS-CSS-HTML-Exports',
            'V15-Phrase-Search-and-OIDC', 'V16-Default-Design', 'V17-New-Responsive-Layouts')
CASES = tuple(f'R{i:02}' for i in range(1, 15))
REPO = 'u5cms/u5cms'


def require(ok, message):
    if not ok:
        raise ValueError(message)


def version(tag):
    require(isinstance(tag, str) and re.fullmatch(r'v[0-9]+(?:\.[0-9]+){2,3}', tag), 'Invalid version')
    return tuple(map(int, tag[1:].split('.')))


def check_record(record, heads, baseline):
    require(set(record) == {'tag', 'baseline', 'heads', 'package', 'evidence'}, 'Incomplete record')
    require(record['baseline'] == baseline and version(record['tag']) > version(baseline),
            'The previous release or proposed version has changed')
    require(set(heads) == set(BRANCHES) and record['heads'] == heads, 'Branch heads changed')
    for ref in heads.values():
        require(re.fullmatch('[0-9a-f]{40}', ref), 'Invalid commit ID')
    evidence = record['evidence']
    require(set(evidence) == set(CASES), 'Missing or unexpected evidence')
    for digest in [record['package'], *evidence.values()]:
        require(re.fullmatch('[0-9a-f]{64}', digest) and len(set(digest)) > 1, 'Invalid digest')
    require(len(set(evidence.values())) == len(CASES), 'Use a separate record for each case')


def check_run(branch, sha, run, jobs):
    require(run['head_branch'] == branch and run['head_sha'] == sha and run['event'] == 'push'
            and run['path'] == '.github/workflows/stable-release.yml'
            and run['status'] == 'completed' and run['conclusion'] == 'success',
            f'{branch} has no successful acceptance run for its current head')
    require({'acceptance (8.3)', 'acceptance (8.4)'} <= {j['name'] for j in jobs},
            f'{branch} has an incomplete matrix')
    for job in jobs:
        require(job['conclusion'] == 'success' and job['head_sha'] == sha,
                f'{branch} has an unsuccessful job')
        if job['name'].startswith('acceptance ('):
            steps = {s['name'] for s in job['steps'] if s['conclusion'] == 'success'}
            require({'PHP, search, ownership, Rename and mail contracts',
                     'Browser login, backend and recovery'} <= steps, f'{branch} skipped required tests')


def gh(*args):
    return subprocess.check_output(['gh', *args], text=True).strip()


def api(path):
    return json.loads(gh('api', f'repos/{REPO}/{path}'))


def check_contracts(branch, sha, run):
    require(run['head_branch'] == branch and run['head_sha'] == sha and run['event'] == 'push'
            and run['status'] == 'completed' and run['conclusion'] == 'success',
            'Branch contracts did not pass for ' + branch)
    page = api(f"actions/runs/{run['id']}/jobs?filter=latest&per_page=100")
    jobs = page['jobs']
    required = {'regression (8.3)', 'regression (8.4)', 'regression (8.5)'}
    require(page['total_count'] == len(jobs) and required <= {j['name'] for j in jobs},
            'Incomplete regression matrix for ' + branch)
    for job in jobs:
        require(job['head_sha'] == sha and job['conclusion'] == 'success',
                'Unsuccessful regression job for ' + branch)
        if job['name'] in required:
            steps = {s['name'] for s in job['steps'] if s['conclusion'] == 'success'}
            require({'Configuration, conference and original-reference contracts',
                     'Inherited indexing behaviour',
                     'Declared feature, browser and recovery regressions'} <= steps,
                    'Incomplete regression steps for ' + branch)


def heads():
    return {b: api('git/ref/heads/' + b)['object']['sha'] for b in BRANCHES}


def baseline():
    return api('releases/latest')['tag_name']


def verify(record):
    current = heads()
    check_record(record, current, baseline())
    require(os.environ['GITHUB_REPOSITORY'] == REPO and os.environ['GITHUB_REF'] == 'refs/heads/main'
            and os.environ['GITHUB_SHA'] == current['main'], 'Workflow must run from the current main commit')
    tag = record['tag']
    require(not any(r['ref'] == 'refs/tags/' + tag for r in api('git/matching-refs/tags/' + tag)),
            'Tag already exists')
    for filename, label in [('index.php', 'u5CMS version '), ('u5admin/pidvesanavi.inc.php', 'logout u5CMS ')]:
        data = Path(filename).read_bytes()
        require(re.findall(re.escape(label.encode()) + rb'([0-9.]+)', data) == [tag[1:].encode()],
                'Source version mismatch in ' + filename)
    require(Path('docs/release-' + tag[1:] + '.md').is_file(), 'Missing release notes')
    for branch, sha in current.items():
        query = f'actions/workflows/stable-release.yml/runs?event=push&branch={branch}&head_sha={sha}&per_page=1'
        runs = api(query)['workflow_runs']
        require(len(runs) == 1, f'No acceptance run for {branch}')
        run = runs[0]
        page = api(f"actions/runs/{run['id']}/jobs?filter=latest&per_page=100")
        require(page['total_count'] == len(page['jobs']), 'Incomplete job list')
        check_run(branch, sha, run, page['jobs'])
        if branch != 'main':
            extra = api(f'actions/runs?event=push&branch={branch}&head_sha={sha}&per_page=100')
            contract = [r for r in extra['workflow_runs'] if r['name'] == 'u5CMS regression contracts']
            require(contract, 'Missing branch contracts for ' + branch)
            check_contracts(branch, sha, contract[0])
        print(branch, sha, run['html_url'])
    check_record(record, heads(), baseline())


def verify_package(package, tag, commit):
    # Compare bytes, including binary files and the text of symbolic links.
    raw = subprocess.check_output(['git', 'archive', '--format=zip', commit])
    prefix = 'u5CMS_' + tag[1:] + '/'
    with ZipFile(BytesIO(raw)) as source, ZipFile(package) as built:
        tracked = {p for p in source.namelist() if not p.endswith('/')}
        names = built.namelist()
        require(len(names) == len(set(names)), 'Duplicate archive entry')
        require(all(p.startswith(prefix) and '..' not in p.split('/') and chr(92) not in p
                    for p in names), 'Unexpected archive path')
        files = {p[len(prefix):] for p in names if not p.endswith('/')}
        require(not tracked - files and files - tracked <= {'config.php', 'favicon.ico'},
                'Wrong package contents')
        for path in sorted(tracked):
            require(built.read(prefix + path) == source.read(path), 'Archive mismatch in ' + path)
        if 'config.php' in files - tracked:
            require(hashlib.sha256(built.read(prefix + 'config.php')).hexdigest()
                    == '20f2a67d53b9c1a4a8757bf719725f6b5f4a9157e91f2d8f14224df35ab14eb3',
                    'Unreviewed configuration template')
        if 'favicon.ico' in files - tracked:
            require(hashlib.sha256(built.read(prefix + 'favicon.ico')).hexdigest()
                    == 'e015996d91462e6bfeada6ff99d12b0bab9d7f397f3a5690f9e1e1d6df7296e1',
                    'Unreviewed distribution icon')
    return hashlib.sha256(package.read_bytes()).hexdigest()


def complete(record, inventory, downloads):
    check_record(record, record['heads'], record['baseline'])
    tag = record['tag']
    require(api('releases/tags/' + tag)['draft'] is False and baseline() == tag,
            'Published release not confirmed')
    require(api('git/ref/tags/' + tag)['object']['sha'] == record['heads']['main'],
            'Tag does not point directly at the accepted commit')
    require(heads() == record['heads'], 'Reconcile subsequent branch updates before sign-off')
    expected = inventory['targets']
    results = inventory['verified']
    require(isinstance(expected, list) and expected and isinstance(results, dict)
            and all(isinstance(target, str) and target.strip() for target in expected)
            and len(expected) == len(set(expected)) and set(expected) == set(results),
            'Deployment coverage is incomplete')
    for target in expected:
        row = results[target]
        require(row['commit'] == record['heads']['main'] and
                all(row[k] is True for k in ('backup', 'files', 'local_changes', 'customer', 'editor')),
                'Missing deployment check')
    require(len(downloads) == 2 and not Path(downloads[0]).samefile(downloads[1]),
            'Supply separate files for the two public downloads')
    for language, archive in zip(('de', 'en'), downloads, strict=True):
        require(inventory['versions'][language] == tag[1:], 'Incorrect published version')
        require(verify_package(archive, tag, record['heads']['main']) == record['package'],
                'Public download differs from the pilot package')
    print(tag, 'verified across', len(expected), 'targets and both downloads')


def prepare(tag, folder, package):
    current, previous = heads(), baseline()
    digest = verify_package(package, tag, current['main'])
    record = dict(tag=tag, baseline=previous, heads=current, package=digest, evidence={})
    for case in CASES:
        raw = (folder / (case + '.json')).read_bytes()
        item = json.loads(raw)
        require(item['case'] == case and item['result'] == 'pass' and item['heads'] == current
                and item['baseline'] == previous and item['package'] == digest and item['tag'] == tag
                and isinstance(item['proof'], str) and item['proof'].strip(), 'Unverified case ' + case)
        record['evidence'][case] = hashlib.sha256(raw).hexdigest()
    check_record(record, current, previous)
    return record


def record_digest(record):
    canonical = json.dumps(record, sort_keys=True, separators=(',', ':')).encode()
    return hashlib.sha256(canonical).hexdigest()


def require_preflight(record):
    run_id = os.environ.get('PREFLIGHT_RUN_ID', '')
    require(re.fullmatch('[1-9][0-9]*', run_id) and run_id != os.environ.get('GITHUB_RUN_ID'),
            'Supply the ID of a separate successful dry run')
    run = api('actions/runs/' + run_id)
    sha = record['heads']['main']
    require(run['path'] == '.github/workflows/verified-release.yml'
            and run['event'] == 'workflow_dispatch' and run['head_branch'] == 'main'
            and run['head_sha'] == sha and run['status'] == 'completed'
            and run['conclusion'] == 'success', 'Preflight did not succeed on this candidate')
    page = api(f'actions/runs/{run_id}/attempts/{run["run_attempt"]}/jobs?per_page=100')
    successful = {j['name'] for j in page['jobs']
                  if j['head_sha'] == sha and j['conclusion'] == 'success'}
    require(page['total_count'] == len(page['jobs']) and
            {'controls', 'media', 'Release preflight', 'Preflight record ' + record_digest(record)} <= successful,
            'A complete dry run with the same record is required')


def require_tag_protection():
    # Pin the reviewed rule and scope. Do not interpret arbitrary GitHub glob patterns.
    policy = api('rulesets/29357617')
    refs = policy.get('conditions', {}).get('ref_name', {})
    require(policy.get('target') == 'tag' and policy.get('enforcement') == 'active'
            and 'refs/tags/v[0-9]*' in refs.get('include', []) and refs.get('exclude') == [],
            'Version tag protection is inactive or its scope has changed')
    required = {'acceptance (8.3)', 'acceptance (8.4)', 'u5CMS release approval'}
    for rule in policy.get('rules', []):
        if rule['type'] != 'required_status_checks':
            continue
        params = rule['parameters']
        if params.get('do_not_enforce_on_create') is False:
            required.difference_update(check['context'] for check in params['required_status_checks']
                                       if check.get('integration_id') == 15368)
    require(not required, 'Version tag protection lacks required GitHub Actions checks on creation')


def release(record, publish=False):
    verify(record)
    require_tag_protection()
    if publish or os.environ.get('REQUEST_PUBLICATION') == 'true':
        require_preflight(record)
    elif os.environ.get('GITHUB_OUTPUT'):
        with open(os.environ['GITHUB_OUTPUT'], 'a', encoding='utf-8') as output:
            print('digest=' + record_digest(record), file=output)
    if publish:
        require(os.environ['GITHUB_EVENT_NAME'] == 'workflow_dispatch', 'Manual release only')
        tag = record['tag']
        print(gh('release', 'create', tag, '--repo', REPO, '--target', record['heads']['main'],
                 '--title', 'u5CMS ' + tag[1:], '--notes-file', 'docs/release-' + tag[1:] + '.md'))


if __name__ == '__main__':
    parser = argparse.ArgumentParser()
    sub = parser.add_subparsers(dest='mode', required=True)
    create = sub.add_parser('prepare')
    create.add_argument('tag')
    create.add_argument('folder', type=Path)
    create.add_argument('package', type=Path)
    finish = sub.add_parser('complete')
    finish.add_argument('record', type=Path)
    finish.add_argument('inventory', type=Path)
    finish.add_argument('downloads', type=Path, nargs=2)
    sub.add_parser('verify')
    sub.add_parser('publish')
    args = parser.parse_args()
    if args.mode == 'prepare':
        print(json.dumps(prepare(args.tag, args.folder, args.package), separators=(',', ':')))
    elif args.mode == 'complete':
        complete(json.loads(args.record.read_bytes()), json.loads(args.inventory.read_bytes()), args.downloads)
    else:
        release(json.loads(os.environ['RELEASE_RECORD']), args.mode == 'publish')

