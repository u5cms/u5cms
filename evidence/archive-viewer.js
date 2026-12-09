/* Embedded in a standalone HTML file, so file:// needs no module imports. */
const el=id=>document.getElementById(id),tdText=new TextDecoder('windows-1252');
function append(tag,text,parent){const n=document.createElement(tag);n.textContent=text;parent.append(n);return n;}
function rawDownload(bytes,name){const a=document.createElement('a'),u=URL.createObjectURL(new Blob([bytes]));a.href=u;a.download=name;a.click();setTimeout(()=>URL.revokeObjectURL(u),1000);}
function hex(bytes){return Array.from(new Uint8Array(bytes),b=>b.toString(16).padStart(2,'0')).join('');}
el('decrypt').onclick=async()=>{const status=el('status'),result=el('result');try{
 const privateKey=await unlock(retained.keys,el('pw').value);el('pw').value='';
 const fields=await decryptRow(retained.row,privateKey,retained.keys.kid);result.replaceChildren();let originalHead=null,originalData=null;
 if(retained.proof&&fields.sender_evidence_json){
  const sha=hex(await crypto.subtle.digest('SHA-256',fields.sender_evidence_json));
  if(sha!==retained.proof.original_sha256)throw Error('Original evidence checksum differs');
  const envelope=JSON.parse(new TextDecoder().decode(fields.sender_evidence_json)),r=envelope.record,i=r.identity;
  if(r.head_b64&&r.data_b64){originalHead=Uint8Array.from(atob(r.head_b64),c=>c.charCodeAt(0));originalData=Uint8Array.from(atob(r.data_b64),c=>c.charCodeAt(0));}
  if(r.id!==retained.proof.id||String(i.archive_id)!==String(retained.proof.archive_id)||i.xml_sha256!==retained.proof.xml_sha256)throw Error('Original evidence links differ');
  for(const token of retained.tokens){
   const xml=Uint8Array.from(atob(token.b64),c=>c.charCodeAt(0));
   if(hex(await crypto.subtle.digest('SHA-256',xml))!==i.xml_sha256)throw Error('SAML XML checksum differs');
   if(hex(await crypto.subtle.digest('SHA-256',new TextEncoder().encode(token.b64)))!==token.sha256)throw Error('SAML transport checksum differs');
   const b=append('button','Download original SAML XML',result);b.onclick=()=>rawDownload(xml,'saml-'+token.id+'.response.xml');
  }
  append('p','Original envelope and SAML links retained; byte checksums match. The HMAC and mail journal must be verified using the separately retained evidence key and the verification source in this archive. This display does not establish court admissibility.',result);
  const b=append('button','Download original evidence',result);b.onclick=()=>rawDownload(fields.sender_evidence_json,'evidence.original.json');
 }
 if(!originalData)append('p','Historical stored data; no original signed sender envelope was recorded for this row.',result);
 const table=append('table','',result),heads=(originalHead?tdText.decode(originalHead):new TextDecoder(retained.row.head_encoding||'windows-1252').decode(unb64(retained.row.head_b64))).split(';'),values=tdText.decode(originalData??fields.datacsv??new Uint8Array()).split(';');
 heads.forEach((h,i)=>{if(!h&&i===heads.length-1)return;const tr=append('tr','',table);append('th',h,tr);append('td',values[i]||'',tr);});
 const b=append('button',originalData?'Download original submitted form bytes':'Download stored form bytes',result);b.onclick=()=>rawDownload(originalData??fields.datacsv??new Uint8Array(),'data.original.bin');
 if(originalData){const w=append('button','Download stored working form bytes',result);w.onclick=()=>rawDownload(fields.datacsv??new Uint8Array(),'data.working.bin');}
 status.textContent='Decrypted locally. Database originals remain encrypted.';
}catch(e){el('pw').value='';result.replaceChildren();status.textContent='Decryption or integrity check failed: '+e.message;}};
