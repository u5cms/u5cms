"""Enter synthetic requests through a browser, save and confirm through loopback only."""
import re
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
if (PHP_SAPI !== 'cli-server') exit(2);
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
    'name'=>'site.example', 'host'=>'127.0.0.1', 'port'=>(int)getenv('U5_MAIL_PORT')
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
$form = getenv('U5_FORM_CASE');
if (!in_array($form, ['support','contact'], true)) exit(3);
$_GET = ['n'=>$form, 'l'=>'en'];
$fields = ['ouremail'=>$form.'@example.org', 'youremail_mandatory'=>'reader@example.org',
    'message_mandatory'=>'Example '.$form.' request', 'in2my'=>'off', 'em2me'=>'on',
    'em2cu'=>$form==='support' ? 'on' : 'off', 'thankssubject'=>'Receipt '.$form,
    'thankstext'=>'Example receipt', 'thanksgreetings'=>'Example Office', 'thanks'=>'received',
    'nt2cu'=>'em2me,em2cu,in2my,nt2cu,nt2me,qv2bo', 'nt2me'=>'', 'qv2bo'=>'on'];
if ($_SERVER['REQUEST_METHOD']==='GET') {
    echo '<iframe name="receipt"></iframe><form name="u5form" method="post" target="receipt" action="worker.php">';
    foreach ($fields as $key=>$value) {
        if ($key==='youremail_mandatory') echo '<label>Email<input type="email" name="'.$key.'" required></label>';
        elseif ($key==='message_mandatory') echo '<label>Message<textarea name="'.$key.'" required></textarea></label>';
        else echo '<input type="hidden" name="'.$key.'" value="'.htmlspecialchars($value).'">';
    }
    echo '<button>Send</button></form>';
    exit;
}
if ($_POST!=$fields || file_exists('result.json')) { http_response_code(409); exit; }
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
file_put_contents('result.json',json_encode(['form'=>$form,'rows'=>1,'recipients'=>$mailCalls]));
ob_end_flush();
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
        result = site / 'result.json'
        if result.exists():
            result.unlink()
        (site / 'index.php').write_text("""<?php
if ($_SERVER['REQUEST_METHOD']!=='POST' || $_GET['c']!=='received'
    || $_GET['l']!=='en' || $_GET['f']!==getenv('U5_FORM_CASE') || !is_file('result.json')) exit;
echo '<h1>Received '.getenv('U5_FORM_CASE').'</h1>';
""")
        peer = smtp.Peer(connections=len(expected), accept_timeout=25)
        server = subprocess.Popen([os.environ.get('U5_TEST_PHP','php'), '-d', 'sendmail_path=/bin/false',
                                   '-S','127.0.0.1:0','-t',str(site)],cwd=site,stderr=subprocess.PIPE,
            env=dict(os.environ,U5_MAIL_SOURCE=str(root),U5_FORM_CASE=form,U5_MAIL_PORT=str(peer.port)))
        try:
            port = re.search(rb"127.0.0.1:(\d+)", server.stderr.readline())[1].decode()
            subprocess.run(['node','-e',r"""
const {launchBrowser} = require('./tests/browser-runtime.cjs');
const assert = require('node:assert/strict');
(async()=>{
    const browser = await launchBrowser();
    try {
        const [port,form]=process.argv.slice(1);
        const page=await browser.newPage();
        const origin='http://127.0.0.1:'+port;
        page.setDefaultTimeout(10000);
        let submissions=0;
        await page.route('**/*', route=>{
            const req=route.request();
            if(new URL(req.url()).origin!==origin) return route.abort();
            if(req.url().endsWith('/worker.php') && req.method()==='POST') ++submissions;
            return route.continue();
        });
        await page.goto(origin+'/worker.php');
        await page.getByText('Send',{exact:true}).click();
        assert.equal(submissions,0);
        await page.getByLabel('Email').fill('reader@example.org');
        await page.getByLabel('Message').fill('Example '+form+' request');
        await page.getByText('Send',{exact:true}).click();
        await page.getByRole('heading',{name:'Received '+form}).waitFor();
        assert.equal(submissions,1);
        assert.equal(page.url(),origin+'/index.php?c=received&l=en&f='+form);
        console.log(form,'form input, mandatory field, single POST and confirmation passed');
    } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1});
""",port,form],cwd=root,check=True,timeout=35)
        finally:
            server.terminate()
            server.wait(timeout=5)
            peer.finish()
        assert json.loads(result.read_bytes()) == {'form': form, 'rows': 1, 'recipients': expected}
        assert len(peer.messages) == len(expected), form
        assert [c for c in peer.commands if c.startswith('RCPT TO:')] == [
            'RCPT TO:<' + address + '>' for address in expected], form
        for address, wire in zip(expected, peer.messages):
            message = email.message_from_bytes(wire, policy=email.policy.default)
            assert [a.addr_spec for a in message['To'].addresses] == [address]
            assert message['Subject'] == 'Receipt ' + form
            assert 'Example ' + form + ' request' in message.get_content()
            print(form, address, hashlib.sha256(wire).hexdigest())
