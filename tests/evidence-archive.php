<?php
declare(strict_types=1);
require dirname(__DIR__).'/evidence/archive-worker.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$port = (int)getenv('U5CMS_TEST_PORT');
if (PHP_SAPI !== 'cli' || !$port) exit(2);
$db = new mysqli('127.0.0.1', getenv('U5CMS_TEST_USER') ?: 'root', getenv('U5CMS_TEST_PASSWORD') ?: '', '', $port);
$schema = 'u5box_test_'.bin2hex(random_bytes(8));
$db->query("CREATE DATABASE `$schema`");
$db->select_db($schema);
register_shutdown_function(static function () use ($db, $schema) { $db->query("DROP DATABASE `$schema`"); });
function must(bool $ok, string $why): void { if (!$ok) throw new RuntimeException($why); }
$dir = sys_get_temp_dir().'/box-archive-test-'.bin2hex(random_bytes(6));
mkdir($dir,0700); mkdir($dir.'/private',0700); mkdir($dir.'/fileversions',0700); mkdir($dir.'/fileversions/box-archives',0700); mkdir($dir.'/fileversions/useruploads',0700);
$cfg = ['origin'=>'box.example.org','root'=>$dir,'private'=>$dir.'/private','out'=>$dir.'/fileversions/box-archives','recipients'=>['one@example.org','two@example.org','three@example.org','four@example.org'],'password'=>'Synthetic-Archive-Password-Only','evidence_key'=>str_repeat('synthetic-',8),'max_mail_bytes'=>1];
$db->query('CREATE TABLE formdata (id INT AUTO_INCREMENT PRIMARY KEY, formname VARCHAR(200), headcsv MEDIUMBLOB,datacsv MEDIUMBLOB,status INT DEFAULT 1,humantime VARCHAR(50),sender_evidence_json MEDIUMBLOB) ENGINE=MyISAM');
$db->query('CREATE TABLE form_evidence_mail (evidence_id CHAR(32), attempt_id CHAR(32), event_state VARCHAR(40), created_utc DATETIME, mac CHAR(64))');
$db->query('CREATE TABLE saml_response_archive (id INT PRIMARY KEY,saml_response_b64 MEDIUMBLOB,saml_response_sha256 CHAR(64))');
$db->query('CREATE TABLE resources (name VARCHAR(200),content_1 MEDIUMBLOB)');
$db->query('CREATE TABLE resources_log (name VARCHAR(200),content_1 MEDIUMBLOB)');
$xml='<Response ID="synthetic-only"><Assertion>synthetic identity</Assertion></Response>';
$b64=base64_encode($xml);
$db->query("INSERT INTO saml_response_archive VALUES (1,'".$b64."','".hash('sha256',$b64)."')");
$db->query("INSERT INTO resources VALUES ('!messageform','form context [\$\$\$:helper]'),('helper','linked context')");
$db->query("INSERT INTO resources_log VALUES ('!messageform','historical form context')");
$attachment="PDF original\0\xff\n";
file_put_contents($dir.'/fileversions/useruploads/original.pdf',$attachment);
function putMessage(mysqli $db, array $cfg, string $id, string $value, bool $recorded=true): void {
    $head="message;userupload1";
    $record=['id'=>$id,'utc'=>'2026-11-29T10:00:00Z','form'=>'!messageform','identity'=>['archive_id'=>'1'],'head_b64'=>base64_encode($head),'data_b64'=>base64_encode($value)];
    $env=$recorded ? json_encode(['format'=>'u5-form-1','record'=>$record,'mac'=>hash_hmac('sha256',"u5-form-1\0".json_encode($record),$cfg['evidence_key'])]) : null;
    $stmt=$db->prepare('INSERT INTO formdata(formname,headcsv,datacsv,humantime,sender_evidence_json) VALUES (?,?,?,?,?)');
    $name='!messageform';$time='2026.11.29 11:00:00';$stmt->bind_param('sssss',$name,$head,$value,$time,$env);$stmt->execute();
}
$value="O'Connor & Z\xfcrich;https://example.org/fileversions/useruploads/original.pdf";
putMessage($db,$cfg,str_repeat('1',32),$value);
putMessage($db,$cfg,str_repeat('2',32),'historical;no-upload',false);
$db->query("INSERT INTO form_evidence_mail VALUES ('".str_repeat('1',32)."','".str_repeat('a',32)."','accepted','2026-11-29 10:00:00','".str_repeat('b',64)."')");
$calls=[];$fail=false;
$deliver=function($to,$job,$mail,$path) use (&$calls,&$fail,$cfg):bool {
    must(!str_contains($mail,$cfg['password'])&&!str_contains($mail,$cfg['evidence_key']),'Secret disclosed in email');
    must(str_contains($mail, $job['sha256']) && hash_file('sha256', $path) === $job['sha256'], 'Link mail digest differs from the retained archive');
    must(is_file($path),'ZIP absent at transport');
    $calls[]=[$to,$job['file'],$mail];
    return !$fail;
};
$worker=new BoxArchive($cfg,$db,$deliver);
$r=$worker->run(true);must($r['status']==='ok'&&$r['archives']===1&&count($calls)===4,'Baseline count or transport');
must($worker->run(true)['status'] === 'up-to-date' && count($calls) === 4, 'A page request duplicated delivery');
$files=glob($cfg['out'].'/*.zip');must(count($files)===1,'Baseline archive inventory');
$zip=new ZipArchive();must($zip->open($files[0])===true,'ZIP open');$zip->setPassword($cfg['password']);
must($zip->getFromName('messages/1/data.original.bin')===$value,'Original CP1252 bytes changed');
must($zip->getFromName('attachments/fileversions/useruploads/original.pdf')===$attachment,'Attachment bytes changed');
must($zip->getFromName('saml/1.response.xml')===$xml,'Linked SAML original changed');
must(str_contains($zip->getFromName('messages/2/readable.html'),'UNRECORDED'),'Historical evidence fabricated');
$manifest=json_decode($zip->getFromName('manifest.sha256.json'),true,512,JSON_THROW_ON_ERROR);
foreach($manifest as $name=>$meta){$bytes=$zip->getFromName($name);must($bytes!==false&&strlen($bytes)===$meta['bytes']&&hash('sha256',$bytes)===$meta['sha256'],'Manifest mismatch');}
for($i=0;$i<$zip->numFiles;$i++)must($zip->statIndex($i)['encryption_method']===ZipArchive::EM_AES_256,'Unencrypted entry');
$zip->close();
$r=$worker->run();must($r['new_archives']===0&&count($calls)===4,'Duplicate baseline mail');
putMessage($db,$cfg,str_repeat('3',32),'new message;no-upload');$fail=true;
$r=$worker->run(true);must($r['archives']===2&&$r['status']==='attention-required'&&count($calls)===8,'Unconfirmed mail not retained');
$worker->run();must(count($calls)===8,'Uncertain mail automatically replayed');
$state=json_decode(file_get_contents($cfg['private'].'/state.json'),true);
must(count($state['seen'])===3&&count($state['jobs'])===2,'Seen submission state incorrect');
$fail=false;putMessage($db,$cfg,str_repeat('4',32),'another message;no-upload');putMessage($db,$cfg,str_repeat('5',32),'next message;no-upload');
$r=$worker->run();must($r['archives']===4&&count($calls)===16,'One archive per new arrival not produced');
$prior=count(glob($cfg['out'].'/*.zip'));
putMessage($db,$cfg,str_repeat('6',32),'missing file;https://example.org/fileversions/useruploads/missing.pdf');
try{$worker->run();throw new RuntimeException('Missing attachment silently accepted');}catch(RuntimeException $e){must(str_contains($e->getMessage(),'attachment'),'Unexpected missing-upload failure');}
must(count(glob($cfg['out'].'/*.zip'))===$prior,'Incomplete package retained');
file_put_contents($dir.'/fileversions/useruploads/missing.pdf','recovered original');
$r=$worker->run();must($r['archives']===5&&count($calls)===20,'Interrupted collection cannot recover');
$lock=fopen($cfg['private'].'/worker.lock','c');flock($lock,LOCK_EX);must($worker->run()['status']==='already-running','Parallel worker not excluded');flock($lock,LOCK_UN);fclose($lock);
$state=json_decode(file_get_contents($cfg['private'].'/state.json'),true);
$baselineCount=count($state['jobs']);
$oldkey=$cfg['evidence_key'];$cfg['evidence_key']=str_repeat('new-service-key-',4);$cfg['verification_keys']=[$oldkey];
$worker=new BoxArchive($cfg,$db,$deliver);
$db->query("INSERT INTO form_evidence_mail VALUES ('".str_repeat('1',32)."','".str_repeat('f',32)."','accepted','2026-11-29 10:05:00','".str_repeat('c',64)."')");
$r=$worker->run();must($r['new_archives']===1 && $r['archives']===$baselineCount+1,'Late journal evidence not retained after key rotation');
$state=json_decode(file_get_contents($cfg['private'].'/state.json'),true);$job=end($state['jobs']);
must(str_starts_with($job['file'],'box.example.org_'),'Filename origin missing');
must(str_starts_with(boxArchiveSubject('archive.example.org',$job),'archive.example.org '),'Second subject origin missing');
$custom=$cfg;
$custom['archive_template']="{{BOX}} {{DATE}}\n\n{{DOWNLOAD_URL}}\n\n{{FILENAME}} {{SHA256}} {{CREATED_AT_TZ}} {{OPS_CONTACT}}";
$custom['ops_contact']='desk@example.org';
$notice=boxArchiveMessage($custom,$job);
must(str_starts_with($notice['body'],'https://box.example.org/ff.php?archive='.$job['file']."\n\n"),'Wrong archive link');
must(!str_contains($notice['body'],'{{') && str_contains($notice['body'],$job['sha256']),'Incomplete notice');
$default=boxArchiveMessage($cfg,$job);
must(str_starts_with($default['body'],'https://box.example.org/ff.php?archive='.$job['file']."\n\n")
    && str_contains($default['body'],$job['sha256']),'English default lacks link or digest');
$invalidTemplates=[
    '', false, [], 123, "\xFF", "\xEF\xBB\xBF".$custom['archive_template'],
    $custom['archive_template'].'{{UNKNOWN}}', $custom['archive_template'].'{{DOWNLOAD_URL}}',
    str_replace('{{SHA256}}','',$custom['archive_template']),
    str_replace("{{DOWNLOAD_URL}}\n\n","Before {{DOWNLOAD_URL}}\n\n",$custom['archive_template']),
    $custom['archive_template']."\x00", $custom['archive_template']."\r"
];
foreach ($invalidTemplates as $invalid) {
    $badTemplate=$custom;
    $badTemplate['archive_template']=$invalid;
    must(boxArchiveMessage($badTemplate,$job)===$default,'Invalid template did not use English default');
}
foreach (['', [], "\xFF", "desk\n@example.org"] as $invalid) {
    $badContact=$custom;
    $badContact['ops_contact']=$invalid;
    must(boxArchiveMessage($badContact,$job)===$default,'Invalid contact did not use English default');
}
$crlf=$custom;
$crlf['archive_template']=str_replace("\n","\r\n",$custom['archive_template']);
must(boxArchiveMessage($crlf,$job)===$notice,'Valid CRLF template changed');
foreach (['origin'=>'wrong.example.org','file'=>'../other.zip','sha256'=>'invalid'] as $field=>$invalid) {
    $badJob=$job;
    $badJob[$field]=$invalid;
    $rejected=false;
    try { boxArchiveMessage($badTemplate,$badJob); }
    catch (RuntimeException $expected) { $rejected=true; }
    must($rejected,'Invalid archive identity reached fallback');
}
$z=new ZipArchive();must($z->open($cfg['out'].'/'.$job['file'])===true,'Supplement missing');$z->setPassword($cfg['password']);
must(count(json_decode($z->getFromName('raw/journal.base64.json'),true)['rows'])===2,'Supplement missing journal row');
must(json_decode($z->getFromName('provenance.json'),true)['origin']===$cfg['origin'],'Missing origin in provenance');$z->close();
must($worker->run()['new_archives']===0,'Duplicate journal supplement');
$badTemplate=$cfg;
$badTemplate['archive_template']='broken';
$fallbackWorker=new BoxArchive($badTemplate,$db,$deliver);
$before=count($calls);
putMessage($db,$cfg,str_repeat('8',32),'one message for fallback;no-upload');
must($fallbackWorker->run()['new_archives']===1&&count($calls)===$before+4,'Fallback worker did not deliver once per recipient');
foreach(array_slice($calls,$before) as $call) {
    must(str_starts_with($call[2],'https://box.example.org/ff.php?archive='.$call[1]."\n\nDownload the encrypted cumulative archive"),'Fallback transport used wrong text');
}
$fallbackWorker->run();
must(count($calls)===$before+4,'Fallback worker duplicated delivery');
unset($cfg['verification_keys']);$bad=new BoxArchive($cfg,$db,$deliver);
putMessage($db,$cfg,str_repeat('9',32),'new signing key');
try{$bad->run();throw new RuntimeException('Old key silently accepted');}catch(RuntimeException $e){must(str_contains($e->getMessage(),'MAC'),'Unexpected rotation exception');}
$cfg['verification_keys']=[$oldkey];$worker=new BoxArchive($cfg,$db,$deliver);
must($worker->run()['new_archives']===1,'Mixed keys not verified');
echo "Late mail event, source label, old/new evidence keys and idempotence passed.\n";
function removeTestTree(string $p):void{foreach(scandir($p) as $n){if($n==='.'||$n==='..')continue;$f=$p.'/'.$n;if(is_dir($f))removeTestTree($f);else unlink($f);}rmdir($p);}removeTestTree($dir);
