"""Measure the actual authenticated form backend; candidate and original are compared in a disposable copy."""
from pathlib import Path
import hashlib, base64, http.client, json, mmap, os, re, secrets, shutil, socket, subprocess, tempfile, time
lab=Path(__file__).resolve().parent
app=Path(os.environ['U5_AUDIT_APPLICATION'])
php=['php','-d','mysqli.default_port='+os.environ['U5CMS_TEST_PORT'],'-d','opcache.enable=0']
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
$s=$c->prepare("INSERT INTO formdata(id,formname,headcsv,datacsv,status,time,lastmut,authuser,notes,ip) VALUES(?,'auditlarge',?,?,1,1700000000,1700000000,'auditadmin','','127.0.0.1')");
$head="·title;·empty;·payload;";
for($i=0;$i<(int)$argv[2];$i++){
 $data="·Genève ".$i.";·;·".str_repeat('x',81920)."U5ENDROW".str_pad((string)$i,4,'0',STR_PAD_LEFT).";";
 $id=1000000+$i;$s->bind_param('iss',$id,$head,$data);if(!$s->execute())throw new RuntimeException($s->error);
}
echo json_encode(['rows'=>(int)$argv[2],'data_bytes'=>$c->query("SELECT SUM(OCTET_LENGTH(datacsv)) b FROM formdata WHERE formname='auditlarge'")->fetch_assoc()['b']]);
""",encoding='utf8')
 router=w/'router.php';router.write_text("<?php $_SERVER['HTTPS']='on';return false;\n")
 results=[]
 candidate=(site/'u5admin/formdata2.php').read_bytes()
 original=Path(os.environ['U5_AUDIT_ORIGINAL_FILE']).read_bytes()
 tables={}
 try:
  for variant,source in [('original',original),('candidate',candidate)]:
   (site/'u5admin/formdata2.php').write_bytes(source)
   for limit in ['192M','512M']:
    for rows in [0,32,320,832]:
     seeded=json.loads(subprocess.check_output(php+[str(seed),str(site),str(rows)],text=True))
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
       con.request('GET','/u5admin/formdata2.php?n=auditlarge&s=1&f=',headers={'Authorization':'Basic '+auth,'Cookie':'fdtrunc=off; fdorder=no; fdbool=or'})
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
        found=len(list(re.finditer(b'U5ENDROW[0-9]{4}',data)));complete=data[-1000:].rstrip().endswith(b'</html>')
      else:found=0;complete=False
     fatal=[l for l in logs.splitlines() if 'Allowed memory size' in l]
     result={'variant':variant,'revision':os.environ['U5_AUDIT_REVISION'],'limit':limit,'requested':rows,'seed':seeded,'http':status,'body_bytes':body.stat().st_size,'markers':found,'complete':complete,'memory_fatals':fatal}
     results.append(result);print('FORMDATA_LIST_PROBE '+json.dumps(result),flush=True)
     if variant=='candidate' or rows<=32:assert status==200 and complete and found==rows and not fatal,result
     if complete:
      raw=body.read_bytes();start=raw.index(b'<table><tr onclick="cedit');end=raw.index(b'</table>',start)+len(b'</table>')
      tables[(variant,limit,rows)]=hashlib.sha256(raw[start:end]).hexdigest()
  for rows in [0,32,320,832]:
   expected=tables[('original','512M',rows)]
   for limit in ['192M','512M']:assert tables[('candidate',limit,rows)]==expected,(limit,rows,tables,expected)
  print('FORMDATA_TABLE_BYTE_PARITY '+json.dumps({'sizes':[0,32,320,832],'comparisons':8}))
  print('FORMDATA_LIST_DIAGNOSIS_COMPLETE '+json.dumps({'probes':len(results),'incomplete':sum(not r['complete'] for r in results)}))
 finally:subprocess.run(php+[str(helper),'cleanup',fixture['database']],check=True)
