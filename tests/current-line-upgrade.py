"""Update populated standard/conference sites through exact maintained sources."""
from pathlib import Path
import base64,hashlib,http.client,importlib.util,json,os,secrets,shutil,socket,subprocess,tempfile,time,urllib.parse
REPO=Path(__file__).resolve().parents[1]
BASE=REPO/'tests'
output=Path(os.environ.get('RUNNER_TEMP',tempfile.gettempdir()))/'u5-current-line-results'
output.mkdir(parents=True,exist_ok=True)
env=dict(os.environ)
if not env.get('U5CMS_TEST_PORT'):raise RuntimeError('An explicit disposable database port is required')
env['U5CMS_FIXTURE_PASSWORD']=secrets.token_urlsafe(36)
PHP=[env.get('U5_TEST_PHP','php'),'-d','mysqli.default_port='+env['U5CMS_TEST_PORT'],'-d','display_errors=0']
results=[]
stages=[{'line': 'Stable20', 'sha': 'd09c87b8b2889f4c58eef9d0df4796c8bb7f8588', 'version': '12.10.20'}, {'line': 'V13', 'sha': '66e0e6deb4583e6e7a665afcb5eab508d9cdaea0', 'version': '13.0.0'}, {'line': 'V14', 'sha': '513a86609ef3144a918ee3bbbc3adf9555f876b4', 'version': '14.0.0'}, {'line': 'V15', 'sha': '874f7901b9a9f52329803696f9e33c3192248ba6', 'version': '15.0.0'}, {'line': 'V16', 'sha': '1be40b3c2e0ee8aefd277189bc42e3494d62dbcc', 'version': '16.0.0'}, {'line': 'V17', 'sha': 'c93830b369d3817afab9b2013409e23c1343c5e5', 'version': '17.0.0'}]

def wait_for(port,process):
 deadline=time.monotonic()+90
 while time.monotonic()<deadline:
  if process.poll() is not None:raise RuntimeError('Local test process exited before readiness')
  try:
   with socket.create_connection(('127.0.0.1',port),timeout=.1):return
  except OSError:time.sleep(.05)
 raise RuntimeError('Local test process did not become ready')

for seed in ['u5standard.sql','u5conference.sql']:
 print('CHAIN_BEGIN '+seed,flush=True)
 with tempfile.TemporaryDirectory(prefix='u5-current-chain-') as temporary:
  work=Path(temporary);site=work/'site';site.mkdir();archive=work/'source.tar'
  def overlay(stage,first=False):
   subprocess.run(['git','archive','--format=tar','--output='+str(archive),stage['sha']],cwd=REPO,check=True)
   command=['tar']+([] if first else ['--exclude=r','--exclude=config.php','--exclude=favicon.ico','--exclude=fileversions'])
   subprocess.run(command+['-xf',str(archive),'-C',str(site)],check=True)
   if not first:subprocess.run(['tar','-xf',str(archive),'-C',str(site),'r/runonce.php'],check=True)
  overlay(stages[0],True)
  # Existing public fixture, selecting the actual matching shipped seed.
  factory=work/'fixture.php'
  source=(REPO/'tests/rename-web-fixture.php').read_text()
  source=source.replace('dirname(__DIR__)',"'"+str(REPO)+"'").replace("'/u5standard.sql'","'/"+seed+"'")
  factory.write_text(source)
  fixture=json.loads(subprocess.check_output(PHP+[str(factory),str(site)],env=env,cwd=site,text=True))
  def sql(statement):
   code="require 'config.php';if(!preg_match('/^u5rename_web_[a-f0-9]+$/D',$db))exit(2);$c=new mysqli($host,$username,$password,$db);$c->set_charset('utf8mb4');$r=$c->query($argv[1]);if(!$r)throw new RuntimeException($c->error);echo json_encode($r===true?true:$r->fetch_all(MYSQLI_ASSOC));"
   return json.loads(subprocess.check_output(PHP+['-r',code,statement],env=env,cwd=site,text=True))
  with socket.socket() as probe:probe.bind(('127.0.0.1',0));port=probe.getsockname()[1]
  router=work/'router.php'
  router.write_text("<?php $_SERVER['HTTPS']='on';$p=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);$f=realpath(getenv('U5_CHAIN_SITE').$p);if(!$f){http_response_code(404);return;}if(is_dir($f))$f.='/index.php';if(substr($f,-4)==='.php'){chdir(dirname($f));require $f;return;}return false;")
  auth='Basic '+base64.b64encode(('auditadmin:'+env['U5CMS_FIXTURE_PASSWORD']).encode()).decode()
  def request(path,fields=None):
   conn=http.client.HTTPConnection('127.0.0.1',port,timeout=40)
   headers={'Authorization':auth};body=None
   if fields is not None:body=urllib.parse.urlencode(fields,encoding='cp1252',errors='xmlcharrefreplace');headers['Content-Type']='application/x-www-form-urlencoded'
   try:
    conn.request('POST' if fields is not None else 'GET',path,body,headers);res=conn.getresponse();return res.status,res.read().decode('cp1252',errors='replace')
   finally:conn.close()
  log=(work/'server.log').open('w')
  web=subprocess.Popen(PHP+['-S','127.0.0.1:'+str(port),'-t',str(site),str(router)],cwd=site,env=dict(env,U5_CHAIN_SITE=str(site)),stdout=log,stderr=log)
  try:
   wait_for(port,web)
   assert request('/u5admin/zr.php')[0]==200 and not (site/'r/runonce.php').exists()
   proof='[[Upgrade proof]]\n[h:]<p id="upgradeproof">upgradeneedle preserved content</p>[:h]'
   quote=lambda s:s.replace("'","''")
   sql("INSERT INTO resources(name,typ,deleted,hidden,lastmut,content_1,title_1,key_1) VALUES('upgradeproof','p',0,0,100,'"+quote(proof)+"','Upgrade proof','preserve-key')")
   sql("INSERT INTO resources_log(name,typ,deleted,lastmut,content_1) VALUES('upgradehistory','p',0,99,'Earlier preserved version')")
   for status in [1,6,7]:
    sql("INSERT INTO formdata(formname,headcsv,datacsv,time,ip,status,notes,lastmut,authuser,humantime) VALUES('upgradeform','·message;','·Müller & Co; content_d title_e key_f;',100,'127.0.0.1',"+str(status)+",'Reviewer A; retained note',100,'fixture@example.invalid','fixture')")
   custom_css='#upgradeproof { color: rgb(19, 35, 51); border-top: 3px solid rgb(19, 35, 51); } /* custom upgrade style */'
   sql("UPDATE resources SET content_1=CONCAT(content_1,CHAR(10),'"+custom_css+"') WHERE name='cssstyle' AND deleted=0")
   with (site/'r/cssstyle.tpl').open('ab') as f:f.write(b'\n'+custom_css.encode())
   export="require 'config.php';require $argv[1].'/mysql.php';mysql_connect($host,$username,$password);mysql_select_db($db);require $argv[1].'/u5admin/resource-rename.inc.php';u5RenameSyntaxExport(getcwd());"
   subprocess.run(PHP+['-r',export,str(REPO)],env=env,cwd=site,check=True)
   files={'config.php':(site/'config.php').read_bytes(),'favicon.ico':b'custom favicon\x00\xff',
          'r/upgrade-upload.bin':b'original uploaded bytes\x00\x80\xff','fileversions/upgrade-history.bin':b'original file history\x00\xff'}
   for name,data in files.items():(site/name).parent.mkdir(parents=True,exist_ok=True);(site/name).write_bytes(data)
   queries={
    'page':"SELECT name,typ,deleted,HEX(content_1) body,key_1 FROM resources WHERE name='upgradeproof'",
    'forms':"SELECT * FROM formdata WHERE formname='upgradeform' ORDER BY id",
    'history':"SELECT name,typ,deleted,lastmut,HEX(content_1) body FROM resources_log WHERE name='upgradehistory'"}
   before={key:sql(query) for key,query in queries.items()}
   original_css=sql("SELECT SHA2(content_1,256) digest FROM resources WHERE name='cssstyle' AND deleted=0")[0]['digest']
   for index,stage in enumerate(stages):
    print('CHAIN_STAGE '+seed+' '+stage['line'],flush=True)
    if index:overlay(stage)
    # Re-supply the exact same updater twice, including after a finished migration.
    script=subprocess.check_output(['git','show',stage['sha']+':r/runonce.php'],cwd=REPO)
    for attempt in [1,2]:
     (site/'r/runonce.php').write_bytes(script)
     status,body=request('/u5admin/zr.php')
     assert status==200 and not (site/'r/runonce.php').exists(),(seed,stage['line'],'update not completed',attempt,status,body[-1200:])
     assert 'Query did not work!' not in body and 'Query failed!' not in body,(seed,stage['line'],'SQL error')
     assert all(sql(query)==before[key] for key,query in queries.items()),(seed,stage['line'],'existing records changed')
     assert all((site/name).read_bytes()==data for name,data in files.items()),(seed,stage['line'],'local bytes changed')
    typed=index>=2
    css_name='style!css' if typed else 'cssstyle'
    css_export='style.css' if typed else 'cssstyle.css'
    assert sql("SELECT SHA2(content_1,256) digest FROM resources WHERE name='"+css_name+"' AND deleted=0")[0]['digest']==original_css,(seed,stage['line'],'custom CSS source changed')
    assert custom_css.encode() in (site/'r'/css_export).read_bytes(),(seed,stage['line'],'custom CSS export lost')
    assert custom_css.encode() in (site/'r'/(css_name+'.tpl')).read_bytes(),(seed,stage['line'],'reset template lost')
    status,html=request('/?c=upgradeproof')
    assert status==200 and 'upgradeneedle' in html and 'u5CMS version '+stage['version']+' from' in html,(seed,stage['line'],'wrong rendered version/content')
    module_name='editor_'+stage['line'];spec=importlib.util.spec_from_file_location(module_name,site/'tests/code_editor_form.py');module=importlib.util.module_from_spec(spec);spec.loader.exec_module(module)
    module.check_code_editor(site,request,sql)
    sql("DELETE FROM resources WHERE name IN ('editorsample','editorsample!css')")
    sql("DELETE FROM resources_log WHERE name IN ('editorsample','editorsample!css')")
    for name in ['editorsample.css','editorsample!css.tpl']:(site/'r'/name).unlink(missing_ok=True)
    status,body=request('/indexer.php');progress=site/'fileversions/indexer-progress.php';index_calls=1
    for _ in range(500):
     if not progress.exists():break
     guard,state=progress.read_text().split('\n',1);state=json.loads(state);state['next']=0;progress.write_text(guard+'\n'+json.dumps(state))
     status,body=request('/indexer.php?u5indexcontinue=1');index_calls+=1
    assert status==200 and not progress.exists(),(seed,stage['line'],'full index incomplete',status)
    assert all(sql(query)==before[key] for key,query in queries.items()),(seed,stage['line'],'index changed preserved source/history')
    benv=dict(env,U5_CHAIN_ORIGIN='http://127.0.0.1:'+str(port),U5_CHAIN_SEED=seed,U5_CHAIN_LINE=stage['line'])
    subprocess.run(['node',str(BASE/'current-line-upgrade-browser.cjs')],env=benv,cwd=BASE,check=True)
    result=dict(seed=seed,line=stage['line'],sha=stage['sha'],update_calls=2,records_preserved=True,local_files_preserved=True,custom_css_source_export_reset=True,actual_css_editor=True,full_index_calls=index_calls,browser_viewports=[1440,375],visible_search=True)
    results.append(result);(output/'results.json').write_text(json.dumps(results,indent=2)+'\n')
    print('CHAIN_PASS '+json.dumps(result),flush=True)
   log.flush();errors=(work/'server.log').read_text(errors='replace')
   assert 'PHP Fatal error' not in errors and 'PHP Parse error' not in errors,errors[-3000:]
  except Exception:
   log.flush();print('CHAIN_SERVER_DIAGNOSIS\n'+(work/'server.log').read_text(errors='replace')[-5000:],flush=True);raise
  finally:
   web.terminate();web.wait(timeout=10);log.close()
   subprocess.run(PHP+[str(factory),'cleanup',fixture['database']],env=env,cwd=REPO,check=True)
print('CHAIN_FINAL '+json.dumps({'status':'PASS','chains':2,'stages':len(results),'upgrade_overlays':10,'backend_update_calls':len(results)*2,'baseline_initialisations':2}),flush=True)
