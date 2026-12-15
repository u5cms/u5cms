"""Run the candidate's public media tests against the recorded Git trees."""
from io import BytesIO
import json
import os
from pathlib import Path
import subprocess
import sys
from tempfile import TemporaryDirectory
from zipfile import ZipFile

from release_gate import BRANCHES, require


def revision(ref):
    return subprocess.check_output(['git', 'rev-parse', '--verify', ref + '^{commit}'],
                                   text=True).strip()


def sources(event, record):
    checkout = revision('HEAD')
    if event == 'pull_request':
        return {'pull request': checkout}
    require(event == 'workflow_dispatch' and os.environ['GITHUB_REF'] == 'refs/heads/main',
            'Release media checks must run on main')
    current = {name: revision('refs/remotes/origin/' + name) for name in BRANCHES}
    require(checkout == current['main'] == os.environ['GITHUB_SHA']
            and json.loads(record)['heads'] == current, 'Media check revisions changed')
    return current


def exercise(name, commit):
    print('Checking public media', name, commit, flush=True)
    with TemporaryDirectory() as folder:
        raw = subprocess.check_output(['git', 'archive', '--format=zip', commit])
        with ZipFile(BytesIO(raw)) as archive:
            archive.extractall(folder)
        subprocess.run(['php', 'tests/provision-reference-labels.php', folder], check=True)
        env = dict(os.environ, U5_MEDIA_SOURCE=folder)
        test = [sys.executable, 'tests/public-file-http.py']
        subprocess.run(test, env=env, check=True)
        for browser in ('chromium', 'firefox'):
            print(name, browser, flush=True)
            subprocess.run(test + ['--browser'], env=dict(env, U5_TEST_ENGINE=browser), check=True)


if __name__ == '__main__':
    for branch, sha in sources(os.environ['GITHUB_EVENT_NAME'], os.environ.get('RELEASE_RECORD')).items():
        exercise(branch, sha)
