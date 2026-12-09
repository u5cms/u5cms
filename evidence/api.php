<?php
declare(strict_types=1);
$root=dirname(__DIR__);chdir($root.'/u5admin');
require 'connect.inc.php';
if (empty($u5EvidenceBox['enabled'])) { http_response_code(404); exit; }
/* Exactly the existing Formdata administrative gate, including BOX mode. */
require 'accadmin.inc.php';
if(($unknown??'')!=='ok'){http_response_code(403);exit;}
require __DIR__.'/runtime.php';
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');header('Content-Security-Policy: default-src \'none\'; frame-ancestors \'self\'');
try {
 $c=fdp_options();$action=$_GET['action']??'keys';
 $csrf=hash_hmac('sha256','fdenc-setup|'.$c['site'].'|'.$_SERVER['PHP_AUTH_USER'].'|'.gmdate('Y-m-d'),(string)$_SERVER['PHP_AUTH_PW']);
 if($action==='initialize'){
  if(($_SERVER['REQUEST_METHOD']??'')!=='POST'||($_SERVER['HTTP_ORIGIN']??'')!=='https://'.$c['site']||!hash_equals($csrf,(string)($_SERVER['HTTP_X_FDENC_CSRF']??'')))throw new RuntimeException('Invalid setup request');
  if(is_file($c['key_dir'].'/keys.json')||is_file($c['key_dir'].'/public.pem'))throw new RuntimeException('Keys are already initialized');
  $raw=file_get_contents('php://input',false,null,0,20001);if(strlen($raw)>20000)throw new RuntimeException('Key bundle too large');
  $bundle=json_decode($raw,true,16,JSON_THROW_ON_ERROR);$priv=$bundle['private']??[];
  if(($bundle['format']??'')!=='agov-fdkeys-1'||($priv['iterations']??null)!==600000||strlen(fdp_unb64($priv['salt']??''))!==16||strlen(fdp_unb64($priv['iv']??''))!==12||strlen(fdp_unb64($priv['ct']??''))<1000)throw new RuntimeException('Invalid key wrapper');
  $pub=fdp_unb64($bundle['pub']??'');if(($bundle['kid']??'')!==substr(hash('sha256',$pub),0,16)||($priv['aad']??'')!=='agov-fdkeys-1|'.$bundle['kid'])throw new RuntimeException('Invalid key identity');
  $pem="-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($pub),64,"\n")."-----END PUBLIC KEY-----\n";$pkey=openssl_pkey_get_public($pem);
  if(!$pkey||openssl_pkey_get_details($pkey)['bits']!==3072)throw new RuntimeException('Invalid public key');
  if(!is_dir($c['key_dir']))mkdir($c['key_dir'],0700,true);
  $f=fopen($c['key_dir'].'/public.pem','xb');if(!$f)throw new RuntimeException('Cannot create public key');fwrite($f,$pem);fclose($f);chmod($c['key_dir'].'/public.pem',0600);
  $tmp=$c['key_dir'].'/keys.json.new';$f=fopen($tmp,'xb');if(!$f)throw new RuntimeException('Cannot create key bundle');fwrite($f,fdp_json($bundle));fclose($f);chmod($tmp,0600);if(!rename($tmp,$c['key_dir'].'/keys.json'))throw new RuntimeException('Cannot commit key bundle');
  echo fdp_json(['initialized'=>true,'kid'=>$bundle['kid']]);exit;
 }
 if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET')throw new RuntimeException('Read only');
 if($action==='keys'){
  if(!is_file($c['key_dir'].'/keys.json')){echo fdp_json(['initialized'=>false,'csrf'=>$csrf,'site'=>$c['site'],'proof'=>!empty($c['proof'])]);exit;}
  echo fdp_json(['initialized'=>true,'keys'=>fdp_keys($c),'site'=>$c['site'],'proof'=>!empty($c['proof'])]);exit;
 }
 if($action!=='records')throw new RuntimeException('Unknown action');
 $form=fdp_unb64((string)($_GET['form']??''));
 if($form===''||($c['forms']!=='*'&&!in_array($form,$c['forms'],true)))throw new RuntimeException('Form outside encryption scope');
 $days=filter_var($_GET['days']??30,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>36500]]);
 if($days===false)throw new RuntimeException('Invalid message age');
 $cursor=max(0,(int)($_GET['after']??0));$db=fdp_database($c);
 $where="formname=UNHEX('".bin2hex($form)."') AND id>".$cursor;
 if($days)$where.=' AND time>='.(time()-$days*86400);
 $rows=[];$next=null;
 foreach($db->query('SELECT * FROM formdata WHERE '.$where.' ORDER BY id LIMIT 501') as $row){
  if(count($rows)===500){$next=(int)end($rows)['id'];break;}
  $out=fdp_transport($row,$c);
  if($out['encrypted']&&!empty($row['sender_evidence_json'])){
   $out['proof']=fdp_verify_proof($row,$c['site'],['proof_key'=>$GLOBALS['formSenderEvidenceSigningKey'],'verification_keys'=>$GLOBALS['formSenderEvidenceVerificationKeys']??[]]);
  }
  $rows[]=$out;
 }
 echo fdp_json(['site'=>$c['site'],'rows'=>$rows,'next'=>$next]);
}catch(Throwable $e){http_response_code(400);echo fdp_json(['error'=>$e->getMessage()]);}
