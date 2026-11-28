"""One-use publication of the explicitly approved, accepted maintenance tree."""
import json
import os
import urllib.error
import urllib.request

REPOSITORY = 'u5cms/u5cms'
TARGET = '27d6f6ec02f2921a3a187de6c69cea8c874dcb06'
TREE = '0ff835eb02c270dd18335ae51fa4a94ec2e1f2f1'
TAG = 'v12.10.17'
ACCEPTANCE = 46178823731
ACCEPTED_HEAD = '0cae88d050da2b9188baa58272dcfaf073f651dd'
NOTES = '''When `formdataRqHIADRI` requires a higher administrator, individual status changes, reviewer notes or assignments, and bulk status changes now apply the existing permission check before writing. Ordinary backend accounts could previously call these three handlers directly despite the configured restriction. Their source was unchanged from v12.9.5 through v12.10.16.

Higher administrators retain these operations. Installations explicitly setting `formdataRqHIADRI='no'` retain ordinary-editor access. Backend authentication, bulk CSRF and existing record formats use their established paths. The corresponding checks already exist in V13–V17, where the same new HTTP test passes all 62 cases per line.

The disposable HTTP test reproduces the forbidden write on unchanged .16 and passes 62 cases with the correction: Basic and session login; administrator, ordinary and anonymous identities; yes/no/unset policy; all three handlers; invalid bulk CSRF; and preservation of unrelated fields. Form evolution and SAML checks passed under PHP 8.3 and 8.4. [Complete release acceptance](https://github.com/u5cms/u5cms/actions/runs/46178823731) passed under both versions. Its first PHP 8.3 attempt timed out opening the job-information link after paced serial mail in the Firefox documentation walkthrough; an unchanged-source repeat passed. That intermittent cause is not claimed fixed.

Deploy the complete runtime update, retaining `formdata-prefill.inc.php` and `r/runonce.php`. No schema or new configuration setting is introduced. Site-specific Dossier acceptance remains separate; this release does not add its optional mobile script or rewrite custom database components.'''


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
accepted = api('actions/runs/' + str(ACCEPTANCE))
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
                              'name': 'u5CMS 12.10.17', 'body': NOTES,
                              'draft': False, 'prerelease': False, 'make_latest': 'true'})
assert release['tag_name'] == TAG and not release['draft'] and not release['prerelease']
assert check_tag()
assert api('releases/latest')['id'] == release['id']
print(json.dumps({'status': 'PUBLISHED', 'release_id': release['id'], 'tag': TAG,
                  'commit': TARGET, 'tree': TREE, 'url': release['html_url']}))
