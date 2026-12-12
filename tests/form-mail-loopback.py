"""Exercise two synthetic form submissions with real CMS mail and local SMTP only."""
import email
import email.policy
import hashlib
import importlib.util
import json
import os
from pathlib import Path
import shutil
import subprocess
import tempfile

if not os.environ.get('U5CMS_TEST_PORT', '').isdigit():
    raise SystemExit('Set U5CMS_TEST_PORT for the disposable database.')

root = Path(__file__).resolve().parents[1]
spec = importlib.util.spec_from_file_location('smtp', root / 'tests/international-email-smtp.py')
smtp = importlib.util.module_from_spec(spec)
spec.loader.exec_module(smtp)

# Use connection-private tables and the bundled form handler. Rendering, login
# and site-specific ticket processing are outside this transport check.
worker = r"""<?php
if (PHP_SAPI !== 'cli') exit(2);
error_reporting(E_ERROR | E_PARSE);
ob_start();
$_SERVER['REQUEST_URI'] = '/formsave.php';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = 'site.example';
$_SERVER['PHP_AUTH_USER'] = '';
$root = getenv('U5_MAIL_SOURCE');
require $root.'/myfunctions.inc.php';
require $root.'/u5admin/u5idn.inc.php';
require $root.'/mysql.php';
require $root.'/onlymine.inc.php';
function htmlXspecialchars($s) { return htmlspecialchars($s ?? ''); }
function htmlXentities($s) { return htmlentities($s ?? ''); }
$usesmtp = 'yes';
$mysmtpoptions = new Laminas\Mail\Transport\SmtpOptions([
    'name'=>'site.example', 'host'=>'127.0.0.1', 'port'=>(int)$argv[2]
]);
mysql_connect('127.0.0.1:'.getenv('U5CMS_TEST_PORT'), getenv('U5CMS_TEST_USER') ?: 'root',
    getenv('U5CMS_TEST_PASSWORD') ?: '');
mysql_select_db(getenv('U5CMS_TEST_DB') ?: 'test');
mysql_set_charset('latin1');
function fixtureQuery($query) {
    $result = mysql_query($query);
    if ($result === false) throw new RuntimeException(mysql_error());
    return $result;
}
fixtureQuery('CREATE TEMPORARY TABLE formdata(id INT AUTO_INCREMENT PRIMARY KEY,
    formname VARCHAR(120), headcsv MEDIUMTEXT, datacsv MEDIUMTEXT, time INT, ip TEXT,
    authuser TEXT, humantime TEXT, lastmut INT, status INT DEFAULT 1, notes TEXT)');
fixtureQuery('CREATE TEMPORARY TABLE resources(name VARCHAR(120), deleted INT, content_1 TEXT)');
$form = $argv[1];
if (!in_array($form, ['support','contact'], true)) exit(3);
$_GET = ['n'=>$form, 'l'=>'en'];
$_POST = ['ouremail'=>$form.'@example.org', 'youremail_mandatory'=>'reader@example.org',
    'message_mandatory'=>'Example '.$form.' request', 'in2my'=>'off', 'em2me'=>'on',
    'em2cu'=>$form==='support' ? 'on' : 'off', 'thankssubject'=>'Receipt '.$form,
    'thankstext'=>'Example receipt', 'thanksgreetings'=>'Example Office', 'thanks'=>'received',
    'nt2cu'=>'em2me,em2cu,in2my,nt2cu,nt2me,qv2bo', 'nt2me'=>'', 'qv2bo'=>'on'];
$ob = '<form name="u5form">';
foreach (array_keys($_POST) as $field) $ob .= '<input name="'.$field.'">';
$ob .= '</form>';
fixtureQuery("INSERT INTO resources VALUES ('$form',0,'".mysql_real_escape_string($ob)."')");
$scripturi = 'https://site.example/formsave.php';
require 'formsave.php';
$rows = fixtureQuery('SELECT formname,datacsv FROM formdata');
if (mysql_num_rows($rows)!==1 || !$u5mail_sent) exit(4);
$row = mysql_fetch_assoc($rows);
if ($row['formname']!==$form || substr_count($row['datacsv'],'Example '.$form.' request')!==1) exit(5);
ob_end_clean();
echo json_encode(['form'=>$form,'rows'=>1,'recipients'=>$mailCalls]);
"""

with tempfile.TemporaryDirectory(prefix='u5-form-mail-') as temporary:
    site = Path(temporary)
    (site / 'fileversions').mkdir()
    for name in ('formsave.php', 'formdata-write-lock.inc.php', 'formdata-version.inc.php',
                 'form-field-feedback.inc.php'):
        shutil.copy(root / name, site / name)
    for name in ('config.php', 'connect.inc.php', 'ob.php', 'loginformsave.inc.php', 'render.inc.php'):
        (site / name).write_text('<?php\n')
    (site / 'zendmail.php').write_text("""<?php
$mailCalls[] = $zendto;
require getenv('U5_MAIL_SOURCE').'/zendmail.php';
if (!$u5mail_sent) exit(6);
""")
    (site / 'worker.php').write_text(worker)
    for form, expected in [('support', ['reader@example.org', 'support@example.org']),
                           ('contact', ['contact@example.org'])]:
        peer = smtp.Peer(connections=len(expected), accept_timeout=5)
        try:
            result = subprocess.run([os.environ.get('U5_TEST_PHP', 'php'), '-d', 'sendmail_path=/bin/false',
                                     'worker.php', form, str(peer.port)], cwd=site, timeout=25,
                                    env=dict(os.environ, U5_MAIL_SOURCE=str(root)), capture_output=True)
        finally:
            peer.finish()
        assert result.returncode == 0, (result.stdout[-500:], result.stderr[-500:])
        assert json.loads(result.stdout) == {'form': form, 'rows': 1, 'recipients': expected}
        assert len(peer.messages) == len(expected), form
        assert [c for c in peer.commands if c.startswith('RCPT TO:')] == [
            'RCPT TO:<' + address + '>' for address in expected], form
        for address, wire in zip(expected, peer.messages):
            message = email.message_from_bytes(wire, policy=email.policy.default)
            assert [a.addr_spec for a in message['To'].addresses] == [address]
            assert message['Subject'] == 'Receipt ' + form
            assert 'Example ' + form + ' request' in message.get_content()
            print(form, address, hashlib.sha256(wire).hexdigest())
