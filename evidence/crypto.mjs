/* Web Crypto; no password or unlocked key is persisted. */
export const PREFIX='AGOVENC:v1:';
export function b64(bytes){let s='';for(const b of new Uint8Array(bytes))s+=String.fromCharCode(b);return btoa(s).replaceAll('+','-').replaceAll('/','_').replaceAll('=','');}
export function unb64(s){if(!/^[A-Za-z0-9_-]*$/.test(s))throw Error('Invalid encoding');return Uint8Array.from(atob(s.replaceAll('-','+').replaceAll('_','/')),c=>c.charCodeAt(0));}
const utf8=s=>new TextEncoder().encode(s);
export async function createKeys(passphrase){
 const pair=await crypto.subtle.generateKey({name:'RSA-OAEP',modulusLength:3072,publicExponent:new Uint8Array([1,0,1]),hash:'SHA-256'},true,['encrypt','decrypt']);
 const pub=await crypto.subtle.exportKey('spki',pair.publicKey),priv=await crypto.subtle.exportKey('pkcs8',pair.privateKey);
 const digest=new Uint8Array(await crypto.subtle.digest('SHA-256',pub));
 const kid=Array.from(digest.subarray(0,8),b=>b.toString(16).padStart(2,'0')).join('');
 const salt=crypto.getRandomValues(new Uint8Array(16)),iv=crypto.getRandomValues(new Uint8Array(12));
 const source=await crypto.subtle.importKey('raw',utf8(passphrase),'PBKDF2',false,['deriveKey']);
 const key=await crypto.subtle.deriveKey({name:'PBKDF2',salt,iterations:600000,hash:'SHA-256'},source,{name:'AES-GCM',length:256},false,['encrypt']);
 const aad='agov-fdkeys-1|'+kid;
 const encrypted=await crypto.subtle.encrypt({name:'AES-GCM',iv,additionalData:utf8(aad)},key,priv);
 return {format:'agov-fdkeys-1',kid,pub:b64(pub),private:{salt:b64(salt),iv:b64(iv),ct:b64(encrypted),iterations:600000,aad}};
}
export async function unlock(keys,passphrase){
 if(keys.format!=='agov-fdkeys-1'||keys.private.iterations!==600000)throw Error('Unsupported key format');
 const source=await crypto.subtle.importKey('raw',utf8(passphrase),'PBKDF2',false,['deriveKey']);
 const key=await crypto.subtle.deriveKey({name:'PBKDF2',salt:unb64(keys.private.salt),iterations:600000,hash:'SHA-256'},source,{name:'AES-GCM',length:256},false,['decrypt']);
 const plain=await crypto.subtle.decrypt({name:'AES-GCM',iv:unb64(keys.private.iv),additionalData:utf8('agov-fdkeys-1|'+keys.kid)},key,unb64(keys.private.ct));
 return crypto.subtle.importKey('pkcs8',plain,{name:'RSA-OAEP',hash:'SHA-256'},false,['decrypt']);
}
function context(row,e,field){return utf8(JSON.stringify(['agov-formdata-1',e.site,Number(row.id),e.form,Number(row.time),field]));}
async function value(payload,key,aad){
 const blob=unb64(payload);if(blob.length<29)throw Error('Invalid encrypted value');
 const input=new Uint8Array(blob.length-12);input.set(blob.subarray(28));input.set(blob.subarray(12,28),blob.length-28);
 const raw=new Uint8Array(await crypto.subtle.decrypt({name:'AES-GCM',iv:blob.subarray(0,12),additionalData:aad},key,input));
 if(raw.length===1&&raw[0]===0)return null;if(raw[0]!==1)throw Error('Invalid value format');return raw.subarray(1);
}
export async function decryptRow(row,privateKey,kid){
 const match=String(row.datacsv).match(/^AGOVENC:v1:d:([A-Za-z0-9_-]+);/);if(!match)throw Error('Missing encrypted envelope');
 const e=JSON.parse(new TextDecoder().decode(unb64(match[1])));
 if(e.v!==1||e.kid!==kid||e.rid!==Number(row.id)||e.ts!==Number(row.time)||e.site!==row.site||e.form!==row.form_b64)throw Error('Encrypted record binding differs');
 const raw=await crypto.subtle.decrypt({name:'RSA-OAEP'},privateKey,unb64(e.ek));
 const key=await crypto.subtle.importKey('raw',raw,{name:'AES-GCM'},false,['decrypt']);
 const fields={datacsv:await value(e.d,key,context(row,e,'datacsv'))};
 for(const field of ['ip','authuser']){
  const text=String(row[field]);let payload;
  if(text.startsWith(PREFIX+'f:'))payload=text.slice((PREFIX+'f:').length);
  else if(text.startsWith(PREFIX+'s:'))payload=text.slice((PREFIX+'s:').length)+(e.spill?.[field]??'');
  else throw Error('Inconsistent encrypted fields');
  fields[field]=await value(payload,key,context(row,e,field));
 }
 if(e.e)fields.sender_evidence_json=await value(e.e,key,context(row,e,'sender_evidence_json'));
 return fields;
}
