"""No network or writes to GitHub. Exercise the real publication boundary."""
from copy import deepcopy
import hashlib
import json
import os
from pathlib import Path
import sys
import tempfile
import unittest
from unittest.mock import patch

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / 'scripts'))
import release_gate as gate
import release_media


class Publication(unittest.TestCase):
    def setUp(self):
        self.heads = {b: hashlib.sha1(b.encode()).hexdigest() for b in gate.BRANCHES}
        self.record = dict(tag='v99.1.1', baseline='v99.1.0', heads=self.heads.copy(),
                           package=hashlib.sha256(b'fixture').hexdigest(),
                           evidence={c: hashlib.sha256(c.encode()).hexdigest() for c in gate.CASES})
        self.tag_checks = dict(do_not_enforce_on_create=False, required_status_checks=[
            dict(context=name, integration_id=15368)
            for name in ('acceptance (8.3)', 'acceptance (8.4)', 'u5CMS release approval')])
        self.tag_rule = dict(target='tag', enforcement='active',
                             conditions=dict(ref_name=dict(include=['refs/tags/v[0-9]*'], exclude=[])),
                             rules=[dict(type='required_status_checks', parameters=self.tag_checks)])
        self.failure = None
        self.calls = []
        self.tmp = tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        self.addCleanup(os.chdir, os.getcwd())
        os.chdir(self.tmp.name)
        Path('u5admin').mkdir()
        Path('docs').mkdir()
        Path('docs/release-99.1.1.md').write_text('Fixture')
        Path('index.php').write_text('u5CMS version 99.1.1')
        Path('u5admin/pidvesanavi.inc.php').write_text('logout u5CMS 99.1.1')
        for context in (patch.dict(os.environ, GITHUB_REPOSITORY=gate.REPO,
                                   GITHUB_REF='refs/heads/main', GITHUB_SHA=self.heads['main'],
                                   GITHUB_EVENT_NAME='workflow_dispatch', PREFLIGHT_RUN_ID='123',
                                   REQUEST_PUBLICATION='false', GITHUB_RUN_ID='456', GITHUB_OUTPUT='output'),
                        patch.object(gate, 'api', self.api),
                        patch.object(gate, 'gh', lambda *a: self.calls.append(a) or 'Simulated only')):
            context.start()
            self.addCleanup(context.stop)

    def api(self, path):
        if path == 'rulesets/29357617':
            return deepcopy(self.tag_rule)
        if path == 'actions/runs/123':
            return dict(path='.github/workflows/verified-release.yml', event='workflow_dispatch',
                        head_branch='main', head_sha=self.heads['main'], status='completed',
                        conclusion='failure' if self.failure == 'dry-run' else 'success', run_attempt=2)
        if path == 'actions/runs/123/attempts/2/jobs?per_page=100':
            jobs = [dict(name=n, conclusion='success', head_sha=self.heads['main'])
                    for n in ('controls', 'media', 'Release preflight', 'Preflight record ' + gate.record_digest(self.record))]
            if self.failure == 'media':
                jobs[1]['conclusion'] = 'failure'
            if self.failure == 'receipt':
                jobs[-1]['conclusion'] = 'skipped'
            return dict(total_count=len(jobs), jobs=jobs)
        if path == 'releases/latest':
            return {'tag_name': 'v99.1.0'}
        if path.startswith('git/ref/heads/'):
            return {'object': {'sha': self.heads[path.split('/')[-1]]}}
        if path.startswith('git/matching-refs/tags/'):
            return []
        if path.startswith('actions/runs/contracts-'):
            branch = path.split('/')[2].removeprefix('contracts-')
            steps = [dict(name=name, conclusion='success') for name in (
                'Configuration, conference and original-reference contracts',
                'Inherited indexing behaviour', 'Declared feature, browser and recovery regressions')]
            jobs = [dict(name=f'regression ({php})', conclusion='success', steps=deepcopy(steps),
                         head_sha=self.heads[branch]) for php in ('8.3', '8.4', '8.5')]
            if self.failure == 'contract-missing':
                jobs.pop()
            if self.failure == 'contract-skipped':
                jobs[-1]['steps'][-1]['conclusion'] = 'skipped'
            if self.failure == 'contract-stale':
                jobs[-1]['head_sha'] = '0' * 40
            if self.failure == 'contract-failed':
                jobs[-1]['conclusion'] = 'failure'
            return dict(total_count=len(jobs) + int(self.failure == 'contract-partial'), jobs=jobs)
        if '/jobs?' in path:
            branch = path.split('/')[2]
            steps = [{'name': n, 'conclusion': 'success'} for n in (
                'PHP, search, ownership, Rename and mail contracts', 'Browser login, backend and recovery')]
            jobs = [dict(name='acceptance (' + php + ')', conclusion='success', steps=steps,
                         head_sha=self.heads[branch]) for php in ('8.3', '8.4')]
            if branch == self.failure:
                jobs[1]['conclusion'] = 'failure'
            if self.failure == 'missing':
                jobs.pop()
            if self.failure == 'skipped':
                steps[1]['conclusion'] = 'skipped'
            return dict(total_count=len(jobs), jobs=jobs)
        if path.startswith('actions/runs?'):
            branch = path.split('branch=')[1].split('&')[0]
            return dict(workflow_runs=[dict(name='u5CMS regression contracts', conclusion='success',
                event='push', status='completed', head_branch=branch, head_sha=self.heads[branch],
                id='contracts-' + branch)])
        branch = path.split('branch=')[1].split('&')[0]
        return dict(workflow_runs=[dict(id=branch, head_branch=branch, head_sha=self.heads[branch],
            path='.github/workflows/stable-release.yml', event='push', status='completed',
            conclusion='success', html_url='https://example.invalid/run')])

    def blocked(self, record):
        with self.assertRaises(ValueError):
            gate.release(record, publish=True)
        self.assertFalse(self.calls)

    def test_media_revisions(self):
        def revision(ref):
            return self.heads['main' if ref == 'HEAD' else ref.removeprefix('refs/remotes/origin/')]
        with patch.object(release_media, 'revision', side_effect=revision):
            self.assertEqual(release_media.sources('pull_request', None), {'pull request': self.heads['main']})
            record = json.dumps(self.record)
            self.assertEqual(release_media.sources('workflow_dispatch', record), self.heads)
            for name in gate.BRANCHES:
                changed = deepcopy(self.record)
                changed['heads'][name] = 'a' * 40
                with self.subTest(branch=name), self.assertRaises(ValueError):
                    release_media.sources('workflow_dispatch', json.dumps(changed))
            with patch.dict(os.environ, GITHUB_SHA='b' * 40), self.assertRaises(ValueError):
                release_media.sources('workflow_dispatch', record)

    def test_failures(self):
        for self.failure in (*gate.BRANCHES, 'missing', 'skipped'):
            with self.subTest(failure=self.failure):
                self.blocked(self.record)

    def test_incomplete_branch_contracts_block_publication(self):
        for self.failure in ('contract-missing', 'contract-skipped', 'contract-stale',
                             'contract-failed', 'contract-partial'):
            with self.subTest(failure=self.failure):
                self.blocked(self.record)

    def test_tag_protection_required_at_both_stages(self):
        refs = self.tag_rule['conditions']['ref_name']
        checks = self.tag_checks['required_status_checks']
        changes = [(self.tag_rule, 'target', 'branch'), (self.tag_rule, 'enforcement', 'evaluate'),
                   (refs, 'include', ['refs/tags/v1*']), (refs, 'exclude', [self.record['tag']]),
                   (self.tag_checks, 'do_not_enforce_on_create', True),
                   (self.tag_rule, 'rules', []), (checks[-1], 'integration_id', None)]
        for missing in checks:
            changes.append((self.tag_checks, 'required_status_checks',
                            [check for check in checks if check != missing]))
        for obj, key, value in changes:
            with self.subTest(key=key, value=value), patch.dict(obj, {key: value}):
                with self.assertRaisesRegex(ValueError, 'tag protection'):
                    gate.release(self.record)
                self.assertFalse(Path('output').exists())
                self.blocked(self.record)

    def test_tag_protection_rechecked_after_preflight(self):
        gate.release(self.record)
        self.tag_rule['enforcement'] = 'disabled'
        self.blocked(self.record)

    def test_stale_head(self):
        self.record['heads'][gate.BRANCHES[-1]] = 'a' * 40
        self.blocked(self.record)

    def test_missing_evidence(self):
        for case in gate.CASES:
            record = deepcopy(self.record)
            del record['evidence'][case]
            self.blocked(record)

    def test_old_version(self):
        self.record['tag'] = self.record['baseline']
        self.blocked(self.record)

    def test_incomplete_rollout_or_wrong_download(self):
        for file in ('de', 'en'):
            Path(file).write_bytes(b'fixture')
        inventory = dict(targets=['one', 'two'], verified={}, versions={'de':'99.1.1','en':'99.1.1'})
        with patch.object(gate, 'baseline', return_value=self.record['tag']), \
             patch.object(gate, 'api', side_effect=[{'draft':False}, {'object':{'sha':self.heads['main']}}] * 3), \
             patch.object(gate, 'heads', return_value=self.heads), \
             patch.object(gate, 'verify_package', side_effect=[self.record['package'], 'bad',
                                                              self.record['package'], self.record['package']]):
            with self.assertRaises(ValueError):
                gate.complete(self.record, inventory, ['de', 'en'])
            for host in inventory['targets']:
                inventory['verified'][host] = dict(commit=self.heads['main'], backup=True,
                    files=True, local_changes=True, customer=True, editor=True)
            with self.assertRaises(ValueError):
                gate.complete(self.record, inventory, ['de', 'en'])
            gate.complete(self.record, inventory, ['de', 'en'])

    def test_technical_review_does_not_complete_distribution(self):
        targets = ['north.example', 'south.example']
        verified = {name: dict(commit=self.heads['main'], backup=True, files=True,
                               local_changes=True, customer=True, editor=True) for name in targets}
        inventory = dict(targets=targets, verified=verified, versions=dict(de='99.1.1', en='99.1.1'))
        responses = {'releases/tags/v99.1.1': {'draft': False},
                     'git/ref/tags/v99.1.1': {'object': {'sha': self.heads['main']}}}
        with (patch.object(gate, 'baseline', return_value=self.record['tag']),
              patch.object(gate, 'api', side_effect=responses.__getitem__),
              patch.object(gate, 'heads', return_value=self.heads),
              patch.object(gate, 'verify_package', return_value=self.record['package']) as verify):
            for target in targets:
                for field in ('customer', 'editor'):
                    for value in (False, None, 'outside scope', 'pending', 'true', 1):
                        with self.subTest(target=target, field=field, value=value):
                            partial = deepcopy(inventory)
                            partial['verified'][target][field] = value
                            with self.assertRaisesRegex(ValueError, 'Missing deployment check'):
                                gate.complete(self.record, partial, ['de', 'en'])
            verify.assert_not_called()

    def test_distribution_inputs(self):
        row = dict(commit=self.heads['main'], backup=True, files=True, local_changes=True,
                   customer=True, editor=True)
        versions = dict(de='99.1.1', en='99.1.1')
        inventory = dict(targets=['one'], verified={'one': row}, versions=versions)
        de, en, alias = Path('de.zip'), Path('en.zip'), Path('alias.zip')
        for file in (de, en):
            file.write_bytes(b'fixture')
        alias.hardlink_to(de)
        responses = {'releases/tags/v99.1.1': {'draft': False},
                     'git/ref/tags/v99.1.1': {'object': {'sha': self.heads['main']}}}
        with (patch.object(gate, 'baseline', return_value=self.record['tag']),
              patch.object(gate, 'api', side_effect=responses.__getitem__),
              patch.object(gate, 'heads', return_value=self.heads),
              patch.object(gate, 'verify_package', return_value=self.record['package'])):
            for second in (de, alias):
                with self.subTest(second=second), self.assertRaises(ValueError):
                    gate.complete(self.record, inventory, [de, second])
            for targets, verified in [([' '], {' ': row}), ('a', {'a': row}),
                                      ({'one': True}, {'one': row})]:
                bad = dict(targets=targets, verified=verified, versions=versions)
                with self.subTest(targets=targets), self.assertRaises(ValueError):
                    gate.complete(self.record, bad, [de, en])
            gate.complete(self.record, inventory, [de, en])

    def test_preflight_required_for_approval_and_publication(self):
        with patch.dict(os.environ, REQUEST_PUBLICATION='true'):
            for run_id in ('', '456', 'invalid'):
                with patch.dict(os.environ, PREFLIGHT_RUN_ID=run_id):
                    with self.assertRaisesRegex(ValueError, 'separate successful'):
                        gate.release(self.record)
                    self.blocked(self.record)
            for self.failure in ('dry-run', 'receipt', 'media'):
                self.blocked(self.record)
            self.failure = None
            for key in ('package', 'evidence'):
                changed = deepcopy(self.record)
                if key == 'package':
                    changed[key] = 'ab' * 32
                else:
                    changed[key]['R14'] = 'cd' * 32
                with self.assertRaisesRegex(ValueError, 'same record'):
                    gate.release(changed)
                self.blocked(changed)

    def test_no_implicit_publication(self):
        gate.release(self.record)
        self.assertEqual(self.calls, [])
        self.assertEqual(Path('output').read_text().strip(), 'digest=' + gate.record_digest(self.record))
        gate.release(self.record, publish=True)
        self.assertEqual(len(self.calls), 1)
        self.assertEqual(self.calls[0][:3], ('release', 'create', self.record['tag']))
        self.assertIn(self.heads['main'], self.calls[0])


if __name__ == '__main__':
    unittest.main()

