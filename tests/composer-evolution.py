"""Shipped DynaForm components, actual composer UI and pre-existing answers in a disposable site."""
from pathlib import Path
import hashlib, json, os, secrets, shutil, signal, socket, subprocess, tempfile, time
LAB=Path(__file__).resolve().parent
APP=Path(os.environ.get('U5_AUDIT_APPLICATION',LAB.parent)).resolve()
PHP=['php','-d','opcache.enable=0','-d','mysqli.default_port='+os.environ['U5CMS_TEST_PORT']]
os.environ['U5CMS_FIXTURE_PASSWORD']=secrets.token_urlsafe(36)
components={
 'df!library':'df-library.txt','df!edit':'df-edit.txt','df!form':'df-form.txt',
 'df!room!edit':'df-room-edit.txt','df!room!design':'df-room-design.txt',
 'df!room!inc':'df-room-inc.txt','df!room!rdr':'df-room-rdr.txt','df!room!pub':'df-room-pub.txt'}
with tempfile.TemporaryDirectory(prefix='u5-composer-evolution-') as temp:
 work=Path(temp);site=work/'site'
 shutil.copytree(APP,site,ignore=shutil.ignore_patterns('.git','tests'))
 factory=LAB/'rename-web-fixture.php'
 fixture=json.loads(subprocess.check_output(PHP+[str(factory),str(site)],cwd=site,text=True))
 try:
  with (site/'config.php').open('a',encoding='latin1') as f:
   f.write("\n$usesessioninsteadofbasicauth='no';\n$checksaveversionconflictinfrontendforms='all';\n$executephp='onallpages';\n$mfwhereclause='status=1';\n")
  pages={}
  for name,file in components.items():
   raw=(LAB.parent/'docs/dynaform/example'/file).read_bytes()
   pages[name]={'source':raw.decode('utf8'),'sha256':hashlib.sha256(raw).hexdigest(),
    'reader':name in ('df!room!rdr','df!room!pub','df!room!inc')}
  setup=work/'setup.php'
  setup.write_text("""<?php
$_SERVER['HTTP_HOST']='localhost';$_SERVER['REQUEST_URI']='/';require 'connect.inc.php';
if(!mysql_query("UPDATE languages SET lan1na='de',lan2na='fr',lan3na='en',lan4na='it',lan5na='rm'"))throw new RuntimeException(mysql_error());
foreach(json_decode($argv[1],true) as $name=>$page){
 $logins=$page['reader']?'?bob:'.getenv('U5CMS_FIXTURE_PASSWORD').';?clara:'.getenv('U5CMS_FIXTURE_PASSWORD').';':'?';
 $name=mysql_real_escape_string($name);$source=mysql_real_escape_string($page['source']);$logins=mysql_real_escape_string($logins);
 if(!mysql_query("INSERT INTO resources(name,typ,title_1,content_1,content_2,content_3,logins,lastmut) VALUES('$name','p','$name','$source','','','$logins',1)"))throw new RuntimeException(mysql_error());
}
$r=mysql_query("SELECT COUNT(*) AS n FROM accounts WHERE email IN ('bob','clara')");$a=mysql_fetch_assoc($r);
if((int)$a['n']!==0)throw new RuntimeException('Reader identity unexpectedly has backend access');
echo "prepared";
""",encoding='utf8')
  assert subprocess.check_output(PHP+[str(setup),json.dumps(pages)],cwd=site,text=True)=='prepared'
  snapshot=work/'snapshot.php'
  snapshot.write_text("""<?php
$_SERVER['HTTP_HOST']='localhost';$_SERVER['REQUEST_URI']='/';require 'connect.inc.php';
if(($argv[1]??'')==='reset')if(!mysql_query("DELETE FROM formdata WHERE formname IN ('df!room!edit','df!room!rdr')"))throw new RuntimeException(mysql_error());
$r=mysql_query("SELECT * FROM formdata WHERE formname IN ('df!room!edit','df!room!rdr') ORDER BY id");$out=array();
while($row=mysql_fetch_assoc($r)){
 $raw=array();foreach($row as $key=>$value)$raw[$key]=is_null($value)?null:bin2hex((string)$value);
 $out[]=array('id'=>$row['id'],'formname'=>$row['formname'],'status'=>$row['status'],'author'=>$row['authuser'],
  'time'=>$row['time'],'head'=>bin2hex($row['headcsv']),'data'=>bin2hex($row['datacsv']),'raw'=>hash('sha256',serialize($raw)));
}
echo json_encode($out);
""",encoding='ascii')
  with socket.socket() as probe:probe.bind(('127.0.0.1',0));port=probe.getsockname()[1]
  router=work/'router.php';router.write_text("<?php $_SERVER['HTTPS']='on';return false;\n")
  log=(work/'php.log').open('wb')
  server=subprocess.Popen(PHP+['-S','127.0.0.1:'+str(port),'-t',str(site),str(router)],cwd=site,stdout=log,stderr=log,start_new_session=True)
  try:
   for _ in range(100):
    try:
     with socket.create_connection(('127.0.0.1',port),timeout=1):break
    except OSError:time.sleep(.05)
   print('DYNAFORM_COMPONENTS '+json.dumps({k:v['sha256'] for k,v in pages.items()}),flush=True)
   env=dict(os.environ,U5_COMPOSER_SITE=str(site),U5_COMPOSER_SNAPSHOT=str(snapshot),U5_COMPOSER_ORIGIN='http://127.0.0.1:'+str(port))
   subprocess.run(['node',str(LAB/'composer-evolution.cjs')],env=env,check=True)
  finally:
   os.killpg(server.pid,signal.SIGTERM);server.wait(timeout=10);log.close()
   text=(work/'php.log').read_text(errors='replace')
   fatals=[line for line in text.splitlines() if 'PHP Fatal error' in line or 'PHP Parse error' in line]
   assert not fatals,fatals
 finally:
  subprocess.run(PHP+[str(factory),'cleanup',fixture['database']],check=True)
