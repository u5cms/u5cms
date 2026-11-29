import base64
import gzip
import hashlib
import json
import os
import shutil
import subprocess
import sys
import tempfile
from pathlib import Path


def run(*args,cwd=None):
    return subprocess.check_output(list(args),cwd=cwd).decode().strip()

def remote_refs():
    return {ref:sha for sha,ref in (line.split() for line in run('git','ls-remote','--refs','https://github.com/u5cms/u5cms.git').splitlines())}

def digest(value):
    return hashlib.sha256(json.dumps(value,sort_keys=True,separators=(',',':')).encode()).hexdigest()

def main():
    source=Path(__file__).resolve().parent
    plan=json.loads(gzip.decompress(base64.b64decode((source/'history-plan.b64').read_text())))
    expected=dict(plan['original_refs'])
    worker_ref=os.environ['GITHUB_REF'];worker_sha=os.environ['GITHUB_SHA']
    assert worker_ref=='refs/heads/maintenance/history-cleanup-20261129'
    assert worker_ref not in expected
    expected[worker_ref]=worker_sha
    run('git','config','--global','credential.helper','!gh auth git-credential')
    assert remote_refs()==expected,'Remote refs changed; publication stopped before writing'
    with tempfile.TemporaryDirectory(prefix='u5-history-') as directory:
        root=Path(directory);repo=root/'repository.git';plan_path=root/'plan.json'
        plan_path.write_text(json.dumps(plan))
        run('git','clone','--mirror','--quiet','https://github.com/u5cms/u5cms.git',str(repo))
        before={ref:sha for ref,sha in (line.split() for line in run('git','for-each-ref','--format=%(refname) %(objectname)',cwd=repo).splitlines())}
        assert before==expected
        subprocess.run([sys.executable,str(source/'rewrite-history.py'),'--repository',str(repo),'--plan',str(plan_path)],check=True)
        commit_map=dict(line.split() for line in (repo/'filter-repo'/'commit-map').read_text().splitlines()[1:] if line.strip())
        changed_commits={k:v for k,v in commit_map.items() if k!=v}
        assert digest(changed_commits)==plan['expected_commit_map_hash'],'Rewritten commits differ from the independently verified result'
        refs={ref:sha for ref,sha in (line.split() for line in run('git','for-each-ref','--format=%(refname) %(objectname)',cwd=repo).splitlines())}
        assert digest({ref:refs[ref] for ref in plan['original_refs']})==plan['expected_after_refs_hash']
        subprocess.run(['git','fsck','--full','--no-dangling'],cwd=repo,check=True)
        assert remote_refs()==expected,'Remote refs changed; publication stopped before writing'
        updates=[(ref,old,refs[ref]) for ref,old in plan['original_refs'].items() if refs[ref]!=old and ref.startswith(('refs/heads/','refs/tags/'))]
        assert sum(ref.startswith('refs/tags/') for ref,_,_ in updates)==41
        args=['git','push','--atomic','--porcelain','origin']
        args.extend('--force-with-lease='+ref+':'+old for ref,old,new in updates)
        args.append('--force-with-lease='+worker_ref+':'+worker_sha)
        args.extend(new+':'+ref for ref,old,new in updates)
        args.append(':'+worker_ref)
        subprocess.run(args,cwd=repo,check=True)
        final=remote_refs()
        desired=dict(plan['original_refs'])
        desired.update({ref:new for ref,old,new in updates})
        public=lambda values:{ref:sha for ref,sha in values.items() if ref.startswith(('refs/heads/','refs/tags/'))}
        assert public(final)==public(desired),'Published refs could not be verified'
        summary={'updated_branches':sum(ref.startswith('refs/heads/') for ref,_,_ in updates),'updated_tags':sum(ref.startswith('refs/tags/') for ref,_,_ in updates),'verified_rewritten_commits':len(changed_commits),'read_back_matches':True}
        print(json.dumps(summary,sort_keys=True))
        Path(os.environ['GITHUB_STEP_SUMMARY']).write_text('Published and read back the reviewed documentation history updates. Application files retain their original blobs. Historical pull-request references require separate hosting cleanup.\n')


if __name__=='__main__':main()
