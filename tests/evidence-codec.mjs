import assert from 'node:assert/strict';
import {mkdtempSync,writeFileSync,rmSync} from 'node:fs';
import {tmpdir} from 'node:os';import {join,dirname} from 'node:path';import {fileURLToPath} from 'node:url';import {spawnSync} from 'node:child_process';import {createHmac,randomBytes} from 'node:crypto';
import {createKeys,unlock,decryptRow} from '../evidence/crypto.mjs';
const root=dirname(fileURLToPath(import.meta.url)),temp=mkdtempSync(join(tmpdir(),'fdenc-test-'));
const pass='Fixture-only-passphrase-2026',keys=await createKeys(pass),privateKey=await unlock(keys,pass),proofKey='fixture-evidence-key-'.repeat(3);
const pem='-----BEGIN PUBLIC KEY-----\n'+Buffer.from(keys.pub,'base64url').toString('base64').match(/.{1,64}/g).join('\n')+'\n-----END PUBLIC KEY-----\n';
writeFileSync(join(temp,'public.pem'),pem,{mode:0o600});const rows=[],expected=[];
for(let status=1;status<=7;status++)for(const n of [0,1,40,180,255]){
 const id=rows.length+1,r={id,formname:'!fixture',time:1_796_500_000,status,lastmut:1_796_500_010,notes:'keep exactly'};
 const fields={datacsv:Buffer.from([0,255,128,39,34,60,62,13,10,...randomBytes(n)]),ip:randomBytes(n),authuser:randomBytes(n),headcsv:Buffer.from('one;two;three;')};
 if(status===7&&n===0){fields.datacsv=null;fields.ip=null;fields.authuser=null;}
 if(n===40){const record={id:'a'.repeat(32),identity:{archive_id:'42',xml_sha256:'b'.repeat(64)},form:'!fixture',account_key:'fixture',head_b64:fields.headcsv.toString('base64'),data_b64:fields.datacsv.toString('base64')};
  const env={format:'u5-form-1',record,mac:createHmac('sha256',proofKey).update('u5-form-1\0'+JSON.stringify(record).replaceAll('/','\\/')).digest('hex')};fields.sender_evidence_json=Buffer.from(JSON.stringify(env));
 }
 for(const [field,value]of Object.entries(fields))r[field+'_raw']=value===null?null:value.toString('base64');rows.push(r);expected.push(fields);
}
try{
 const run=spawnSync(process.env.U5_TEST_PHP||'php',['-d','display_errors=stderr',join(root,'evidence-codec.php')],{env:process.env,input:JSON.stringify({keys:{kid:keys.kid,proof_key:proofKey},rows,public_file:join(temp,'public.pem')}),encoding:'utf8'});
 assert.equal(run.status,0,run.stderr+run.stdout);const sealed=JSON.parse(run.stdout);assert.equal(sealed.length,35);
 for(let i=0;i<sealed.length;i++){const got=await decryptRow(sealed[i],privateKey,keys.kid);for(const f of ['datacsv','ip','authuser','sender_evidence_json'])if(f in expected[i])assert.deepEqual(got[f]===null?null:Buffer.from(got[f]),expected[i][f],i+':'+f);assert.ok(sealed[i].ip.length<=255);assert.ok(sealed[i].authuser.length<=255);assert.equal(sealed[i].status,rows[i].status);}
 await assert.rejects(unlock(keys,'wrong password'));
 const bad={...sealed[0],ip:sealed[1].ip};await assert.rejects(decryptRow(bad,privateKey,keys.kid));
 await assert.rejects(decryptRow({...sealed[0],id:99},privateKey,keys.kid));
 await assert.rejects(decryptRow({...sealed[0],site:'other.example'},privateKey,keys.kid));
 await assert.rejects(decryptRow({...sealed[0],form_b64:'d3Jvbmc'},privateKey,keys.kid));
 const flipped={...sealed[0],authuser:sealed[0].authuser.slice(0,-2)+(sealed[0].authuser.at(-2)==='A'?'B':'A')+sealed[0].authuser.at(-1)};
 await assert.rejects(decryptRow(flipped,privateKey,keys.kid));
 console.log('Verified 35 field-encryption round trips.');
 console.log('PASS: 35 exact PHP/Web Crypto round-trips; all 7 statuses; evidence, null, overflow, idempotency and tamper checks.');
}finally{rmSync(temp,{recursive:true,force:true});}
