<?php
declare(strict_types=1);
require dirname(__DIR__).'/evidence/crypto.php';
$in=json_decode(stream_get_contents(STDIN),true,32,JSON_THROW_ON_ERROR);$out=[];
foreach($in['rows'] as $r){
 foreach(['datacsv','ip','authuser','headcsv','sender_evidence_json'] as $f)if(array_key_exists($f.'_raw',$r)){$r[$f]=$r[$f.'_raw']===null?null:base64_decode($r[$f.'_raw'],true);unset($r[$f.'_raw']);}
 $after=fdp_seal_row($r,'fixture.example',$in['keys'],$in['public_file']);
 if(fdp_seal_row($after,'fixture.example',$in['keys'],$in['public_file'])!==$after)throw new RuntimeException('Not idempotent');
 if(!empty($r['sender_evidence_json']))fdp_verify_proof($after,'fixture.example',$in['keys']);
 foreach(['status','time','id','lastmut','notes','headcsv','formname'] as $f)if($after[$f]!==$r[$f])throw new RuntimeException('Unintended mutation');
 $after['form_b64']=fdp_b64($r['formname']);$after['site']='fixture.example';unset($after['headcsv']);$out[]=$after;
}
echo fdp_json($out);
