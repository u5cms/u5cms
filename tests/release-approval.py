"""Exercise the approval workflow offline, including stale and incomplete receipts."""
from copy import deepcopy
from pathlib import Path
from unittest.mock import patch
import json
import os
import subprocess
import textwrap
import unittest

workflow = Path(__file__).resolve().parents[1] / '.github/workflows/release-approval.yml'
source = workflow.read_text()
program = compile(textwrap.dedent(source.split("python3 - <<'PY'\n")[1].rsplit('          PY', 1)[0]),
                  str(workflow), 'exec')


class Approval(unittest.TestCase):
    def setUp(self):
        sha, digest = 'a' * 40, 'bc' * 32
        self.env = dict(GITHUB_REPOSITORY='u5cms/u5cms', GITHUB_SHA=sha,
                        GITHUB_REF='refs/heads/approve-release/123-' + digest)
        self.run = dict(path='.github/workflows/verified-release.yml', event='workflow_dispatch',
                        head_branch='main', head_sha=sha, status='completed', conclusion='success', run_attempt=2)
        self.jobs = [dict(name=name, head_sha=sha, conclusion='success') for name in
                     ['controls', 'media', 'Release preflight', 'Preflight record ' + digest]]
        self.jobs.append(dict(name='publish', head_sha=sha, conclusion='skipped'))
        self.heads = [sha, sha]

    def reply(self, args):
        self.assertEqual(args[:2], ['gh', 'api'])
        path = args[2].removeprefix('repos/u5cms/u5cms/')
        if path == 'git/ref/heads/main':
            return json.dumps({'object': {'sha': self.heads.pop(0)}})
        if path == 'actions/runs/123':
            return json.dumps(self.run)
        self.assertEqual(path, 'actions/runs/123/attempts/2/jobs?per_page=100')
        return json.dumps(dict(total_count=5, jobs=self.jobs))

    def check(self):
        with patch.dict(os.environ, self.env), patch.object(subprocess, 'check_output', self.reply):
            exec(program, {})

    def test_valid(self):
        self.check()
        self.assertEqual(self.heads, [])
        self.assertNotIn(': write', source)

    def test_ref(self):
        self.env['GITHUB_REF'] = 'refs/heads/approve-release/123-invalid'
        with self.assertRaises(SystemExit):
            self.check()

    def test_stale_main(self):
        self.heads[1] = '0' * 40
        with self.assertRaises(SystemExit):
            self.check()

    def test_run(self):
        for key in self.run.keys() - {'run_attempt'}:
            with self.subTest(key=key), patch.dict(self.run, {key:'unexpected'}):
                self.heads = ['a' * 40] * 2
                with self.assertRaises(SystemExit):
                    self.check()

    def test_jobs(self):
        original = deepcopy(self.jobs)
        for index in range(len(original)):
            self.jobs = deepcopy(original)
            self.jobs[index]['conclusion'] = 'failure'
            self.heads = ['a' * 40] * 2
            with self.assertRaises(SystemExit):
                self.check()
        self.jobs = original
        self.jobs[3]['name'] = 'Preflight record ' + 'ab' * 32
        self.heads = ['a' * 40] * 2
        with self.assertRaises(SystemExit):
            self.check()
        self.jobs.pop()
        self.heads = ['a' * 40] * 2
        with self.assertRaises(SystemExit):
            self.check()


if __name__ == '__main__':
    unittest.main()
