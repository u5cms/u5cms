<?php
declare(strict_types=1);
require_once __DIR__.'/crypto.php';
function fdp_options():array {
    $c=$GLOBALS['formdataEncryption']??null;
    if(!is_array($c)||empty($c['enabled'])||($c['min_age_seconds']??null)!==180)throw new RuntimeException('Encryption config unavailable');
    $root = realpath($c['root']);
    $keys = realpath($c['key_dir']);
    if (!$keys || !is_dir($keys) || !$root || $keys === $root || str_starts_with($keys, $root.'/')) {
        throw new RuntimeException('Prepare the private field key directory outside the web root.');
    }
    return $c;
}
function fdp_keys(array $c):array {
    $file=$c['key_dir'].'/keys.json';if(!is_file($file))throw new RuntimeException('Encryption key not initialized');
    $keys=json_decode(file_get_contents($file),true,16,JSON_THROW_ON_ERROR);
    if(($keys['format']??'')!=='agov-fdkeys-1')throw new RuntimeException('Key format unavailable');
    return $keys;
}
function fdp_database(array $c):mysqli {
    global $host, $username, $password, $db;
    if ($db !== $c['database']) throw new RuntimeException('Wrong evidence database');
    $connection = new mysqli($host, $username, $password, $db);
    $connection->set_charset('latin1');
    return $connection;
}
function fdp_forms(array $c):string {
    if(($c['forms']??null)==='*')return '1=1';
    if(empty($c['forms']))throw new RuntimeException('No configured message forms');
    return 'formname IN ('.implode(',',array_map(fn($s)=>"UNHEX('".bin2hex($s)."')",$c['forms'])).')';
}
function fdp_transport(array $row,array $c):array {
    $out=['site'=>$c['site'],'id'=>(int)$row['id'],'time'=>(int)$row['time'],'status'=>(int)$row['status'],
      'formname'=>mb_convert_encoding($row['formname'],'UTF-8','Windows-1252'),'form_b64'=>fdp_b64($row['formname']),
      'head_b64'=>fdp_b64($row['headcsv']),'notes_b64'=>fdp_b64($row['notes']??''),'encrypted'=>fdp_is_encrypted($row,$c['site'])];
    foreach(['datacsv','ip','authuser'] as $f)$out[$f]=$out['encrypted']?$row[$f]:null;
    if(!$out['encrypted'])foreach(['datacsv','ip','authuser'] as $f)$out[$f.'_b64']=$row[$f]===null?null:fdp_b64($row[$f]);
    if(!empty($row['sender_evidence_json']))$out['evidence_encrypted']=str_starts_with($row['sender_evidence_json'],FDP_PREFIX);
    return $out;
}
