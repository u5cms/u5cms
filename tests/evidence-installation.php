<?php
// Exercise the bundled filter after the SP's authentication boundary, the
// normal CMS configuration, the actual archive mailer and the cron entry.
namespace SimpleSAML\Auth {
    class ProcessingFilter { public function __construct(array &$config, $reserved) {} }
}
namespace SimpleSAML {
    class Logger { public static function error($text) { error_log($text); } }
}
namespace SimpleSAML\Error { class Exception extends \Exception {} }
namespace {
    if (PHP_SAPI !== 'cli' || !getenv('U5CMS_TEST_PORT')) exit(2);
    require_once dirname(__DIR__).'/evidence/samlarchive/src/Auth/Process/ArchiveResponse.php';
    require_once dirname(__DIR__).'/mysql.php';
    require_once dirname(__DIR__).'/evidence/migrate.php';
    require_once dirname(__DIR__).'/form-evidence.inc.php';
    function check($condition, string $message): void {
        if (!$condition) throw new \RuntimeException($message);
    }
    $port = (int)getenv('U5CMS_TEST_PORT');
    ini_set('mysqli.default_port', (string)$port);
    $host = '127.0.0.1';
    $username = getenv('U5CMS_TEST_USER') ?: 'root';
    $password = getenv('U5CMS_TEST_PASSWORD') ?: '';
    $db = 'u5_evidence_test_'.bin2hex(random_bytes(6));
    $admin = new \mysqli($host, $username, $password, '', $port);
    $admin->query("CREATE DATABASE `$db`");
    register_shutdown_function(static function () use ($admin, $db) { $admin->query("DROP DATABASE `$db`"); });
    mysql_connect($host.':'.$port, $username, $password);
    mysql_select_db($db);
    mysql_query("CREATE TABLE formdata(id INT PRIMARY KEY, formname VARCHAR(100), headcsv TEXT, datacsv TEXT, status INT, humantime VARCHAR(50), time INT DEFAULT 1, ip VARCHAR(255), authuser VARCHAR(255), notes TEXT)");
    mysql_query("CREATE TABLE resources(name VARCHAR(100),content_1 TEXT)");
    mysql_query("CREATE TABLE resources_log(name VARCHAR(100),content_1 TEXT)");
    u5EvidenceMigrateSchema();
    u5EvidenceMigrateSchema();

    $dir = getenv('U5_EVIDENCE_FIXTURE_DIR');
    $settings = ['cmsConfigFile' => $dir.'/site/config.php'];
    $filter = new \SimpleSAML\Module\samlarchive\Auth\Process\ArchiveResponse($settings, null);
    putenv('U5_BOX_FIXTURE_DB='.$db);
    $state = ['saml:sp:State'=>['\SimpleSAML\Auth\Source.id'=>'fixture-sp',
        'saml:sp:prevAuth'=>['id'=>'sample-response','issuer'=>'sample-issuer']],
        'saml:sp:IdP'=>'sample-issuer','Attributes'=>['mail'=>['sender@example.org']]];
    $filter->process($state);
    check((int)mysql_fetch_row(mysql_query('SELECT COUNT(*) FROM saml_response_archive'))[0] === 0, 'Disabled filter retained an identity response');
    touch($dir.'/enabled');
    $xml = '<p:Response xmlns:p="urn:oasis:names:tc:SAML:2.0:protocol" xmlns:s="urn:oasis:names:tc:SAML:2.0:assertion" ID="sample-response"><s:Assertion><s:AttributeStatement><s:Attribute Name="mail"><s:AttributeValue>sender@example.org</s:AttributeValue></s:Attribute></s:AttributeStatement></s:Assertion></p:Response>';
    $_POST['SAMLResponse'] = base64_encode($xml);
    $filter->process($state);
    $archived = mysql_fetch_assoc(mysql_query('SELECT * FROM saml_response_archive'));
    $source = u5EvidenceValidateArchive($archived, $state['saml:sp:State']['saml:sp:prevAuth'], 'fixture-sp', $state['Attributes']);
    check($source['xml_sha256'] === hash('sha256', $xml), 'Stored XML differs from the authenticated original');
    $message = 'Original test message';
    $record = ['id'=>str_repeat('1',32),'identity'=>['archive_id'=>$archived['id'],'xml_sha256'=>$source['xml_sha256']],
        'form'=>'message','head_b64'=>base64_encode('message;'),'data_b64'=>base64_encode($message)];
    $envelope = u5EvidenceEnvelope($record, str_repeat('x',64));
    mysql_query("INSERT INTO formdata (id,formname,headcsv,datacsv,status,humantime,sender_evidence_json) VALUES (1,'message','message;','Original test message',1,'test',".u5EvidenceQuote($envelope).")");

    // The parent test provides a local sendmail capture executable. No external address is contacted.
    $command = [PHP_BINARY, '-d', 'mysqli.default_port='.$port, '-d', 'sendmail_path='.$dir.'/capture',
        $dir.'/site/evidence/cron.php', 'archive'];
    $invoke = static function (string $mode = 'archive') use ($command): array {
        $command[count($command)-1] = $mode;
        $process = proc_open($command, [1=>['pipe','w'],2=>['pipe','w']], $pipes);
        $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        return [proc_close($process),$out,$err];
    };
    [$exit, , $err] = $invoke();
    check($exit !== 0 && str_contains($err, 'password file'), 'Missing ZIP password was not reported');
    file_put_contents($dir.'/password', bin2hex(random_bytes(32))."\n");
    [$exit, $out, $err] = $invoke();
    check($exit === 0 && json_decode($out,true)['new_archives'] === 1, 'First archive failed: '.$err);
    [$exit, $out, $err] = $invoke();
    check($exit === 0 && json_decode($out,true)['new_archives'] === 0, 'Duplicate cron collection: '.$err);
    $file = glob($dir.'/site/fileversions/box-archives/*.zip')[0];
    $zip = new \ZipArchive();
    check($zip->open($file) === true, 'Cannot reopen retained archive');
    $zip->setPassword(trim(file_get_contents($dir.'/password')));
    check($zip->getFromName('saml/'.$archived['id'].'.response.xml') === $xml, 'Wrong archived SAML response');
    check($zip->getFromName('messages/1/data.original.bin') === $message, 'Wrong archived form contents');
    $zip->close();

    // A healthy cron owns the next delivery. Once its heartbeat expires, the
    // first ordinary PHP request must collect the new message without cron.
    $row = $record;
    $row['id'] = str_repeat('2',32);
    $row['data_b64'] = base64_encode('Second example');
    $envelope = u5EvidenceEnvelope($row, str_repeat('x',64));
    mysql_query("INSERT INTO formdata (id,formname,headcsv,datacsv,status,humantime,sender_evidence_json) VALUES (2,'message','message;','Second example',1,'test',".u5EvidenceQuote($envelope).")");
    file_put_contents($dir.'/expected-envelope', $envelope);
    [$exit, , $err] = $invoke('encrypt');
    check($exit === 0, 'Field encryption failed: '.$err);
    check(str_starts_with(mysql_fetch_row(mysql_query('SELECT datacsv FROM formdata WHERE id=2'))[0], 'AGOVENC:v1:'), 'Second row was not encrypted');
    $http = proc_open([PHP_BINARY, '-d', 'mysqli.default_port='.$port, '-d', 'sendmail_path='.$dir.'/capture',
        '-S', '127.0.0.1:0', '-t', $dir.'/site'], [2=>['pipe','w']], $pipes);
    try {
        $line = fgets($pipes[2]);
        check(preg_match('~(http://127[.]0[.]0[.]1:[0-9]+)~', $line, $url) === 1, 'Test HTTP server unavailable');
        $visit = static function () use ($url) {
            check(file_get_contents($url[1].'/index.php') === 'fixture', 'Page request failed');
        };
        $visit();
        check(count(glob($dir.'/received.*')) === 1, 'Request took over from active cron');
        touch($dir.'/state/archive-cron.ok', time() - 301);
        $visit();
        check(count(glob($dir.'/received.*')) === 2, 'Overdue archive was not sent by a page request');
        $visit();
        check(count(glob($dir.'/received.*')) === 2, 'Repeat page request sent a duplicate');
        $stateFile = json_decode(file_get_contents($dir.'/state/state.json'), true, flags: JSON_THROW_ON_ERROR);
        $last = end($stateFile['jobs']);
        check($zip->open($dir.'/site/fileversions/box-archives/'.$last['file']) === true, 'Cannot open the fallback archive');
        $zip->setPassword(trim(file_get_contents($dir.'/password')));
        $encrypted = $zip->getFromName('messages/2/encrypted-record.json');
        check($encrypted !== false && $zip->getFromName('saml/'.$archived['id'].'.response.xml') === $xml, 'Missing encrypted record or original login');
        file_put_contents($dir.'/offline-record.json', $encrypted);
        file_put_contents($dir.'/offline-keys.json', $zip->getFromName('verification/encryption/wrapped-keys.json'));
        $zip->close();
    } finally {
        proc_terminate($http);
        fclose($pipes[2]);
        proc_close($http);
    }
}
