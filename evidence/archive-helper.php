<?php
declare(strict_types=1);
require_once __DIR__.'/runtime.php';
function fdp_archive_site(array $cfg):string{return boxArchiveHost($cfg);}
function fdp_archive_context(array $row):array {
    /* The archive snapshot uses SET NAMES binary, while the normal CMS reader
       uses latin1. Bind the same form name without changing retained raw rows. */
    if(mb_check_encoding((string)$row['formname'],'UTF-8'))$row['formname']=mb_convert_encoding($row['formname'],'Windows-1252','UTF-8');
    return $row;
}
function fdp_archive_transport(array $row,array $cfg):array {
    $out=fdp_transport(fdp_archive_context($row),['site'=>fdp_archive_site($cfg)]);
    $out['head_encoding']=mb_check_encoding((string)$row['headcsv'],'UTF-8')?'utf-8':'windows-1252';
    return $out;
}
function fdp_archive_proof(array $row,array $cfg):?array {
    $row=fdp_archive_context($row);
    if(!str_starts_with((string)$row['datacsv'],FDP_PREFIX))return null;
    if(empty($row['sender_evidence_json']))return [];
    return fdp_verify_proof($row,fdp_archive_site($cfg),['proof_key'=>$cfg['evidence_key'],'verification_keys'=>$cfg['verification_keys']??[]]);
}
function fdp_archive_viewer(array $row,array $cfg,array $snap):string {
    $site=fdp_archive_site($cfg);$keydir=$cfg['key_dir'];
    $keys=fdp_keys(['key_dir'=>$keydir]);$record=fdp_archive_transport($row,$cfg);
    $proof=fdp_archive_proof($row,$cfg);$tokens=[];
    foreach($snap['saml'] as $s)if((string)$s['id']===(string)($proof['archive_id']??''))$tokens[]=['id'=>(string)$s['id'],'b64'=>$s['saml_response_b64'],'sha256'=>$s['saml_response_sha256']];
    $payload=json_encode(['keys'=>$keys,'row'=>$record,'proof'=>$proof,'tokens'=>$tokens],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR);
    $library=preg_replace('/\bexport /','',file_get_contents(__DIR__.'/crypto.mjs'));
    $viewer=file_get_contents(__DIR__.'/archive-viewer.js');
    return '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta http-equiv="Content-Security-Policy" content="default-src \'none\'; script-src \'unsafe-inline\'; style-src \'unsafe-inline\'; img-src data:; connect-src \'none\'"><title>Encrypted BOX message '.(int)$row['id'].'</title><style>body{font:15px Arial,sans-serif;max-width:1000px;margin:2rem auto;padding:0 1rem}td,th{padding:.4rem;border:1px solid #bbb;text-align:left;white-space:pre-wrap}input,button{font:inherit;padding:.4rem;margin:.3rem}</style><h1>BOX message '.(int)$row['id'].'</h1><p>This retained original is decrypted locally. No network connection is used.</p><label>Password <input id="pw" type="password" autocomplete="off"></label><button id="decrypt" type="button">Decrypt</button><p id="status" role="status"></p><main id="result"></main><script>const retained='.$payload.';'.$library.$viewer.'</script>';
}
