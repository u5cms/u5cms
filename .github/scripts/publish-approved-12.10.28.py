"""One-use publication of the explicitly approved, accepted maintenance tree."""
import json
import os
import urllib.error
import urllib.request

REPOSITORY = 'u5cms/u5cms'
TARGET = '99e0c313c0c57f9daa51acc14d213fd86f37c8e8'
TREE = '28b70ec4ecbeefd059dfabda7dfb49a53a4659a1'
TAG = 'v12.10.28'
ACCEPTED_HEAD = '64c4fed84a0494adca2e0d0f1ef94df855515c89'
ACCEPTANCE_RUNS = [46840036492,46840036560,46840036397,46840036412]
NOTES = "Rename now works with existing read-only mutex files on filesystems that support exclusive locking on read-only descriptors. The result window reports whether a recovery checkpoint exists. A damaged checkpoint has its own diagnostic and other saved renames remain available. Named and full indexing and media-access provisioning share the correction.\n\nRegression coverage includes genuine contention, process death, retry, inode and permission preservation, and historical counterexamples on v12.10.27. The stable acceptance, cumulative form evolution, existing lock file access and SAML return suites passed in GitHub Actions.\n\n[Release notes](https://github.com/u5cms/u5cms/blob/99e0c313c0c57f9daa51acc14d213fd86f37c8e8/docs/release-12.10.28.md) · [Stable acceptance](https://github.com/u5cms/u5cms/actions/runs/46840036492)"


def api(path, payload=None, allow_missing=False):
    request = urllib.request.Request(
        'https://api.github.com/repos/' + REPOSITORY + '/' + path,
        data=None if payload is None else json.dumps(payload).encode(),
        headers={'Authorization': 'Bearer ' + os.environ['GH_TOKEN'],
                 'Accept': 'application/vnd.github+json',
                 'X-GitHub-Api-Version': '2022-11-28',
                 'Content-Type': 'application/json'},
        method='GET' if payload is None else 'POST')
    try:
        with urllib.request.urlopen(request, timeout=30) as response:
            return json.load(response)
    except urllib.error.HTTPError as error:
        if allow_missing and error.code == 404:
            return None
        raise


assert '__' not in TARGET and '__' not in TREE
assert api('git/commits/' + TARGET)['tree']['sha'] == TREE
assert api('git/commits/' + ACCEPTED_HEAD)['tree']['sha'] == TREE
merged = api('pulls/448')
assert merged['merged'] and merged['merge_commit_sha'] == TARGET and merged['head']['sha'] == ACCEPTED_HEAD
assert api('releases/latest')['tag_name'] in ('v12.10.27', TAG)
for run_id in ACCEPTANCE_RUNS:
    accepted = api('actions/runs/' + str(run_id))
    assert accepted['head_sha'] == ACCEPTED_HEAD
    assert accepted['status'] == 'completed' and accepted['conclusion'] == 'success'


def check_tag():
    ref = api('git/ref/tags/' + TAG, allow_missing=True)
    if ref is None:
        return False
    assert ref['object']['type'] == 'commit' and ref['object']['sha'] == TARGET
    return True


check_tag()
release = api('releases/tags/' + TAG, allow_missing=True)
if release is None:
    release = api('releases', {'tag_name': TAG, 'target_commitish': TARGET,
                              'name': 'u5CMS 12.10.28', 'body': NOTES,
                              'draft': False, 'prerelease': False, 'make_latest': 'true'})
assert release['tag_name'] == TAG and not release['draft'] and not release['prerelease']
assert check_tag()
assert api('releases/latest')['id'] == release['id']
print(json.dumps({'status': 'PUBLISHED', 'release_id': release['id'], 'tag': TAG,
                  'commit': TARGET, 'tree': TREE, 'url': release['html_url']}))
