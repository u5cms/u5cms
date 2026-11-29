"""Actual cron endpoint, two independent PHP servers and an external SMTP acknowledgement barrier."""
from pathlib import Path
import base64, concurrent.futures, email, email.policy, http.client, json, os, secrets, shutil, socket, socketserver, subprocess, tempfile, threading, time
LAB=Path(__file__).resolve().parent
APP=Path(os.environ.get('U5_AUDIT_APPLICATION',LAB.parent))
PHP=[os.environ.get('U5_TEST_PHP','php'),'-d','mysqli.default_port='+os.environ['U5CMS_TEST_PORT'],'-d','opcache.enable=0']
os.environ['U5CMS_FIXTURE_PASSWORD']=secrets.token_urlsafe(36)
class SMTP(socketserver.ThreadingTCPServer):
    allow_reuse_address=True
    daemon_threads=True
    def __init__(self):
        self.messages=[];self.errors=[];self.mutex=threading.Lock()
        self.barrier=False;self.first=threading.Event();self.second=threading.Event();self.release=threading.Event()
        super().__init__(('127.0.0.1',0),Handler)
        self.thread=threading.Thread(target=self.serve_forever,daemon=True);self.thread.start()
class Handler(socketserver.StreamRequestHandler):
    def handle(self):
        self.connection.settimeout(15)
        def reply(s):self.wfile.write(s.encode()+b'\r\n');self.wfile.flush()
        try:
            reply('220 fixture.example ESMTP')
            while True:
                line=self.rfile.readline()
                if not line:break
                verb=line.split(b' ',1)[0].strip().upper()
                if verb==b'EHLO':reply('250-fixture.example');reply('250-8BITMIME');reply('250 SMTPUTF8')
                elif verb==b'HELO':reply('250 fixture.example')
                elif verb in (b'MAIL',b'RCPT',b'RSET',b'NOOP'):reply('250 OK')
                elif verb==b'DATA':
                    reply('354 Send data');parts=[]
                    while True:
                        value=self.rfile.readline()
                        if value==b'.\r\n':break
                        if not value:raise RuntimeError('Truncated SMTP DATA')
                        parts.append(value[1:] if value.startswith(b'..') else value)
                    with self.server.mutex:
                        index=len(self.server.messages);self.server.messages.append(b''.join(parts))
                    if self.server.barrier and index==0:
                        self.server.first.set()
                        if not self.server.release.wait(8):raise RuntimeError('First acknowledgement not released')
                    elif self.server.barrier:self.server.second.set()
                    reply('250 Queued synthetic')
                elif verb==b'QUIT':reply('221 Bye');break
                else:raise RuntimeError('Unsupported command '+repr(line))
        except Exception as e:self.server.errors.append(repr(e))
def port():
    with socket.socket() as s:s.bind(('127.0.0.1',0));return s.getsockname()[1]

with tempfile.TemporaryDirectory(prefix='u5-mail-multijob-') as tmp:
    work=Path(tmp);site=work/'site';shutil.copytree(APP,site,ignore=shutil.ignore_patterns('.git','tests'))
    helper=LAB/'rename-web-fixture.php'
    fixture=json.loads(subprocess.check_output(PHP+[str(helper),str(site)],text=True))
    smtp=SMTP();servers=[];logs=[]
    try:
        with (site/'config.php').open('a',encoding='latin1') as f:
            f.write("\n$usesessioninsteadofbasicauth='no';\n$usesmtp='yes';\n$minimumwaitingbetweenserialmailcroncallinseconds=0;\n$serialmailmethod=(int)file_get_contents(__DIR__.'/audit-batch.txt');\n")
            f.write("$mysmtpoptions=new SmtpOptions(['name'=>'cms.example.org','host'=>'127.0.0.1','port'=>"+str(smtp.server_address[1])+",'connection_class'=>'smtp']);\n")
        seed=work/'seed.php'
        seed.write_text("""<?php
$_SERVER['HTTP_HOST']='localhost';$_SERVER['REQUEST_URI']='/';require 'connect.inc.php';
foreach(array("DELETE FROM mailingcron","DELETE FROM mailing","DELETE FROM formdata WHERE formname LIKE 'auditmulti%'") as $q)if(!mysql_query($q))throw new RuntimeException(mysql_error());
foreach(array(40=>0,41=>3,42=>7) as $job=>$size){
 $head=chr(183).'email;'.chr(183).'name;';
 for($i=0;$i<$size;$i++){
  $address='job'.$job.'person'.$i.'@example.org';$name='Person'.$job.'_'.$i;
  $data=chr(183).$address.';'.chr(183).$name.';';$id=10000+$job*100+$i;
  $q="INSERT INTO formdata(id,formname,headcsv,datacsv,status,time,lastmut,authuser,notes,ip) VALUES($id,'auditmulti$job','".mysql_real_escape_string($head)."','".mysql_real_escape_string($data)."',1,1700000000,1700000000,'auditadmin','','127.0.0.1')";
  if(!mysql_query($q))throw new RuntimeException(mysql_error());
 }
 $q="INSERT INTO mailing(id,mailsubject,mailfrom,mailto,mailtext,mailcc,mailbcc,mailtested,mailsent,mailsaved,maildeleted,mailsentto,mailsentts) VALUES($job,'Job $job for [name]','fixture@example.org','[email]','<p>Dear [name], unique job $job checks multiple queued jobs and partial batches without external delivery.</p>','','',1,1700000000,1700000000,0,'','')";
 if(!mysql_query($q))throw new RuntimeException(mysql_error());
 $selection=base64_encode("SELECT * FROM formdata WHERE formname='auditmulti$job' AND status=1 ORDER BY id ASC");
 if(!mysql_query("INSERT INTO mailingcron(mailingid,sqla,numa,nextmail,done,lastcall) VALUES($job,'".mysql_real_escape_string($selection)."',$size,0,0,0)"))throw new RuntimeException(mysql_error());
}echo 'seeded';
""")
        state=work/'state.php';state.write_text("""<?php $_SERVER['HTTP_HOST']='localhost';$_SERVER['REQUEST_URI']='/';require 'connect.inc.php';$out=array();foreach(array('queue'=>"SELECT mailingid,numa,nextmail,done FROM mailingcron ORDER BY mailingid",'mail'=>"SELECT id,mailsentto FROM mailing ORDER BY id") as $k=>$q){$r=mysql_query($q);$out[$k]=array();while($v=mysql_fetch_assoc($r))$out[$k][]=$v;}echo json_encode($out);""")
        def snapshot():return json.loads(subprocess.check_output(PHP+[str(state)],cwd=site,text=True))
        router=work/'router.php';router.write_text("<?php $_SERVER['HTTPS']='on';header('X-U5-Worker: '.getmypid());return false;\n")
        ports=[]
        for i in range(2):
            p=port();ports.append(p);log=(work/('php'+str(i)+'.log')).open('wb');logs.append(log)
            proc=subprocess.Popen(PHP+['-S','127.0.0.1:'+str(p),'-t',str(site),str(router)],cwd=site,stdout=log,stderr=log);servers.append(proc)
            for _ in range(100):
                try:
                    with socket.create_connection(('127.0.0.1',p),timeout=.2):break
                except OSError:time.sleep(.03)
        def call(i):
            con=http.client.HTTPConnection('127.0.0.1',ports[i],timeout=20)
            auth=base64.b64encode(('auditadmin:'+os.environ['U5CMS_FIXTURE_PASSWORD']).encode()).decode()
            con.request('GET','/mailingcron.php',headers={'Authorization':'Basic '+auth})
            r=con.getresponse();data=r.read().decode('latin1');value={'http':r.status,'pid':r.getheader('X-U5-Worker'),'text':data}
            con.close();assert r.status==200,value;return value
        expected={'job'+str(j)+'person'+str(i)+'@example.org':(j,'Person'+str(j)+'_'+str(i)) for j,n in ((41,3),(42,7)) for i in range(n)}
        def verify_messages():
            result=[]
            for raw in smtp.messages:
                m=email.message_from_bytes(raw,policy=email.policy.default);to=m['To'].addresses[0].addr_spec
                assert to in expected,to
                job,name=expected[to];assert str(m['Subject'])=='Job '+str(job)+' for '+name
                for subtype in ('plain','html'):
                    body=m.get_body(preferencelist=(subtype,)).get_content()
                    assert 'Dear '+name+',' in body and 'unique job '+str(job) in body
                    for other_job,other_name in expected.values():
                        if other_name!=name:assert 'Dear '+other_name+',' not in body
                result.append(to)
            assert len(result)==len(set(result)),result
            return result
        for batch in (2,4):
            (site/'audit-batch.txt').write_text(str(batch))
            assert subprocess.check_output(PHP+[str(seed)],cwd=site,text=True)=='seeded'
            smtp.messages.clear();smtp.first.clear();smtp.second.clear();smtp.release.clear()
            overlap=os.environ.get('U5_MULTIJOB_OVERLAP')=='1'
            smtp.barrier=overlap
            # Empty first job is a legitimate queue entry. It must finish without sending.
            first=call(0);empty_state=snapshot()
            assert not smtp.messages and empty_state['queue'][0]['done']=='1',empty_state
            if overlap:
                with concurrent.futures.ThreadPoolExecutor(max_workers=2) as executor:
                    a=executor.submit(call,0);assert smtp.first.wait(8)
                    b=executor.submit(call,1)
                    assert not smtp.second.wait(2),'Another DATA reached SMTP before first acknowledgement'
                    smtp.release.set();ra=a.result(timeout=20);rb=b.result(timeout=20)
                assert ra['pid'] and rb['pid'] and ra['pid']!=rb['pid']
                assert 'Mail queue busy;' in rb['text'],rb
            else:call(0)
            smtp.barrier=False
            previous={40:0,41:0,42:0}
            calls=0
            while any(int(q['done'])==0 for q in snapshot()['queue']):
                before=snapshot()
                counts={j:sum(expected[a][0]==j for a in verify_messages()) for j in (40,41,42)}
                for q in before['queue']:
                    j=int(q['mailingid']);cursor=int(q['nextmail'])
                    assert cursor>=previous[j] and cursor==counts[j],(q,counts)
                    previous[j]=cursor
                assert calls<15,before
                call(calls%2);calls+=1
            final=snapshot();observed=verify_messages()
            assert set(observed)==set(expected) and len(observed)==10,observed
            for q in final['queue']:assert int(q['nextmail'])==int(q['numa']) and int(q['done'])==1,q
            for m in final['mail']:
                actual=[a for a in (m['mailsentto'] or '').split(',') if a]
                wanted=[a for a,(j,n) in expected.items() if j==int(m['id'])]
                assert sorted(actual)==sorted(wanted),(m,wanted)
            before=snapshot();n=len(smtp.messages)
            for i in (0,1):assert 'nothing to send' in call(i)['text']
            assert snapshot()==before and len(smtp.messages)==n
            assert not smtp.errors,smtp.errors
            print('MAIL_MULTIJOB_PASS '+json.dumps({'revision':os.environ['U5_AUDIT_REVISION'],'batch':batch,'job_sizes':[0,3,7],'overlap':overlap,'messages':len(observed),'state':final}),flush=True)
    finally:
        smtp.release.set();smtp.shutdown();smtp.server_close()
        for proc in servers:proc.terminate();proc.wait(timeout=10)
        for log in logs:log.close()
        for p in work.glob('php*.log'):
            assert 'PHP Fatal error' not in p.read_text(errors='replace') and 'PHP Parse error' not in p.read_text(errors='replace'),p.read_text(errors='replace')
        subprocess.run(PHP+[str(helper),'cleanup',fixture['database']],check=True)
