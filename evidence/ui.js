import {b64,unb64,createKeys,unlock,decryptRow} from './crypto.mjs';
const api=new URL('./api.php',import.meta.url),params=new URLSearchParams(location.search),form=params.get('n')||'';
if(form){await main();}
async function get(query){const u=new URL(api);for(const [k,v]of Object.entries(query))u.searchParams.set(k,v);const r=await fetch(u,{credentials:'same-origin',cache:'no-store'});if(!r.ok)throw Error('Encryption service unavailable');const x=await r.json();if(x.error)throw Error(x.error);return x;}
function node(tag,text,parent){const e=document.createElement(tag);if(text!==undefined)e.textContent=text;if(parent)parent.append(e);return e;}
const decoder=new TextDecoder('windows-1252'),decode=bytes=>bytes===null?'':decoder.decode(bytes);
function display(s){s=s.replaceAll(',.',';');if(s.startsWith('·')&&s.endsWith('·'))s=s.slice(1,-1);return s.replace(/&#(x[0-9a-f]+|[0-9]+);|&(amp|quot|apos|lt|gt);/gi,(m,n,t)=>{if(t)return {amp:'&',quot:'"',apos:"'",lt:'<',gt:'>'}[t.toLowerCase()];const x=n[0].toLowerCase()==='x'?parseInt(n.slice(1),16):Number(n);return x>0&&x<=0x10ffff?String.fromCodePoint(x):m;});}
function values(raw){const p=decode(raw).split(';');if(p.at(-1)==='')p.pop();return p.map(display);}
async function main(){
 const box=node('section');box.id='formdata-encryption';box.style.cssText='font:13px Segoe UI,Arial,sans-serif;margin:10px 0;padding:10px;border:1px solid #aaa;background:#f5f5f5;box-sizing:border-box;width:100%;max-width:none';
 document.body.prepend(box);node('strong','Encrypted form data',box);
 const info=node('p','Decryption takes place in this browser. Select how old the messages may be. The database stays encrypted. After decryption, Excel (CSV) downloads the visible table with the current filters, status and notes.',box);
 const label=node('label','Message age: ',box),age=node('select',undefined,label);
 for(const [v,t]of [['7','Last 7 days'],['30','Last 30 days'],['60','Last 2 months'],['0','All messages'],['custom','Custom days']]){const o=node('option',t,age);o.value=v;}age.value='30';
 const days=node('input',undefined,box);days.type='number';days.min='1';days.max='36500';days.value='90';days.hidden=true;days.setAttribute('aria-label','Maximum message age in days');age.addEventListener('change',()=>{days.hidden=age.value!=='custom';});
 const pass=node('input',undefined,box);pass.type='password';pass.autocomplete='off';pass.placeholder='Decryption password';pass.setAttribute('aria-label','Decryption password');pass.style.margin='0 8px';
 const go=node('button','Decrypt',box);go.type='button';
 const status=node('p','',box);status.setAttribute('role','status');const details=node('div',undefined,box);
 let ready,plain=new Map(),rows=[],allRows=[];
 function nativeRow(id){return document.getElementById('i'+id)?.closest('tr');}
 function cells(row,data){const tr=nativeRow(row.id);if(!tr)return;const td=[...tr.cells],offset=ready?.proof?11:4;
  if(!data){if(td[3])td[3].textContent='Encrypted';for(let i=offset;i<td.length-2;i++)td[i].textContent=i===offset?'Encrypted':'—';if(td.at(-1))td.at(-1).textContent='Encrypted';if(ready?.proof&&td[4])td[4].textContent=row.evidence_encrypted?'Encrypted original retained':'Unrecorded (historical)';return;}
  if(td[3])td[3].textContent=display(decode(data.authuser));const val=values(data.datacsv);for(let i=0;i<val.length&&offset+i<td.length-2;i++)td[offset+i].textContent=val[i];if(td.at(-1))td.at(-1).textContent=decode(data.ip);
  if(ready?.proof&&data.sender_evidence_json){const ev=JSON.parse(new TextDecoder().decode(data.sender_evidence_json)),r=ev.record,i=r?.identity;if(r&&i){const a=['Original retained',r.id,i.saml_email,i.form_email||'',i.comparison,i.archive_id,i.xml_sha256];a.forEach((v,k)=>{if(td[4+k])td[4+k].textContent=v;});}}
 }
 function show(row){details.replaceChildren();const data=plain.get(row.id);node('h3','Message '+row.id,details);if(!data){node('p','Select a message age and decrypt to read this record.',details);return;}
  const table=node('table',undefined,details),heads=values(unb64(row.head_b64)),val=values(data.datacsv);
  heads.forEach((h,i)=>{const tr=node('tr',undefined,table);node('th',h,tr);node('td',val[i]||'',tr).style.whiteSpace='pre-wrap';});
  if(data.sender_evidence_json){node('p','The exact original sender evidence has been retained. The archive includes its SAML original and mail journal; independent verification uses the separately retained evidence key.',details);const dl=node('button','Download original evidence',details);dl.type='button';dl.onclick=()=>download(data.sender_evidence_json,'message-'+row.id+'-evidence.original.json','application/json');}
  const raw=node('button','Download original form bytes',details);raw.type='button';raw.onclick=()=>download(data.datacsv??new Uint8Array(),'message-'+row.id+'-data.original.bin','application/octet-stream');
 }
 function bind(row){const tr=nativeRow(row.id);if(!tr||tr.dataset.fdpBound||!row.encrypted)return;tr.dataset.fdpBound='1';cells(row,null);
  const a=document.getElementById('i'+row.id);if(row.encrypted&&a){a.href='#formdata-encryption';a.title='Read encrypted message';a.addEventListener('click',e=>{e.preventDefault();e.stopPropagation();show(row);});tr.addEventListener('click',e=>{if(e.altKey){e.preventDefault();e.stopImmediatePropagation();show(row);}},true);}
 }
 node('style', '.fdenc-filtered, .fdenc-outside-period {display:none !important;} #formdata-encryption > [role="status"]:empty {margin:0;}', box);
 let exportReady = false;
 function visible(element) {
  if (!element.getClientRects().length) return false;
  if (element.checkVisibility) {
   return element.checkVisibility({visibilityProperty:true, opacityProperty:true});
  }
  return getComputedStyle(element).visibility === 'visible';
 }
 function cellText(cell) {
  const control = Array.from(cell.querySelectorAll('select, textarea, input')).find(visible);
  if (control instanceof HTMLSelectElement) {
   return Array.from(control.selectedOptions, option => option.label).join(', ');
  }
  return control ? control.value : cell.innerText;
 }
 const filter = document.getElementById('filt');
 let localFilterActive = false;
 function applyFilter() {
  const terms = filter.value.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);
  const useAnd = document.cookie.split(';').some(value => value.trim() === 'fdbool=and');
  const tableRows = Array.from(plain.keys(), nativeRow).filter(Boolean);
  for (const row of tableRows) row.classList.remove('fdenc-filtered');
  if (!terms.length) return;
  const hidden = tableRows.filter(row => {
   if (!visible(row)) return false;
   const text = Array.from(row.cells).filter(visible).map(cellText).join(' ').toLocaleLowerCase();
   const matches = term => term.startsWith('-') ? !text.includes(term.slice(1)) : text.includes(term);
   return !(useAnd ? terms.every(matches) : terms.some(matches));
  });
  for (const row of hidden) row.classList.add('fdenc-filtered');
 }
 function activateFilter() {
  if (!localFilterActive) {
   // Formdata's inline Enter, set, unset and double-click handlers call these functions.
   window.senden = applyFilter;
   window.unset = () => { filter.value = ''; applyFilter(); };
   window.handleKeyPress = event => {
    if (event.key === 'Enter' || event.keyCode === 13) {
     event.preventDefault();
     applyFilter();
    }
   };
   filter.addEventListener('input', applyFilter);
   const mass = document.forms.namedItem('mass');
   if (mass) mass.addEventListener('submit', event => {
    const ids = Array.from(plain.keys()).filter(id => {
     const row = nativeRow(id);
     return row && visible(row);
    });
    if (ids.length) mass.elements.namedItem('rowaid').value = ids.join(',');
    else { event.preventDefault(); event.stopImmediatePropagation(); }
   }, true);
   localFilterActive = true;
  }
  applyFilter();
 }
 function quote(value) {
  const safe = /^[\x00-\x20]*[=+@-]/.test(value) ? "'" + value : value;
  return '"' + safe.replaceAll('"', '""') + '"';
 }
 function exportVisible(event) {
  event.preventDefault();
  if (!exportReady) {
   status.textContent = 'Decrypt the messages before exporting this view.';
   if (!go.disabled) pass.focus();
   return;
  }
  const lines = [];
  let count = 0;
  const tables = new Set(Array.from(document.querySelectorAll('tr a[id^="i"]'))
   .filter(link => /^i\d+$/.test(link.id)).map(link => link.closest('table')));
  for (const table of tables) {
   let heading, previousHeading;
   for (const row of table.rows) {
    const id = row.querySelector('a[id^="i"]')?.id;
    if (!/^i\d+$/.test(id || '')) {
     if (row.cells.length > 1) heading = row;
     continue;
    }
    if (!visible(row) || !plain.has(Number(id.slice(1)))) continue;
    if (!heading || !visible(heading) || heading.cells.length !== row.cells.length) {
     status.textContent = 'Export stopped because the visible column headings could not be matched.';
     return;
    }
    const columns = Array.from(heading.cells).filter(visible);
    const header = columns.map(cell => quote(cellText(cell))).join(';');
    if (header !== previousHeading) lines.push(header);
    previousHeading = header;
    lines.push(columns.map(cell => {
     const field = row.cells[cell.cellIndex];
     return quote(visible(field) ? cellText(field) : '');
    }).join(';'));
    count++;
   }
  }
  if (!count) {
   status.textContent = 'No decrypted messages match this view.';
   return;
  }
  download(new TextEncoder().encode('\ufeff' + lines.join('\r\n')), form+'-decrypted.csv', 'text/csv;charset=utf-8');
  status.textContent = count+' messages exported from this view.';
 }
 const oldLinks = Array.from(document.querySelectorAll('a[href]')).filter(link => {
  const url = new URL(link.href, document.baseURI);
  return url.origin === location.origin && url.pathname.endsWith('/formdata2csv.php');
 });
 if (oldLinks.length) {
  const link = node('a', oldLinks[0].textContent);
  link.href = '#formdata-encryption';
  link.title = 'Export the visible decrypted table';
  link.addEventListener('click', exportVisible);
  oldLinks[0].replaceWith(link);
  oldLinks.slice(1).forEach(old => old.remove());
 }
 async function load(day){let out=[],after=0;do{const p=await get({action:'records',form:b64(new TextEncoder().encode(form)),days:day,after});out.push(...p.rows);after=p.next;}while(after!==null);return out;}
 try{ready=await get({action:'keys'});if(!ready.initialized){
   go.textContent='Initialize encryption';status.textContent='Encryption is prepared. Initialize the key with the agreed secret before the cron can encrypt records.';
   const again=node('input',undefined,box);again.type='password';again.autocomplete='off';again.placeholder='Repeat decryption password';again.setAttribute('aria-label','Repeat decryption password');
   go.addEventListener('click',async()=>{go.disabled=true;try{
    if(pass.value.length<16||pass.value!==again.value)throw Error('Enter the agreed secret twice, exactly');
    const bundle=await createKeys(pass.value),privateKey=await unlock(bundle,pass.value),publicKey=await crypto.subtle.importKey('spki',unb64(bundle.pub),{name:'RSA-OAEP',hash:'SHA-256'},false,['encrypt']);
    const probe=crypto.getRandomValues(new Uint8Array(32)),ct=await crypto.subtle.encrypt({name:'RSA-OAEP'},publicKey,probe),back=new Uint8Array(await crypto.subtle.decrypt({name:'RSA-OAEP'},privateKey,ct));if(b64(probe)!==b64(back))throw Error('Key round-trip failed');
    pass.value='';again.value='';const endpoint=new URL(api);endpoint.searchParams.set('action','initialize');const response=await fetch(endpoint,{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-FDENC-CSRF':ready.csrf},body:JSON.stringify(bundle)});const result=await response.json();if(!response.ok||!result.initialized)throw Error(result.error||'Initialization failed');
    download(new TextEncoder().encode(JSON.stringify(bundle,null,2)),'formdata-encryption-wrapped-keys.json','application/json');status.textContent='Key initialized and tested. Keep the downloaded encrypted key backup. Reload to decrypt records.';go.textContent='Initialized';
   }catch(e){pass.value='';again.value='';status.textContent=e.message;go.disabled=false;}});return;
  }
   rows=await load(0);allRows=rows;rows.forEach(bind);}
 catch(e){status.textContent=e.message;go.disabled=true;return;}
 go.addEventListener('click',async()=>{go.disabled=true;exportReady=false;details.replaceChildren();try{
  if (!filter) throw Error('Formdata filter field is missing');
  const key=await unlock(ready.keys,pass.value);pass.value='';const selected=age.value==='custom'?Number(days.value):Number(age.value);if(!Number.isInteger(selected)||selected<0||selected>36500)throw Error('Invalid message age');
  rows=await load(selected);const next=new Map();let encrypted=0;
  for(const r of rows){let data;if(r.encrypted){data=await decryptRow(r,key,ready.keys.kid);encrypted++;
    if(r.proof&&data.sender_evidence_json){const digest=Array.from(new Uint8Array(await crypto.subtle.digest('SHA-256',data.sender_evidence_json)),b=>b.toString(16).padStart(2,'0')).join('');if(digest!==r.proof.original_sha256)throw Error('Original proof checksum differs');}
   }else{data={};for(const f of ['datacsv','ip','authuser'])data[f]=r[f+'_b64']===null?null:unb64(r[f+'_b64']);}next.set(r.id,data);}
  /* Replace the previous window only after every selected record authenticated. */
  for(const r of allRows){if(r.encrypted)cells(r,null);const tr=nativeRow(r.id);if(tr){tr.classList.remove('fdenc-filtered');tr.classList.toggle('fdenc-outside-period',!next.has(r.id));}}plain=next;for(const r of rows){bind(r);cells(r,plain.get(r.id));}
  status.textContent=encrypted+' records decrypted in this browser. '+rows.length+' records in the selected age range, including all statuses.';
  exportReady = true;
  activateFilter();
 }catch(e){pass.value='';status.textContent='Decryption failed: wrong password or damaged data. '+e.message;}finally{go.disabled=false;}});
 pass.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();go.click();}});
 window.addEventListener('pagehide',()=>{exportReady=false;plain.clear();pass.value='';});
}
function download(bytes,name,type){const url=URL.createObjectURL(new Blob([bytes],{type})),a=document.createElement('a');a.href=url;a.download=name;a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);}
