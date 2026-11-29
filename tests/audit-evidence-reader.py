import base64,csv,hashlib,hmac,io,json,os,subprocess,tempfile
from pathlib import Path
root=Path(os.environ['U5_AUDIT_APPLICATION'])
new='current-synthetic-key-'*3;old='previous-synthetic-key-'*3;other='unrelated-synthetic-key-'*3

def canonical(x):return json.dumps(x,ensure_ascii=True,separators=(',',':')).replace('/','\\/')
def envelope(r,k):return canonical({'format':'u5-form-1','record':r,'mac':hmac.new(k.encode(),b'u5-form-1\0'+canonical(r).encode(),hashlib.sha256).hexdigest()})
cases=[]
def add(label,e,key,keys,row,status,summary=None):
 cases.append(dict(label=label,envelope=e,key=key,keys=keys,row=row,status=status,summary=summary or status))
for n in range(24):
 email=['sender@example.org','+tag@example.org',"o\u0027hara@example.org"][n%3]
 name=['caseform','form-café','form-été'][n%3]+str(n)
 record={'id':hashlib.sha256(str(n).encode()).hexdigest()[:32],'utc':'2026-11-29T00:00:00Z','form':name,'account_key':email.lower(),'identity':{'archive_id':str(n),'saml_email':email,'login_email':email,'form_email':email,'comparison':'match','xml_sha256':hashlib.sha256(b'fixture').hexdigest()},'head_b64':base64.b64encode(b'message;').decode(),'data_b64':base64.b64encode(('value-'+str(n)).encode()).decode(),'destinations':{'owner':'owner@example.org'}}
 row={'formname':name,'authuser':email.lower()}
 e=envelope(record,old)
 add(f'{n}/old-with-current',e,old,[],row,'verified')
 add(f'{n}/rotation-retains-old',e,new,[old],row,'verified')
 add(f'{n}/rotation-removes-old',e,new,[],row,'unverified')
 add(f'{n}/wrong-key',e,other,[],row,'unverified')
 add(f'{n}/short-extra-key',e,new,['short',old],row,'verified')
 add(f'{n}/missing-current-key',e,None,[old],row,'unverified')
 add(f'{n}/short-current-key',e,'short',[old],row,'unverified')
 add(f'{n}/new-signature',envelope(record,new),new,[old],row,'verified')
 add(f'{n}/wrong-form',e,old,[],dict(row,formname='another'), 'verified','unverified')
 add(f'{n}/wrong-account',e,old,[],dict(row,authuser='another@example.org'),'verified','unverified')
 for field in ['id','utc','form','account_key','head_b64','data_b64','identity','destinations']:
  obj=json.loads(e);obj['record'][field]='altered';add(f'{n}/tamper-{field}',canonical(obj),old,[],row,'unverified')
 for pos in range(64):
  obj=json.loads(e);m=obj['mac'];obj['mac']=m[:pos]+('0' if m[pos]!='0' else '1')+m[pos+1:];add(f'{n}/mac-{pos}',canonical(obj),old,[],row,'unverified')
 for i,bad in enumerate(['{','[]','null','{}','{"format":"other"}',e[:-1]]):add(f'{n}/malformed-{i}',bad,old,[],row,'unverified')
 for val in [None,'']:add(f'{n}/legacy-{val}',val,new,[],row,'unrecorded')
worker=r'''<?php
require $argv[1].'/form-evidence.inc.php';
foreach(json_decode(file_get_contents($argv[2]),true) as $case){
 $GLOBALS['formSenderEvidenceSigningKey']=$case['key'];$GLOBALS['formSenderEvidenceVerificationKeys']=$case['keys'];
 $row=$case['row'];$row['sender_evidence_json']=$case['envelope'];
 $read=u5EvidenceRead($case['envelope']);
 $csv=u5EvidenceSummary($row,true);
 foreach(['formname','authuser'] as $k)$row[$k]=mb_convert_encoding($row[$k],'Windows-1252','UTF-8');
 $html=u5EvidenceSummary($row,false);
 echo json_encode(['label'=>$case['label'],'read'=>$read['status'],'csv'=>$csv,'html'=>$html],JSON_THROW_ON_ERROR)."\n";
}
'''
with tempfile.TemporaryDirectory() as tmp:
 p=Path(tmp);(p/'worker.php').write_text(worker);(p/'cases.json').write_text(json.dumps(cases))
 run=subprocess.run(['php',str(p/'worker.php'),str(root),str(p/'cases.json')],capture_output=True)
 assert run.returncode==0,run.stderr[-2000:]
 results=[json.loads(x) for x in run.stdout.splitlines()]
 assert len(results)==len(cases),(len(results),len(cases))
 for c,r in zip(cases,results):
  assert r['label']==c['label'] and r['read']==c['status'],(c['label'],r)
  cells=next(csv.reader(io.StringIO(r['csv']),delimiter=';'))
  assert cells[0]==c['summary'] and len(cells)==8,(c['label'],cells)
  assert r['html'].split(';')[0]==c['summary'],(c['label'],r['html'])
  if c['summary']=='verified':
   record=json.loads(c['envelope'])['record'];i=record['identity'];expected=['verified',record['id'],i['saml_email'],i['form_email'],i['comparison'],i['archive_id'],i['xml_sha256'],'']
   expected=[("'"+x if x and x[0] in '=+@-' else x) for x in expected]
   assert cells==expected,(c['label'],cells,expected)
   assert '<script' not in r['html']
  else: assert cells[1:]==['']*7,(c['label'],cells)
 print('READ_AUDIT '+json.dumps({'revision':os.environ['U5_AUDIT_REVISION'],'cases':len(cases),'verified':sum(c['status']=='verified' for c in cases),'unrecorded':sum(c['status']=='unrecorded' for c in cases),'all_oracles_passed':True}),flush=True)
