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
with tempfile.TemporaryDirectory(prefix='u5-mail-concurrency-') as tmp:
    work=Path(tmp);site=work/'site';shutil.copytree(APP,site,ignore=shutil.ignore_patterns('.git','tests'))
    helper=LAB/'rename-web-fixture.php'
    fixture=json.loads(subprocess.check_output(PHP+[str(helper),str(site)],text=True))
    smtp=SMTP();servers=[];logs=[]
    try:
        with (site/'config.php').open('a',encoding='latin1') as f:
            f.write("\n$usesessioninsteadofbasicauth='no';\n$usesmtp='yes';\n$serialmailmethod=1;\n$minimumwaitingbetweenserialmailcroncallinseconds=4;\n")
            f.write("$mysmtpoptions=new SmtpOptions(['name'=>'cms.example.org','host'=>'127.0.0.1','port'=>"+str(smtp.server_address[1])+",'connection_class'=>'smtp']);\n")
        seed=work/'seed.php'
        seed.write_text("""<?php
$_SERVER['HTTP_HOST']='localhost';$_SERVER['REQUEST_URI']='/';require 'connect.inc.php';
mysql_query("DELETE FROM mailingcron");mysql_query("DELETE FROM mailing");mysql_query("DELETE FROM formdata WHERE formname='auditmailqueue'");
$head=chr(183).'email;'.chr(183).'name;';
foreach(array(array('first@example.org','Ada'),array('second@example.org','Ben')) as $i=>$person){
 $data=chr(183).$person[0].';'.chr(183).$person[1].';';$id=10001+$i;
 $sql="INSERT INTO formdata(id,formname,headcsv,datacsv,status,time,lastmut,authuser,notes,ip) VALUES($id,'auditmailqueue','".mysql_real_escape_string($head)."','".mysql_real_escape_string($data)."',1,1700000000,1700000000,'auditadmin','','127.0.0.1')";
 if(!mysql_query($sql))throw new RuntimeException(mysql_error());
}
$sql="INSERT INTO mailing(id,mailsubject,mailfrom,mailto,mailtext,mailcc,mailbcc,mailtested,mailsent,mailsaved,maildeleted) VALUES(42,'Queue for [name]','fixture@example.org','[email]','<p>Dear [name], this synthetic message checks actual queue concurrency without external delivery.</p>','','',1,1700000000,1700000000,0)";
if(!mysql_query($sql))throw new RuntimeException(mysql_error());
$selection=base64_encode("SELECT * FROM formdata WHERE formname='auditmailqueue' AND status=1 ORDER BY id ASC");
if(!mysql_query("INSERT INTO mailingcron(mailingid,sqla,numa,nextmail,done,lastcall) VALUES(42,'".mysql_real_escape_string($selection)."',2,0,0,0)"))throw new RuntimeException(mysql_error());
echo "seeded";
""")
        state=work/'state.php';state.write_text("""<?php $_SERVER['HTTP_HOST']='localhost';$_SERVER['REQUEST_URI']='/';require 'connect.inc.php';$a=array();$r=mysql_query("SELECT mailingid,numa,nextmail,done,lastcall FROM mailingcron");while($v=mysql_fetch_assoc($r))$a[]=$v;echo json_encode($a);""")
        def reset():assert subprocess.check_output(PHP+[str(seed)],cwd=site,text=True)=='seeded'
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
        def recipients():
            parsed=[email.message_from_bytes(w,policy=email.policy.default) for w in smtp.messages]
            result=[]
            for m in parsed:
                to=m['To'].addresses[0].addr_spec;name={'first@example.org':'Ada','second@example.org':'Ben'}[to]
                assert str(m['Subject'])=='Queue for '+name
                for subtype in ('plain','html'):assert 'Dear '+name+',' in m.get_body(preferencelist=(subtype,)).get_content()
                result.append(to)
            return result
        reset();call(0)
        waiting=call(1);assert 'next sending possible' in waiting['text'],waiting
        assert recipients()==['first@example.org'] and int(snapshot()[0]['nextmail'])==1
        time.sleep(5);call(1)
        for i in (0,1):assert 'nothing to send' in call(i)['text']
        assert recipients()==['first@example.org','second@example.org'],recipients()
        assert int(snapshot()[0]['nextmail'])==2 and int(snapshot()[0]['done'])==1,snapshot()
        print('MAIL_QUEUE_SEQUENTIAL_CONTROL '+json.dumps({'messages':2,'recipients':recipients(),'state':snapshot()}),flush=True)
        smtp.messages.clear();reset();smtp.barrier=True
        with concurrent.futures.ThreadPoolExecutor(max_workers=2) as executor:
            a=executor.submit(call,0)
            assert smtp.first.wait(8),'First request did not reach SMTP DATA'
            b=executor.submit(call,1)
            second_before_release=smtp.second.wait(3)
            smtp.release.set()
            ra=a.result(timeout=20);rb=b.result(timeout=20)
        assert ra['pid']!=rb['pid'] and ra['pid'] and rb['pid'],(ra['pid'],rb['pid'])
        observed=recipients();after_pair=snapshot()
        if os.environ.get('U5_EXPECT_SERIALISED','1')=='1':assert 'Mail queue busy;' in rb['text'],rb
        time.sleep(5);call(0)
        for i in (0,1):assert 'nothing to send' in call(i)['text']
        final=snapshot();final_recipients=recipients()
        assert not smtp.errors,smtp.errors
        duplicate=len(set(final_recipients))!=len(final_recipients)
        result={'revision':os.environ.get('U5_AUDIT_REVISION','working-tree'),'workers':[ra['pid'],rb['pid']],'second_data_before_first_ack':second_before_release,'after_pair':after_pair,'initial_recipients':observed,'final_recipients':final_recipients,'final_state':final,'duplicate':duplicate}
        print('MAIL_QUEUE_CONCURRENCY '+json.dumps(result),flush=True)
        if os.environ.get('U5_EXPECT_SERIALISED','1')=='1':
            assert not second_before_release and not duplicate and final_recipients==['first@example.org','second@example.org'],result
            assert len(final)==1 and int(final[0]['nextmail'])==2 and int(final[0]['done'])==1,result
        print('MAIL_QUEUE_DIAGNOSIS_COMPLETE',flush=True)
    finally:
        smtp.release.set();smtp.shutdown();smtp.server_close()
        for proc in servers:proc.terminate();proc.wait(timeout=10)
        for log in logs:log.close()
        subprocess.run(PHP+[str(helper),'cleanup',fixture['database']],check=True)
