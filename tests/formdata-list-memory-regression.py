"""Measure the actual authenticated form backend; candidate and original are compared in a disposable copy."""
from pathlib import Path
import hashlib, base64, http.client, itertools, urllib.parse, json, mmap, os, re, secrets, shutil, socket, subprocess, tempfile, time
lab=Path(__file__).resolve().parent
app=Path(os.environ.get('U5_AUDIT_APPLICATION',str(lab.parent)))
php=[os.environ.get('U5_TEST_PHP','php'),'-d','mysqli.default_port='+os.environ['U5CMS_TEST_PORT'],'-d','opcache.enable=0']
os.environ['U5CMS_FIXTURE_PASSWORD']=secrets.token_urlsafe(36)
with tempfile.TemporaryDirectory(prefix='u5-list-memory-') as tmp:
 w=Path(tmp);site=w/'site';shutil.copytree(app,site,ignore=shutil.ignore_patterns('.git','tests'))
 helper=lab/'rename-web-fixture.php'
 fixture=json.loads(subprocess.check_output(php+[str(helper),str(site)],cwd=site,text=True))
 with (site/'config.php').open('a') as c:c.write("\n$usesessioninsteadofbasicauth='no';\n")
 seed=w/'seed.php'
 seed.write_text("""<?php
$_SERVER['HTTP_HOST']='localhost';$_SERVER['REQUEST_URI']='/';require $argv[1].'/config.php';
$c=new mysqli($host,$username,$password,$db);$c->set_charset('utf8mb4');
$c->query("DELETE FROM formdata WHERE formname='auditlarge'");
$s=$c->prepare("INSERT INTO formdata(id,formname,headcsv,datacsv,status,time,lastmut,authuser,notes,ip) VALUES(?,'auditlarge',?,?,1,1700000000,1700000000,?,?,'127.0.0.1')");
$head="·title;·empty;·payload;";
for($i=0;$i<(int)$argv[2];$i++){
 $data="·Genève ".$i.";·;·".str_repeat('x',81920)."U5ENDROW".str_pad((string)$i,4,'0',STR_PAD_LEFT).";";
 $author='auditadmin';$notes='';
 if(($argv[3]??'')==='varied'){
  $head=($i%3===0)?"·oldtitle_mandatory;·empty;·payload;":"·title;·empty;·payload;";
  $values=["","Genève & O'Connor","Müller &#339,. 中文","https://example.invalid/fileversions/useruploads/report.pdf","<b>text</b> ,. &#38,.","line one\r\nline two\tend","duplicate@example.invalid",implode(' ',array_fill(0,32,'Genève'))];
  $data="·".$values[$i%count($values)].";·;·".$values[($i+3)%count($values)]."U5ENDROW".str_pad((string)$i,4,'0',STR_PAD_LEFT).";";
  $author=($i%4===0)?'':'auditadmin';$notes=$values[($i+5)%count($values)];
 }
 $id=1000000+$i;$s->bind_param('issss',$id,$head,$data,$author,$notes);if(!$s->execute())throw new RuntimeException($s->error);
}
echo json_encode(['rows'=>(int)$argv[2],'data_bytes'=>$c->query("SELECT SUM(OCTET_LENGTH(datacsv)) b FROM formdata WHERE formname='auditlarge'")->fetch_assoc()['b']]);
""",encoding='utf8')
 router=w/'router.php';router.write_text("<?php $_SERVER['HTTPS']='on';register_shutdown_function(function(){error_log('U5_LIST_PEAK '.memory_get_peak_usage(true));});return false;\n")
 results=[]
 candidate=(site/'u5admin/formdata2.php').read_bytes()
 original=Path(os.environ['U5_AUDIT_ORIGINAL_FILE']).read_bytes() if os.environ.get('U5_AUDIT_ORIGINAL_FILE') else None
 config=(site/'config.php').read_bytes()
 tables={}
 try:
  for variant,source in ([('original',original)] if original is not None else [])+[('candidate',candidate)]:
   (site/'u5admin/formdata2.php').write_bytes(source)
   cases=[('memory',limit,rows,1,'off','','no') for limit in (['192M','512M'] if original is not None else ['192M']) for rows in [0,32,320,832]]
   cases += [('varied','512M' if variant=='original' else '192M',24,n,t,f,e) for n,t,f,e in itertools.product([1,3],['on','off'],['','Gen'],['no','saml-archive-v1'])]
   for mode,limit,rows,noteslines,trunc,filt,evidence in cases:
    (site/'config.php').write_bytes(config+("\n$noteslines="+str(noteslines)+";\n$formSenderEvidenceRequired='"+evidence+"';\n").encode())
    seeded=json.loads(subprocess.check_output(php+[str(seed),str(site),str(rows),mode],text=True))
    with socket.socket() as s:s.bind(('127.0.0.1',0));port=s.getsockname()[1]
    logpath=w/('php-'+limit+'-'+str(rows)+'.log')
    with logpath.open('wb') as log:
     proc=subprocess.Popen(php+['-d','memory_limit='+limit,'-S','127.0.0.1:'+str(port),'-t',str(site),str(router)],cwd=site,stdout=log,stderr=log)
     try:
      for _ in range(100):
       try:
        with socket.create_connection(('127.0.0.1',port),timeout=.2):break
       except OSError:time.sleep(.03)
      body=w/'body.html'
      auth=base64.b64encode(('auditadmin:'+os.environ['U5CMS_FIXTURE_PASSWORD']).encode()).decode()
      con=http.client.HTTPConnection('127.0.0.1',port,timeout=120)
      con.request('GET','/u5admin/formdata2.php?n=auditlarge&s=1&f='+urllib.parse.quote(filt),headers={'Authorization':'Basic '+auth,'Cookie':'fdtrunc='+trunc+'; fdorder=no; fdbool=or'})
      response=con.getresponse();status=response.status
      with body.open('wb') as out:
       while True:
        b=response.read(65536)
        if not b:break
        out.write(b)
      con.close()
     finally:proc.terminate();proc.wait(timeout=10)
    logs=logpath.read_text(errors='replace')
    with body.open('rb') as f:
     if body.stat().st_size:
      with mmap.mmap(f.fileno(),0,access=mmap.ACCESS_READ) as data:
       marker_ids={int(m.group(1)) for m in re.finditer(b'U5ENDROW([0-9]{4})',data)};found=len(marker_ids);complete=data[-1000:].rstrip().endswith(b'</html>')
     else:found=0;complete=False
    fatal=[l for l in logs.splitlines() if 'Allowed memory size' in l]
    result={'mode':mode,'noteslines':noteslines,'truncate':trunc,'filter':filt,'evidence':evidence,'variant':variant,'revision':os.environ.get('U5_AUDIT_REVISION',os.environ.get('GITHUB_SHA','working-tree')),'limit':limit,'requested':rows,'seed':seeded,'http':status,'body_bytes':body.stat().st_size,'peak_bytes':[int(v) for v in re.findall(r'U5_LIST_PEAK ([0-9]+)',logs)],'markers':found,'complete':complete,'memory_fatals':fatal}
    results.append(result);print('FORMDATA_LIST_PROBE '+json.dumps(result),flush=True)
    if variant=='candidate' or rows<=32:assert status==200 and complete and (found==rows if mode=='memory' else (found==rows if not filt else found>0)) and not fatal,result
    if complete:
     raw=body.read_bytes();start=raw.index(b'<table><tr onclick="cedit');end=raw.index(b'</table>',start)+len(b'</table>')
     tables[(variant,mode,limit,rows,noteslines,trunc,filt,evidence)]=hashlib.sha256(raw[start:end]).hexdigest()
  if original is not None:
   for rows in [0,32,320,832]:
    expected=tables[('original','memory','512M',rows,1,'off','','no')]
    for limit in ['192M','512M']:assert tables[('candidate','memory',limit,rows,1,'off','','no')]==expected,(limit,rows,tables,expected)
   for n,t,f,e in itertools.product([1,3],['on','off'],['','Gen'],['no','saml-archive-v1']):
    assert tables[('original','varied','512M',24,n,t,f,e)]==tables[('candidate','varied','192M',24,n,t,f,e)],(n,t,f,e)
   print('FORMDATA_VARIED_BYTE_PARITY '+json.dumps({'comparisons':16,'rows_per_seed':24,'noteslines':[1,3],'truncate':['on','off'],'filters':['','Gen'],'evidence':['no','saml-archive-v1']}))
   print('FORMDATA_TABLE_BYTE_PARITY '+json.dumps({'sizes':[0,32,320,832],'comparisons':8}))
  print('FORMDATA_LIST_REGRESSION_COMPLETE '+json.dumps({'probes':len(results),'candidate_probes':sum(r['variant']=='candidate' for r in results),'baseline_incomplete':sum(r['variant']=='original' and not r['complete'] for r in results)}))
 finally:subprocess.run(php+[str(helper),'cleanup',fixture['database']],check=True)
