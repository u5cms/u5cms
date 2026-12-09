<?php
declare(strict_types=1);
/* Persisted format identifiers are also used by earlier installations. */
const FDP_PREFIX = 'AGOVENC:v1:';
function fdp_b64(string $s): string { return rtrim(strtr(base64_encode($s),'+/','-_'),'='); }
function fdp_unb64(string $s): string {
    if (!preg_match('/\A[A-Za-z0-9_-]*\z/D',$s)) throw new RuntimeException('Invalid encoding');
    $v=base64_decode(strtr($s,'-_','+/'),true);
    if ($v===false || fdp_b64($v)!==$s) throw new RuntimeException('Invalid encoding');
    return $v;
}
function fdp_json($v): string { return json_encode($v,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR); }
function fdp_context(array $row,string $site,string $field): string {
    return fdp_json(['agov-formdata-1',$site,(int)$row['id'],fdp_b64((string)$row['formname']),(int)$row['time'],$field]);
}
function fdp_encrypt_value(?string $value,string $key,string $aad): string {
    $iv=random_bytes(12);$tag='';
    $ct=openssl_encrypt($value===null?"\0":"\1".$value,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$iv,$tag,$aad,16);
    if ($ct===false || strlen($tag)!==16) throw new RuntimeException('Encryption failed');
    return fdp_b64($iv.$tag.$ct);
}
function fdp_decrypt_value(string $value,string $key,string $aad): ?string {
    $blob=fdp_unb64($value);
    if (strlen($blob)<29) throw new RuntimeException('Invalid ciphertext');
    $raw=openssl_decrypt(substr($blob,28),'aes-256-gcm',$key,OPENSSL_RAW_DATA,substr($blob,0,12),substr($blob,12,16),$aad);
    if ($raw===false || ($raw!=="\0" && $raw[0]!=="\1")) throw new RuntimeException('Decryption failed');
    return $raw==="\0"?null:substr($raw,1);
}
function fdp_wrap(string $key,string $publicPem): string {
    $command=['/usr/bin/openssl','pkeyutl','-encrypt','-pubin','-inkey',$publicPem,
        '-pkeyopt','rsa_padding_mode:oaep','-pkeyopt','rsa_oaep_md:sha256','-pkeyopt','rsa_mgf1_md:sha256'];
    $process=proc_open($command,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,null,[]);
    if (!is_resource($process)) throw new RuntimeException('Key encryption unavailable');
    fwrite($pipes[0],$key);fclose($pipes[0]);$wrapped=stream_get_contents($pipes[1]);fclose($pipes[1]);
    $error=stream_get_contents($pipes[2]);fclose($pipes[2]);$code=proc_close($process);
    if ($code!==0 || strlen($wrapped)<256) throw new RuntimeException('Key encryption failed');
    return fdp_b64($wrapped);
}
function fdp_unpack(string $data): array {
    if (!preg_match('/\A'.preg_quote(FDP_PREFIX,'/').'d:([A-Za-z0-9_-]+);/D',$data,$m)) throw new RuntimeException('Invalid encrypted record');
    $e=json_decode(fdp_unb64($m[1]),true,32,JSON_THROW_ON_ERROR);
    if (!is_array($e) || ($e['v']??null)!==1 || !preg_match('/\A[a-f0-9]{16}\z/',$e['kid']??'')
        || !is_int($e['rid']??null) || !is_int($e['ts']??null) || !is_string($e['form']??null)
        || !is_string($e['ek']??null) || !is_string($e['d']??null)) throw new RuntimeException('Invalid encrypted envelope');
    fdp_unb64($e['ek']);fdp_unb64($e['d']);fdp_unb64($e['form']);return $e;
}
function fdp_field_payload(string $stored,array $envelope,string $field): string {
    foreach (['f:','s:'] as $kind) {
        $prefix=FDP_PREFIX.$kind;
        if (!str_starts_with($stored,$prefix)) continue;
        $value=substr($stored,strlen($prefix));
        if ($kind==='s:') {
            if (!isset($envelope['spill'][$field]) || !is_string($envelope['spill'][$field])) throw new RuntimeException('Missing encrypted continuation');
            $value.=$envelope['spill'][$field];
        }
        if (strlen(fdp_unb64($value))<29) throw new RuntimeException('Invalid encrypted field');
        return $value;
    }
    throw new RuntimeException('Inconsistent encrypted fields');
}
function fdp_is_encrypted(array $row,string $site): bool {
    $flags=[];foreach(['datacsv','ip','authuser'] as $f)$flags[]=str_starts_with((string)($row[$f]??''),FDP_PREFIX);
    if (!in_array(true,$flags,true)) return false;
    if (in_array(false,$flags,true)) throw new RuntimeException('Mixed plaintext/encrypted record');
    $e=fdp_unpack($row['datacsv']);
    if ($e['rid']!==(int)$row['id'] || $e['ts']!==(int)$row['time'] || fdp_unb64($e['form'])!==(string)$row['formname'] || ($e['site']??null)!==$site) throw new RuntimeException('Encrypted record binding differs');
    fdp_field_payload($row['ip'],$e,'ip');fdp_field_payload($row['authuser'],$e,'authuser');
    return true;
}
function fdp_upload_refs(string ...$values): array {
    $refs = [];
    foreach ($values as $value) {
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'Windows-1252');
        preg_match_all('~fileversions/useruploads/[A-Za-z0-9%_.!()/+@=,-]+~', $value, $matches);
        foreach ($matches[0] as $match) $refs[rawurldecode($match)] = true;
    }
    return array_keys($refs);
}
function fdp_seal_row(array $row,string $site,array $keys,string $publicPem): array {
    if (fdp_is_encrypted($row,$site)) return $row;
    $key=random_bytes(32);
    $e=['v'=>1,'kid'=>$keys['kid'],'site'=>$site,'rid'=>(int)$row['id'],'ts'=>(int)$row['time'],
        'form'=>fdp_b64((string)$row['formname']),'ek'=>fdp_wrap($key,$publicPem),
        'd'=>fdp_encrypt_value($row['datacsv'],$key,fdp_context($row,$site,'datacsv')),'spill'=>[]];
    $after=$row;
    foreach(['ip','authuser'] as $field) {
        $payload=fdp_encrypt_value($row[$field],$key,fdp_context($row,$site,$field));
        $token=FDP_PREFIX.'f:'.$payload;
        if (strlen($token)>255) {
            $capacity=255-strlen(FDP_PREFIX.'s:');
            $token=FDP_PREFIX.'s:'.substr($payload,0,$capacity);
            $e['spill'][$field]=substr($payload,$capacity);
        }
        $after[$field]=$token;
    }
    /* The whole original proof is authenticated-encrypted without changing its bytes. */
    if (isset($row['sender_evidence_json']) && $row['sender_evidence_json']!=='') {
        $e['e']=fdp_encrypt_value($row['sender_evidence_json'],$key,fdp_context($row,$site,'sender_evidence_json'));
        $after['sender_evidence_json']=FDP_PREFIX.'e:'.$e['e'];
        if (empty($keys['proof_key'])) throw new RuntimeException('Evidence verification key unavailable');
        $proof=json_decode($row['sender_evidence_json'],true,32,JSON_THROW_ON_ERROR);
        $record=$proof['record']??null;
        if (($proof['format']??'')!=='u5-form-1' || !is_array($record)) throw new RuntimeException('Unsupported original evidence');
        $verified=false;
        foreach (array_merge([$keys['proof_key']],$keys['verification_keys']??[]) as $verification) {
            if (hash_equals(hash_hmac('sha256',"u5-form-1\0".json_encode($record,JSON_THROW_ON_ERROR),$verification),(string)($proof['mac']??''))) $verified=true;
        }
        if (!$verified) throw new RuntimeException('Original evidence integrity failed');
        $e['proof']=['id'=>$record['id'],'archive_id'=>$record['identity']['archive_id'],'xml_sha256'=>$record['identity']['xml_sha256'],
            'original_sha256'=>hash('sha256',$row['sender_evidence_json']),
            'uploads'=>fdp_upload_refs((string)$row['datacsv'], (string)$row['headcsv'],
                (string)base64_decode($record['head_b64'], true), (string)base64_decode($record['data_b64'], true))];
        /* Domain-separated receipt, so the existing archive worker can verify and
           retain the ciphertext and its original links without a decryption key. */
        $e['proof_mac']=hash_hmac('sha256',"agov-encrypted-proof-1\0".fdp_json($e),$keys['proof_key']);
    }
    $count=max(1,count(explode(';',rtrim((string)$row['headcsv'],';'))));
    $after['datacsv']=FDP_PREFIX.'d:'.fdp_b64(fdp_json($e)).';'.str_repeat(FDP_PREFIX.'x;',max(0,$count-1));
    if (strlen($after['datacsv'])>16777215 || strlen($after['ip'])>255 || strlen($after['authuser'])>255) throw new RuntimeException('Ciphertext exceeds existing column capacity');
    if (!fdp_is_encrypted($after,$site)) throw new RuntimeException('Encryption self-check failed');
    return $after;
}
function fdp_verify_proof(array $row,string $site,array $keys):array {
    if(!fdp_is_encrypted($row,$site))throw new RuntimeException('Expected encrypted row');
    $e=fdp_unpack($row['datacsv']);$mac=$e['proof_mac']??'';unset($e['proof_mac']);
    if(empty($e['e'])||($row['sender_evidence_json']??'')!==FDP_PREFIX.'e:'.$e['e'])throw new RuntimeException('Encrypted proof differs');
    foreach(array_merge([$keys['proof_key']],$keys['verification_keys']??[]) as $key)if(hash_equals(hash_hmac('sha256',"agov-encrypted-proof-1\0".fdp_json($e),$key),$mac))return $e['proof'];
    throw new RuntimeException('Encrypted evidence receipt failed');
}
