<?php
require_once __DIR__.'/runtime.php';
function u5EncryptDueRows(bool $checkOnly): void {
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);

 $c=fdp_options();if(!is_file($c['key_dir'].'/keys.json'))throw new RuntimeException('Initialise the field encryption key in Form data.');$keys=fdp_keys($c);$keys['proof_key']=$GLOBALS['formSenderEvidenceSigningKey']??null;
 $keys['verification_keys']=$GLOBALS['formSenderEvidenceVerificationKeys']??[];
 $db=fdp_database($c);$changed=0;$skipped=0;$checked=0;
 /* The CMS connection reads Windows-1252/latin1; database columns can be UTF-8.
    Confirm that the original column bytes are losslessly representable before
    encrypting their CMS values. This is a read-only check, not a mail gate. */
 foreach($db->query('SHOW FULL COLUMNS FROM formdata') as $column){
  if(!in_array($column['Field'],['datacsv','ip','authuser','sender_evidence_json'],true))continue;
  $charset=explode('_',(string)$column['Collation'])[0];if(!preg_match('/^[a-z0-9]+$/i',$charset))throw new RuntimeException('Unsupported field character set');
  $field='`'.$column['Field'].'`';
  $count=$db->query('SELECT COUNT(*) FROM formdata WHERE '.fdp_forms($c).' AND time<='.(time()-180).' AND NOT (BINARY '.$field.' <=> BINARY CONVERT(CONVERT('.$field.' USING latin1) USING '.$charset.'))')->fetch_row()[0];
  if((int)$count!==0)throw new RuntimeException('Field cannot be converted losslessly: '.$column['Field']);
 }
 /* All statuses. The only scheduling rule is age >= 180 seconds. */
 $result=$db->query('SELECT * FROM formdata WHERE '.fdp_forms($c).' AND time<='.(time()-180).' ORDER BY id');
 foreach($result as $row){
  if(fdp_is_encrypted($row,$c['site'])){$skipped++;continue;}
  $sealed=fdp_seal_row($row,$c['site'],$keys,$c['key_dir'].'/public.pem');
  $fields=['datacsv','ip','authuser'];if(isset($sealed['sender_evidence_json'])&&$sealed['sender_evidence_json']!==($row['sender_evidence_json']??null))$fields[]='sender_evidence_json';
  $q=fn($v)=>$v===null?'NULL':"UNHEX('".bin2hex($v)."')";
  $set=[];foreach($fields as $f)$set[]='`'.$f.'`='.$q($sealed[$f]);
  $where=[];foreach(array_keys($row) as $f){if(!preg_match('/^[a-z_][a-z0-9_]*$/i',$f))throw new RuntimeException('Column');$where[]='BINARY CONVERT(`'.$f.'` USING latin1) <=> '.$q($row[$f]);}
  /* An overlapping run or an intervening edit simply wins the single atomic
     compare-and-swap. No new application locks or mail-status gates. */
  if($checkOnly){if((int)$db->query('SELECT COUNT(*) FROM formdata WHERE '.implode(' AND ',$where))->fetch_row()[0]!==1)throw new RuntimeException('Read-only comparison failed');$checked++;continue;}
  $db->query('UPDATE formdata SET '.implode(',',$set).' WHERE '.implode(' AND ',$where).' LIMIT 1');
  $changed+=$db->affected_rows;
 }
 if($checkOnly)echo 'READ_ONLY_CAS_CHECK records='.$checked.' lossless_charset=YES database_updates=NO'."\n";
 elseif($changed)echo 'Encrypted '.$changed.' records; existing ciphertext skipped '.$skipped."\n";
}
