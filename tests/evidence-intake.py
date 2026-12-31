"""R11. Follow two synthetic submissions from a real upload to a recovered archive.

The SAML session and delivery endpoints are test doubles. The upload endpoints,
form handler, field validation, sender verification and archive worker are shipped
code. Each profile gets a new loopback service, database and private directory.
"""
import base64
import hashlib
import http.client
import json
import os
from pathlib import Path
import re
import secrets
import subprocess
import tempfile
from urllib.parse import urlencode, urlsplit

ROOT = Path(__file__).resolve().parents[1]
BASE = '73f753c0b366aa305eca7a1375100cc5fb8a5ab1'
PHP = [os.environ.get('U5_TEST_PHP', 'php'), '-d', 'sendmail_path=/bin/false',
       '-d', 'display_errors=0', '-d', 'allow_url_fopen=0']
if not os.environ.get('U5CMS_TEST_PORT', '').isdigit():
    raise SystemExit('Set U5CMS_TEST_PORT for the disposable database')
if not __debug__:
    raise SystemExit('Python assertions are required')

CONFIG = r"""<?php
$profile = getenv('U5_INTAKE_PROFILE');
$db = getenv('U5_INTAKE_DB');
$host = '127.0.0.1';
$username = 'fixture';
$password = getenv('U5_INTAKE_UPLOAD');
$sessioncookiehashsalt = getenv('U5_INTAKE_SALT');
$allowuseruploads = 'yes';
$usesessioninsteadofbasicauth = 'no';
$sticksessiontoip = $showemailinuploadfilenames = 'no';
$origin = $profile.'.example.org';
$scripturi = 'https://'.$origin.($_SERVER['SCRIPT_NAME'] ?? '');
$mymail = 'desk@example.org';
$sender = $profile.'@example.org';
$issuer = 'issuer.'.$origin;
$responseId = 'response-'.$profile;
$xml = '<p:Response xmlns:p="urn:oasis:names:tc:SAML:2.0:protocol" '
     . 'xmlns:s="urn:oasis:names:tc:SAML:2.0:assertion" ID="'.$responseId.'">'
     . '<s:Assertion><s:AttributeStatement><s:Attribute Name="mail"><s:AttributeValue>'
     . $sender.'</s:AttributeValue></s:Attribute></s:AttributeStatement></s:Assertion></p:Response>';
$u5samlsspconfigdir = __DIR__;
$u5samlsspauthsourcekey = 'sp-'.$profile;
$u5samlmockauth = 'no';
$formSenderEvidenceRequired = 'saml-archive-v1';
$formSenderEvidenceSigningKey = getenv('U5_INTAKE_SIGNING');
$_SERVER['PHP_AUTH_USER'] = $sender;
"""

SESSION = r"""<?php
namespace SimpleSAML;
class Session {
    public static function getSessionFromRequest() { return new self(); }
    public function cleanup() {}
}
namespace SimpleSAML\Auth;
class Simple {
    public function __construct($source) {}
    public function isAuthenticated() { return !isset($_SERVER['HTTP_X_FIXTURE_EXPIRED']); }
    public function getAuthData($key) { return ['id'=>$GLOBALS['responseId'], 'issuer'=>$GLOBALS['issuer']]; }
    public function getAttributes() { return ['mail'=>[$GLOBALS['sender']]]; }
}
"""

CONNECT = r"""<?php
require __DIR__.'/config.php';
require __DIR__.'/mysql.php';
require __DIR__.'/onlymine.inc.php';
require __DIR__.'/u5admin/u5idn.inc.php';
require __DIR__.'/myfunctions.inc.php';
mysql_connect('127.0.0.1:'.getenv('U5CMS_TEST_PORT'), getenv('U5CMS_TEST_USER') ?: 'root',
    getenv('U5CMS_TEST_PASSWORD') ?: '');
mysql_select_db($db);
mysql_set_charset('latin1');
"""

FILES = (
    'formsave.php formdata-version.inc.php form-field-feedback.inc.php form-evidence.inc.php '
    'getauthuser.inc.php configallowedfileextensions.php mysql.php onlymine.inc.php u5admin/u5idn.inc.php '
    'mail/addresses.php evidence/archive-worker.php evidence/archive-helper.php evidence/archive-link.php '
    'evidence/mail-text.php evidence/migrate.php evidence/mail-schema.sql evidence/saml-schema.sql '
    'evidence/README-archive.txt evidence/crypto.php evidence/crypto.mjs evidence/runtime.php evidence/archive-viewer.js'
).split()


def prepare_site(site, revision, upload):
    for path in FILES + [upload + '/upload.php', upload + '/uploaddone.php']:
        destination = site / path
        destination.parent.mkdir(parents=True, exist_ok=True)
        content = ((ROOT / path).read_bytes() if revision is None else
                   subprocess.check_output(['git', 'show', revision + ':' + path], cwd=ROOT))
        destination.write_bytes(content)
    for folder in ('simplesaml', 'fileversions/box-archives', 'fileversions/useruploads'):
        (site / folder).mkdir(parents=True)
    (site.parent / 'state').mkdir()
    (site / 'config.php').write_text(CONFIG)
    (site / 'connect.inc.php').write_text(CONNECT)
    (site / 'simplesaml/_include.php').write_text(SESSION)
    (site / 'myfunctions.inc.php').write_text('<?php function tnuoc($v) { return is_countable($v) ? count($v) : 0; }')
    (site / 'ob.php').write_text("<?php $ob=$row_a['content_1'];")
    for name in ('loginformsave.inc.php', 'render.inc.php'):
        (site / name).write_text('<?php')
    (site / 'mail/delivery.php').write_text(r"""<?php
function u5mail_send($message) {
    return file_put_contents(dirname(__DIR__, 2).'/capture', $message['to'][0]."\n", FILE_APPEND) !== false;
}
""")


def exercise(profile, revision, site):
    direct = profile == 'direct'
    upload = 'upload' if direct else 'upload_mandatory'
    field = 'userupload1' if direct else 'userupload1_mandatory'
    question, challenge, answer = ('100 minus 1', 'cliving_mandatory', '99') if direct else (
        '50 plus 50', 'dliving_mandatory', '100')
    prepare_site(site, revision, upload)
    env = dict(os.environ, U5_INTAKE_PROFILE=profile, U5_INTAKE_DB='u5_intake_' + secrets.token_hex(12),
               U5_INTAKE_SIGNING=secrets.token_hex(32), U5_INTAKE_UPLOAD=secrets.token_hex(32),
               U5_INTAKE_SALT=secrets.token_hex(32))

    def helper(action, data=b''):
        return subprocess.check_output(PHP + [str(ROOT / 'tests/evidence-intake.php'), action],
                                       env=env, cwd=site, input=data, timeout=30)

    form = (f'<form name="u5form"><input name="youremail"><textarea name="message_mandatory"></textarea>'
            f'<label>{question}<input name="{challenge}"></label><input name="{field}">'
            '<select name="consent_mandatory"><option value="">Choose</option>'
            '<option value="confirmed">I confirm</option></select>'
            '<input type="hidden" name="thanks" value="received">'
            '<input type="hidden" name="in2my" value="off">'
            '<input type="hidden" name="em2me" value="on">'
            '<input type="hidden" name="em2cu" value="on"></form>')
    helper('create')
    try:
        token = helper('prepare', form.encode()).decode()
        assert re.fullmatch('[0-9a-f]{40}', token)
        server = subprocess.Popen(PHP + ['-S', '127.0.0.1:0', '-t', str(site)],
                                  env=env, cwd=site, stderr=subprocess.PIPE)
        try:
            port = int(re.search(rb'127[.]0[.]0[.]1:(\d+)', server.stderr.readline())[1])

            def request(path, body=None, headers=None, expected=200):
                conn = http.client.HTTPConnection('127.0.0.1', port, timeout=10)
                try:
                    conn.request('GET' if body is None else 'POST', path, body, headers or {})
                    response = conn.getresponse()
                    content = response.read()
                    assert response.status == expected, (profile, response.status, expected)
                    return content
                finally:
                    conn.close()

            # Submit through the regular multipart endpoint using the action it generated.
            page = request(f'/{upload}/upload.php?i=1&k={token}')
            action = re.search(rb'action="(uploaddone[.]php[?][^"]+)"', page)[1].decode()
            original = b'%PDF-1.4\n% synthetic ' + profile.encode() + b'\x00\xff\n%%EOF\n'
            multipart = (b'--example\r\nContent-Disposition: form-data; name="userfile"; filename="example.pdf"\r\n'
                         b'Content-Type: application/pdf\r\n\r\n' + original + b'\r\n--example--\r\n')
            response = request(f'/{upload}/{action}', multipart, {'Content-Type': 'multipart/form-data; boundary=example'})
            assert b'OK:' in response
            url = re.search(rb'getElementById\("userupload1"\)[.]value="([^"]+)"', response)[1].decode()
            assert url.startswith('https://' + profile + '.example.org/fileversions/useruploads/')
            assert (site / urlsplit(url).path.lstrip('/')).read_bytes() == original
            contact = profile + '@example.org' if direct else 'reply@example.org'
            fields = {'youremail': contact, 'message_mandatory': 'Example ' + profile + ' request',
                      challenge: answer, field: url, 'consent_mandatory': 'confirmed'}

            def submit(values, expired=False):
                headers = {'Content-Type': 'application/x-www-form-urlencoded'}
                if expired:
                    headers['X-Fixture-Expired'] = '1'
                return request('/formsave.php?n=' + profile + '&l=en', urlencode(values), headers,
                               403 if expired else 200)

            assert b'Please sign in again' in submit(fields, expired=True)
            invalid = [(challenge, None), (challenge, ''), (challenge, '0'),
                       ('message_mandatory', ' '), ('consent_mandatory', 'other')]
            if not direct:
                invalid.append((field, None))
            for name, value in invalid:
                retry = fields.copy()
                if value is None:
                    del retry[name]
                else:
                    retry[name] = value
                feedback = re.search(rb'\}\)\((\{.*?\})\);', submit(retry))
                assert feedback and {k for k, v in json.loads(feedback[1]).items() if v} == {name}, (profile, name)
            helper('empty')
            assert ('index.php?c=received&l=en&f=' + profile).encode() in submit(fields)
        finally:
            server.terminate()
            server.wait(timeout=5)
        expected = {'message': fields['message_mandatory'], 'url': url, 'bytes': base64.b64encode(original).decode(),
                    'comparison': 'match' if direct else 'changed',
                    'destinations': {'owner': 'desk@example.org', 'receipt': contact}}
        digest = helper('recover', json.dumps(expected).encode()).decode()
        assert digest == hashlib.sha256(original).hexdigest()
        print('PASS R11', 'previous' if revision else 'current', profile,
              'arithmetic, required fields, authenticated sender, upload and archive recovery', digest, flush=True)
    finally:
        helper('drop')


if __name__ == '__main__':
    versions = [None]
    if (ROOT / '.git').exists():
        tag = subprocess.run(['git', 'rev-parse', '--verify', '--quiet', 'v12.10.54^{commit}'],
                             cwd=ROOT, capture_output=True, text=True)
        if tag.returncode == 0:
            assert tag.stdout.strip() == BASE
            versions.insert(0, BASE)
        elif os.environ.get('GITHUB_ACTIONS') == 'true':
            raise RuntimeError('The previous release tag is required for the intake comparison')
    for version in versions:
        for name in ('direct', 'federated'):
            with tempfile.TemporaryDirectory(prefix='u5-intake-') as tmp:
                exercise(name, version, Path(tmp) / 'site')
