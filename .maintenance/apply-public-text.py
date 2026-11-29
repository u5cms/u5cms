import base64
import gzip
import hashlib
import json
import os
import re
import subprocess
import tempfile
from pathlib import Path


def git(*args, data=None, env=None):
    return subprocess.check_output(['git', *args], input=data, env=env)


def main():
    packed = Path('.maintenance/public-text-plan.b64').read_text()
    plan = json.loads(gzip.decompress(base64.b64decode(packed)))
    assert len(plan['branches']) == 189
    assert len({b['branch'] for b in plan['branches']}) == 189
    git('fetch', '--quiet', '--no-tags', 'origin', '+refs/heads/*:refs/remotes/origin/*')
    remote = {ref:sha for sha,ref in (line.split() for line in git('ls-remote', '--heads', 'origin').decode().splitlines())}
    for branch in plan['branches']:
        assert re.fullmatch(r'[0-9a-f]{40}', branch['before'])
        assert remote.get('refs/heads/'+branch['branch']) == branch['before'], 'Branch moved: '+branch['branch']
    for sha,text in plan['blobs'].items():
        raw = text.encode('utf-8')
        assert hashlib.sha1(f'blob {len(raw)}\0'.encode()+raw).hexdigest() == sha
        assert git('hash-object', '-w', '--stdin', data=raw).decode().strip() == sha
    updates = []
    for branch in plan['branches']:
        before = branch['before']
        previous = {}
        for line in git('ls-tree', '-r', before).decode().splitlines():
            info,path = line.split('\t')
            mode,typ,sha = info.split()
            previous[path] = (mode,typ,sha)
        fd,index = tempfile.mkstemp(prefix='u5-public-text-')
        os.close(fd)
        os.unlink(index)
        env = dict(os.environ, GIT_INDEX_FILE=index)
        try:
            git('read-tree', before, env=env)
            for change in branch['changes']:
                path = change['path']
                assert path == 'AGENTS.md' or (path.startswith('docs/') and path.endswith(('.md','.json')))
                assert '..' not in path.split('/') and '\n' not in path
                assert change['mode'] == '100644'
                old = previous.get(path)
                if change['before'] is None:
                    assert old is None
                else:
                    assert old == ('100644','blob',change['before'])
                assert change['after'] in plan['blobs']
                git('update-index', '--add', '--cacheinfo', '100644', change['after'], path, env=env)
            tree = git('write-tree', env=env).decode().strip()
        finally:
            Path(index).unlink(missing_ok=True)
        actual = set(git('diff-tree', '-r', '--no-commit-id', '--name-only', before, tree).decode().splitlines())
        assert actual == {c['path'] for c in branch['changes']}
        git('diff', '--check', before, tree)
        author = dict(os.environ, GIT_AUTHOR_NAME='github-actions[bot]', GIT_AUTHOR_EMAIL='41898282+github-actions[bot]@users.noreply.github.com', GIT_COMMITTER_NAME='github-actions[bot]', GIT_COMMITTER_EMAIL='41898282+github-actions[bot]@users.noreply.github.com')
        message = 'docs: keep public documentation focused on product behaviour'
        if branch['branch'] != 'main':
            message += ' [skip ci]'
        commit = git('commit-tree', tree, '-p', before, data=(message+'\n').encode(), env=author).decode().strip()
        git('merge-base', '--is-ancestor', before, commit)
        target = 'docs/public-documentation-20261129' if branch['branch'] == 'main' else branch['branch']
        if target != branch['branch']:
            assert 'refs/heads/'+target not in remote
        updates.append({'branch':branch['branch'],'target':target,'before':before,'after':commit,'files':len(actual)})
    # Every update is a fast-forward from its exact recorded source. One moved
    # branch rejects the atomic push rather than overwriting concurrent work.
    args = ['push','--atomic','origin']
    for update in updates:
        expected = '' if update['branch'] == 'main' else update['before']
        args.append('--force-with-lease=refs/heads/'+update['target']+':'+expected)
    args.extend(u['after']+':refs/heads/'+u['target'] for u in updates)
    git(*args)
    remote = {ref:sha for sha,ref in (line.split() for line in git('ls-remote','--heads','origin').decode().splitlines())}
    assert all(remote['refs/heads/'+u['target']] == u['after'] for u in updates)
    print(json.dumps({'verified_branches':len(updates),'changed_document_entries':sum(u['files'] for u in updates),'main_candidate':next(u['after'] for u in updates if u['branch']=='main')},sort_keys=True))
    Path(os.environ['GITHUB_STEP_SUMMARY']).write_text('Updated and read back '+str(len(updates))+' documentation branch heads. Application, test and existing workflow blobs are unchanged. The main documentation candidate is on `docs/public-documentation-20261129`.\n')


if __name__ == '__main__':
    main()
