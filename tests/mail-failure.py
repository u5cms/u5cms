"""Actual cron endpoint: explicit SMTP 451 at RCPT/DATA, then retry an unmodified queue."""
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
        self.messages=[];self.attempts=[];self.errors=[]
        self.reject_to=None;self.phase=None;self.rejected=False
        super().__init__(('127.0.0.1',0),Handler)
        self.thread=threading.Thread(target=self.serve_forever,daemon=True);self.thread.start()
class Handler(socketserver.StreamRequestHandler):
    def handle(self):
        self.connection.settimeout(15)
        envelope=[];sender=None
        def reply(s):self.wfile.write(s.encode()+b'\r\n');self.wfile.flush()
        try:
            reply('220 fixture.example ESMTP')
            while True:
                line=self.rfile.readline()
                if not line:break
                verb=line.split(b' ',1)[0].strip().upper()
                if verb==b'EHLO':reply('250-fixture.example');reply('250-8BITMIME');reply('250 SMTPUTF8')
                elif verb==b'HELO':reply('250 fixture.example')
                elif verb==b'MAIL':sender=line.decode().strip();envelope=[];reply('250 OK')
                elif verb==b'RCPT':
                    recipient=line.decode().split('<',1)[1].split('>',1)[0]
                    if self.server.phase=='rcpt' and recipient==self.server.reject_to and not self.server.rejected:
                        self.server.rejected=True;self.server.attempts.append({'to':recipient,'phase':'rcpt','reply':451});reply('451 4.3.0 Synthetic temporary rejection')
                    else:envelope.append(recipient);reply('250 OK')
                elif verb in (b'RSET',b'NOOP'):reply('250 OK')
                elif verb==b'DATA':
                    reply('354 Send data');parts=[]
                    while True:
                        value=self.rfile.readline()
                        if value==b'.\r\n':break
                        if not value:raise RuntimeError('Truncated SMTP DATA')
                        parts.append(value[1:] if value.startswith(b'..') else value)
                    assert len(envelope)==1,envelope
                    recipient=envelope[0]
                    if self.server.phase=='data' and recipient==self.server.reject_to and not self.server.rejected:
                        self.server.rejected=True;self.server.attempts.append({'to':recipient,'phase':'data','reply':451});reply('451 4.3.0 Synthetic temporary rejection')
                    else:
                        self.server.messages.append({'sender':sender,'envelope':envelope[:],'data':b''.join(parts)})
                        self.server.attempts.append({'to':recipient,'phase':'data','reply':250});reply('250 Queued synthetic')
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
            f.write("\n$usesessioninsteadofbasicauth='no';\n$usesmtp='yes';\n$serialmailmethod=1;\n$minimumwaitingbetweenserialmailcroncallinseconds=0;\n")
            f.write("$mysmtpoptions=new SmtpOptions(['name'=>'cms.example.org','host'=>'127.0.0.1','port'=>"+str(smtp.server_address[1])+",'connection_class'=>'smtp']);\n")
        seed=work/'seed.php'
        seed.write_text("""<?php
$_SERVER['HTTP_HOST']='localhost';$_SERVER['REQUEST_URI']='/';require 'connect.inc.php';
mysql_query("DELETE FROM mailingcron");mysql_query("DELETE FROM mailing");mysql_query("DELETE FROM formdata WHERE formname='auditmailqueue'");
$head=chr(183).'email;'.chr(183).'name;';
foreach(array(array('first@example.org','Ada'),array('second@example.org','Ben'),array('third@example.org','Cleo')) as $i=>$person){
 $data=chr(183).$person[0].';'.chr(183).$person[1].';';$id=10001+$i;
 $sql="INSERT INTO formdata(id,formname,headcsv,datacsv,status,time,lastmut,authuser,notes,ip) VALUES($id,'auditmailqueue','".mysql_real_escape_string($head)."','".mysql_real_escape_string($data)."',1,1700000000,1700000000,'auditadmin','','127.0.0.1')";
 if(!mysql_query($sql))throw new RuntimeException(mysql_error());
}
$sql="INSERT INTO mailing(id,mailsubject,mailfrom,mailto,mailtext,mailcc,mailbcc,mailtested,mailsent,mailsaved,maildeleted,mailsentto,mailsentts) VALUES(42,'Queue for [name]','fixture@example.org','[email]','<p>Dear [name], this synthetic message checks explicit SMTP rejection and retry without external delivery.</p>','','',1,1700000000,1700000000,0,'','')";
if(!mysql_query($sql))throw new RuntimeException(mysql_error());
$selection=base64_encode("SELECT * FROM formdata WHERE formname='auditmailqueue' AND status=1 ORDER BY id ASC");
if(!mysql_query("INSERT INTO mailingcron(mailingid,sqla,numa,nextmail,done,lastcall) VALUES(42,'".mysql_real_escape_string($selection)."',3,0,0,0)"))throw new RuntimeException(mysql_error());
echo "seeded";
""")
        state=work/'state.php';state.write_text("""<?php $_SERVER['HTTP_HOST']='localhost';$_SERVER['REQUEST_URI']='/';require 'connect.inc.php';$a=array();$r=mysql_query("SELECT mailingid,numa,nextmail,done,lastcall FROM mailingcron");while($v=mysql_fetch_assoc($r))$a[]=$v;$r=mysql_query("SELECT mailsentto,mailsentts FROM mailing WHERE id=42");echo json_encode(array('queue'=>$a,'mail'=>mysql_fetch_assoc($r)));""")
        def reset():assert subprocess.check_output(PHP+[str(seed)],cwd=site,text=True)=='seeded'
        def snapshot():return json.loads(subprocess.check_output(PHP+[str(state)],cwd=site,text=True))
        router=work/'router.php';router.write_text("<?php $_SERVER['HTTPS']='on';header('X-U5-Worker: '.getmypid());return false;\n")
        ports=[]
        for i in range(1):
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
            con.close();
            if os.environ.get('U5_ORIGIN_DIAGNOSIS')!='1':assert r.status==200,value
            return value
        def recipients():
            result=[]
            for capture in smtp.messages:
                m=email.message_from_bytes(capture['data'],policy=email.policy.default)
                to=m['To'].addresses[0].addr_spec;name={'first@example.org':'Ada','second@example.org':'Ben','third@example.org':'Cleo'}[to]
                assert capture['envelope']==[to],capture
                assert str(m['Subject'])=='Queue for '+name
                for subtype in ('plain','html'):assert 'Dear '+name+',' in m.get_body(preferencelist=(subtype,)).get_content()
                result.append(to)
            return result
        expected=['first@example.org','second@example.org','third@example.org']
        results=[]
        for batch in (1,2,4):
            with (site/'config.php').open('a',encoding='latin1') as f:f.write('\n$serialmailmethod='+str(batch)+';\n')
            for phase in ('none','rcpt','data'):
                for position in ((None,) if phase=='none' else range(3)):
                    reset();smtp.messages.clear();smtp.attempts.clear();smtp.errors.clear()
                    smtp.phase=phase;smtp.reject_to=expected[position] if position is not None else None;smtp.rejected=False
                    calls=[];states=[];prefixes=[];statuses=[]
                    for request in range(8):
                        response=call(0);calls.append(response['text']);statuses.append(response['http']);states.append(snapshot())
                        prefixes.append(recipients()==expected[:int(states[-1]['queue'][0]['nextmail'])])
                        if os.environ.get('U5_EXPECT_RECOVERY')=='1':assert prefixes[-1],(states[-1],recipients())
                        if int(states[-1]['queue'][0]['done'])==1:break
                    actual=recipients();final=snapshot()
                    assert not smtp.errors,smtp.errors
                    assert all('Fatal error' not in text and 'SQL_' not in text for text in calls),calls
                    assert final['queue'][0]['numa']=='3' and int(final['queue'][0]['done'])==1,final
                    assert phase=='none' or smtp.rejected,(phase,position)
                    audit=final['mail']['mailsentto'].rstrip(',').split(',')
                    assert audit==actual,(audit,actual)
                    assert len(smtp.attempts)==len(actual)+(phase!='none'),smtp.attempts
                    before=snapshot();nothing=call(0);assert 'nothing to send' in nothing['text'];assert snapshot()==before
                    ok=actual==expected and all(prefixes) and all(x==200 for x in statuses)
                    result={'revision':os.environ['U5_AUDIT_REVISION'],'batch':batch,'phase':phase,'failed_position':position,'functional_pass':ok,'accepted':actual,'attempts':smtp.attempts,'statuses':statuses,'prefixes':prefixes,'cursors':[int(x['queue'][0]['nextmail']) for x in states],'final':final['queue']}
                    results.append(result);print('MAIL_FAILURE_CASE '+json.dumps(result),flush=True)
                    if os.environ.get('U5_EXPECT_RECOVERY')=='1':assert ok,result
        print('MAIL_FAILURE_SUMMARY '+json.dumps({'revision':os.environ['U5_AUDIT_REVISION'],'complete_cases':len(results),'passed':sum(x['functional_pass'] for x in results),'failed':sum(not x['functional_pass'] for x in results),'accepted_messages':sum(len(x['accepted']) for x in results)}),flush=True)
    finally:
        smtp.shutdown();smtp.server_close()
        for proc in servers:proc.terminate();proc.wait(timeout=10)
        for log in logs:log.close()
        for p in work.glob('php*.log'):
            errors=[x for x in p.read_text(errors='replace').splitlines() if 'Fatal error' in x or 'Uncaught' in x]
            if errors:print('PHP_FAILURE_LOG '+json.dumps(errors),flush=True)
        subprocess.run(PHP+[str(helper),'cleanup',fixture['database']],check=True)

