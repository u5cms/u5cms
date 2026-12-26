"""Exercise the real browser entry points and SP callback with synthetic data."""
from http.client import HTTPConnection
import os
from pathlib import Path
import shutil
import socket
import subprocess
from tempfile import TemporaryDirectory
import time

ROOT = Path(os.environ.get("U5CMS_SOURCE_ROOT", Path(__file__).resolve().parents[1]))
CONFIG = """<?php
$u5samlsspconfigdir = __DIR__ . '/private';
$u5samlsspauthsourcekey = 'fixture';
$u5samlmockauth = 'no';
$u5samlautointranetenrollment = isset($_GET['enrol']) ? 'yes' : 'no';
$password = $sessioncookiehashsalt = 'fixture';
$u5samllogoutresultpage = '/signed-out';
$httpsisinuse = true;
$evaluateifhttpsisinuse = 'return true;';
$samlsalt = $u5samlsalt = $u5samlnonce = 'fixture';
"""
PROVIDER = r"""<?php
namespace SimpleSAML;
require_once __DIR__ . '/../private/u5cms-error.inc.php';
class Configuration {}
class Session {
    public static function getSessionFromRequest() { return new self(); }
    public function cleanup() {}
}
namespace SimpleSAML\Auth;
class Simple {
    public function requireAuth() {
        if (isset($_GET['throw'])) {
            echo 'private diagnostic';
            throw new \RuntimeException('synthetic failure');
        }
    }
    public function getAttributes() {
        if (isset($_GET['empty'])) return [];
        if (isset($_GET['bad'])) return ['urn/invalid;name'=>['value'], 'urn/emailaddress'=>['reader@example.org']];
        $attrs = ['urn/emailaddress'=>['reader@example.org']];
        if (isset($_GET['optional'])) {
            $attrs['urn/optional'] = $_GET['optional'] === 'empty' ? [] : ['first','second'];
        }
        return $attrs;
    }
    public function isAuthenticated() { throw new \RuntimeException('status'); }
    public function logout($params) {
        if (!isset($_GET['ok'])) throw new \Error('logout');
        header('Location: ' . $params, true, 302);
        exit;
    }
}
class State {
    public static function loadState($id, $stage) {
        if ($id === 'expired') throw new \RuntimeException('expired');
        $success = 'urn:oasis:names:tc:SAML:2.0:status:Success';
        return ['saml:sp:LogoutStatus'=>['Code'=>$id === 'ok' ? $success : 'failed']];
    }
}
"""
CALLBACK = r"""<?php
require __DIR__ . '/_include.php';
$config = ['errors.show_function'=>['U5SamlFailure', 'show']];
http_response_code(500);
ob_start();
echo 'private diagnostic';
header('Refresh: 1; url=/retry');
call_user_func($config['errors.show_function'], new \SimpleSAML\Configuration(),
    ['errorCode'=>$_POST['case'], 'error'=>['exceptionTrace'=>'private diagnostic']]);
echo 'unreachable';
"""
FAILURES = [
    ('saml/login.php?throw=1&u5debug=1', None),
    ('saml/login.php?empty=1', None),
    ('saml/login.php?bad=1', None),
    ('saml/login.php?u=https://other.example/', None),
    ('saml/logout.php', None),
    ('saml/logout_debug.php', None),
    ('saml/status.php', None),
    ('saml/logged_out.php', None),
    ('saml/logged_out.php?LogoutState=expired', None),
    ('saml/logged_out.php?LogoutState=failed', None),
] + [('simplesaml/module.php?u=/private', 'case=' + case + '&RelayState=/private')
     for case in ('NoAuthnContext', 'InResponseTo', 'UnknownError')]


def prepare(site):
    for folder in ('saml', 'simplesaml', 'private'):
        (site / folder).mkdir(parents=True)
    for script in ('error.inc', 'login', 'logout', 'logout_debug', 'status', 'logged_out'):
        filename = script + '.php'
        shutil.copyfile(ROOT / 'saml' / filename, site / 'saml' / filename)
    if (ROOT / 'request.inc.php').is_file():
        shutil.copyfile(ROOT / 'request.inc.php', site / 'request.inc.php')
    shutil.copyfile(site / 'saml/error.inc.php', site / 'private/u5cms-error.inc.php')
    (site / 'config.php').write_text(CONFIG)
    (site / 'simplesaml/_include.php').write_text(PROVIDER)
    (site / 'simplesaml/module.php').write_text(CALLBACK)
    (site / 'index.php').write_text('Public home')


def exercise(port, prefix):
    def request(path, data=None):
        conn = HTTPConnection('127.0.0.1', port, timeout=4)
        try:
            conn.request('GET' if data is None else 'POST', prefix + path, data,
                         {'Content-Type': 'application/x-www-form-urlencoded'})
            response = conn.getresponse()
            return response.status, response.headers, response.read()
        finally:
            conn.close()

    for url, data in FAILURES:
        status, headers, body = request(url, data)
        assert (status, headers.get_all('Location'), body) == (303, [prefix], b''), url
        assert headers['Cache-Control'] == 'no-store' and headers['Referrer-Policy'] == 'no-referrer', url
        assert 'Refresh' not in headers and 'Set-Cookie' not in headers, url
        assert request('')[2] == b'Public home'
    status, headers, body = request('saml/login.php?u=article')
    assert status == 200 and b'../loginsave.php?u=article' in body and 'Set-Cookie' in headers
    assert not any(c.startswith('u5samloptional=') for c in headers.get_all('Set-Cookie'))
    for variant in ('empty', 'multi'):
        status, headers, body = request('saml/login.php?optional=' + variant + '&u=article')
        assert status == 200 and b'../loginsave.php?u=article' in body
        cookies = [c for c in headers.get_all('Set-Cookie') if c.startswith('u5samloptional=')]
        assert len(cookies) == 1
        if variant == 'empty':
            assert 'Max-Age=0' in cookies[0]
        else:
            assert cookies[0].startswith('u5samloptional=first;')
    status, headers, body = request('saml/login.php?enrol=1&u=article%3Fl%3Dfr')
    assert status == 200 and b'autointranetenroll.php?k=' in body and 'Set-Cookie' in headers
    assert b'../loginsave.php?u=article%3Fl%3Dfr' in body
    status, headers, _ = request('saml/logout.php?ok=1')
    assert status == 302 and headers['Location'] == '/signed-out'
    assert request('saml/logged_out.php?LogoutState=ok')[2] == b'You have been logged out.'


def main():
    with TemporaryDirectory() as tmp:
        root = Path(tmp)
        prepare(root)
        prepare(root / 'news')
        with socket.socket() as sock:
            sock.bind(('127.0.0.1', 0))
            port = sock.getsockname()[1]
        with (root / 'run.log').open('wb') as log:
            server = subprocess.Popen([os.environ.get('U5_TEST_PHP', 'php'), '-S',
                                       '127.0.0.1:' + str(port), '-t', tmp],
                                      stdout=log, stderr=log)
            try:
                for _ in range(100):
                    if server.poll() is not None:
                        raise RuntimeError('PHP exited before the test')
                    try:
                        with socket.create_connection(('127.0.0.1', port), timeout=1):
                            break
                    except OSError:
                        time.sleep(.03)
                exercise(port, '/')
                exercise(port, '/news/')
            finally:
                server.terminate()
                server.wait(timeout=5)
    print('Silent SAML return and normal login/logout passed at both mounts.')


if __name__ == '__main__':
    main()
