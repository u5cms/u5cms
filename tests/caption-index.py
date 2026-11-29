"""Actual shipped caption forms must not erase fields absent from their POST."""
from pathlib import Path
from html.parser import HTMLParser
import base64,json,os,secrets,shutil,socket,subprocess,tempfile,time,urllib.request,urllib.parse
LAB=Path(__file__).resolve().parent
APP=Path(os.environ['U5_AUDIT_APPLICATION'])
PHP=['php','-d','mysqli.default_port='+os.environ['U5CMS_TEST_PORT'],'-d','opcache.enable=0']
os.environ['U5CMS_FIXTURE_PASSWORD']=secrets.token_urlsafe(36)
class Form(HTMLParser):
 def __init__(self,html):
  super().__init__();self.active=False;self.current=None;self.fields={};self.action=None;self.feed(html)
 def handle_starttag(self,t,a):
  a=dict(a)
  if t=='form':self.active=a.get('name')=='form1';self.action=a.get('action') if self.active else self.action
  if not self.active or not a.get('name') or 'disabled' in a:return
  if t=='input' and a.get('type','text') not in ('submit','button'):self.fields[a['name']]=a.get('value','')
  if t=='textarea':self.current=a['name'];self.fields[self.current]=''
 def handle_data(self,t):
  if self.current:self.fields[self.current]+=t
 def handle_endtag(self,t):
  if t=='textarea':self.current=None
  if t=='form':self.active=False
with tempfile.TemporaryDirectory(prefix='u5-caption-preserve-') as temp:
 work=Path(temp);site=work/'site';shutil.copytree(APP,site,ignore=shutil.ignore_patterns('.git','tests'))
 factory=LAB/'rename-web-fixture.php'
 fixture=json.loads(subprocess.check_output(PHP+[str(factory),str(site)],text=True))
 helper=work/'query.php';helper.write_text("""<?php $_SERVER['HTTP_HOST']='localhost';$_SERVER['REQUEST_URI']='/';require 'connect.inc.php';mysql_query('SET NAMES utf8mb4');$r=mysql_query($argv[1]);if(!$r)throw new RuntimeException(mysql_error());$a=array();if($r!==true)while($v=mysql_fetch_assoc($r))$a[]=$v;echo json_encode($a);""")
 def sql(q):return json.loads(subprocess.check_output(PHP+[str(helper),q],cwd=site,text=True))
 with (site/'config.php').open('a') as f:f.write("\n$usesessioninsteadofbasicauth='no';$checksaveversionconflictinbackend='all';$excludedobjecttypesinsearchresults='';\n")
 with socket.socket() as s:s.bind(('127.0.0.1',0));port=s.getsockname()[1]
 router=work/'router.php';router.write_text("<?php $_SERVER['HTTPS']='on';return false;")
 log=(work/'php.log').open('wb')
 server=subprocess.Popen(PHP+['-S','127.0.0.1:'+str(port),'-t',str(site),str(router)],cwd=site,stdout=log,stderr=log)
 origin='http://127.0.0.1:'+str(port);headers={'Authorization':'Basic '+base64.b64encode(('auditadmin:'+os.environ['U5CMS_FIXTURE_PASSWORD']).encode()).decode()}
 def req(path,fields=None):
  data=urllib.parse.urlencode(fields,encoding='cp1252',errors='xmlcharrefreplace').encode() if fields is not None else None
  with urllib.request.urlopen(urllib.request.Request(urllib.parse.urljoin(origin,path),data=data,headers=headers),timeout=20) as r:return r.status,r.read().decode('cp1252')
 try:
  for _ in range(100):
   try:
    with socket.create_connection(('127.0.0.1',port),timeout=.2):break
   except OSError:time.sleep(.03)
  for editor in ('meta','metai'):
   for engine in ('chromium','firefox'):
    name='caption'+editor+engine
    sql("INSERT INTO resources(name,typ,deleted,lastmut,logins,content_1) VALUES('source"+name+"','p',0,100,'','["+name+"]')")
    sql("INSERT INTO resources(name,typ,deleted,lastmut,logins,key_1,key_2,key_3,key_4,key_5,content_1,title_1,desc_1,content_2,title_2,desc_2) VALUES('"+name+"','a',0,100,'','old-key','',NULL,'Müller','clé','obsoletecaptiontoken','old alt','old desc','','','')")
  env=dict(os.environ,U5_CAPTION_SITE=str(site),U5_CAPTION_QUERY=str(helper),U5_CAPTION_ORIGIN=origin)
  subprocess.run(['node',str(LAB/'caption-index.cjs')],env=env,check=True)
  text=(work/'php.log').read_text(errors='replace');assert 'PHP Fatal error' not in text and 'PHP Parse error' not in text,text[-2000:]
 finally:
  server.terminate();server.wait(timeout=10);log.close()
  subprocess.run(PHP+[str(factory),'cleanup',fixture['database']],check=True)
