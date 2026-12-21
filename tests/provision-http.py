"""Exercise normal editor and upload paths, followed by direct Apache authorisation."""
from pathlib import Path
from contextlib import contextmanager
from concurrent.futures import ThreadPoolExecutor
import base64, http.cookiejar, json, os, re, shutil, socket, subprocess, tempfile, time
import urllib.error, urllib.parse, urllib.request
from fixture_environment import ensure_fixture_environment
ensure_fixture_environment()
repo=Path(__file__).resolve().parent.parent
php=os.environ.get('U5_TEST_PHP','php')
auth='Basic '+base64.b64encode(('auditadmin:'+os.environ['U5CMS_FIXTURE_PASSWORD']).encode()).decode()
def freeport():
    with socket.socket() as listener:
        listener.bind(('127.0.0.1',0))
        return listener.getsockname()[1]
@contextmanager
def server(command,site,port,env=None):
    with tempfile.TemporaryFile() as log:
        process=subprocess.Popen(command,cwd=site,stdout=log,stderr=log,env=env)
        try:
            for _ in range(100):
                if process.poll() is not None:
                    log.seek(0);raise RuntimeError(log.read().decode(errors='replace')[-1000:])
                try:
                    with socket.create_connection(('127.0.0.1',port),.2): break
                except OSError: time.sleep(.05)
            yield
        finally:
            process.terminate()
            process.wait(timeout=10)
def fetch(port,path,headers=None,data=None,opener=None):
    req=urllib.request.Request('http://127.0.0.1:'+str(port)+path,headers=headers or {},data=data)
    try:
        with (opener or urllib.request.build_opener()).open(req,timeout=15) as response:
            return response.status,response.read(),response.headers
    except urllib.error.HTTPError as err:
        return err.code,err.read(),err.headers
def check(value,label):
    if not value: raise AssertionError(label)
    print(label)
with tempfile.TemporaryDirectory(prefix='u5-http-acl-') as tmp:
    tmp=Path(tmp);site=tmp/'site'
    shutil.copytree(repo,site,ignore=shutil.ignore_patterns('.git','qa'))
    setup=[php,str(repo/'tests/rename-web-fixture.php')]
    db=json.loads(subprocess.check_output(setup+[str(site)]))['database']
    try:
        with (site/'config.php').open('ab') as config:config.write(b"\n<?php $u5allowbasicauthtoprotectedfilesindirr='yes'; ?>\n" if (site/'config.php').read_bytes().rstrip().endswith(b'?>') else b"\n$u5allowbasicauthtoprotectedfilesindirr='yes';\n")
        port=freeport()
        opener=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        opener.addheaders=[('Authorization',auth)]
        router=tmp/'router.php'
        router.write_text("""<?php $p=realpath($_SERVER['DOCUMENT_ROOT'].parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH));
if (!$p || !is_file($p)) return false;
if (substr($p,-4)==='.php') {chdir(dirname($p));require $p;return;}return false;""")
        def php_server(listen_port):
            cmd=[php,'-d','output_buffering=0','-d','display_errors=0','-d','mysqli.default_port='+os.environ['U5CMS_TEST_PORT'],
                 '-S','127.0.0.1:'+str(listen_port),'-t',str(site),str(router)]
            return server(cmd,site,listen_port)
        editor=site/'provision-changes.inc.php'
        hook="foreach ($targets as $target) u5ProvisionGuard($root,(string)$target,$createDir && ($target===$name || $target==='v'.$name));"
        code=editor.read_text()
        assert code.count(hook)==1
        editor.write_text(code.replace(hook,hook+"""
        $pause=$root.'/fixture-pause'.($name==='aclshared' ? '-shared' : '');
        if (is_file($pause)) {
            touch($pause.'.ready');
            $deadline=microtime(true)+12;
            while (is_file($pause) && microtime(true)<$deadline) {usleep(10000);clearstatcache();}
            if (is_file($pause)) throw new RuntimeException('Fixture pause timed out.');
        }"""))
        pause=site/'fixture-pause'
        ready=site/'fixture-pause.ready'
        with php_server(port):
            def get(path):return fetch(port,path,opener=opener)
            target = 'index.php?c=sample&l=fr'
            login_page = get('/index.php?c=_login&' + urllib.parse.urlencode({'u': target}))[1]
            action = re.search(rb'<form[^>]*class="loginform"[^>]*action="([^"]+)"', login_page)
            check(action is not None, 'frontend login form is rendered')
            return_query = urllib.parse.urlsplit(action.group(1).decode('ascii')).query
            check(urllib.parse.parse_qs(return_query).get('u') == [target], 'frontend login form preserves the language parameter')
            token=re.search(rb'name="u5scrtytknfrfrms"[^>]*value="([^"]+)"',get('/u5admin/rename.php?name=homepage')[1]).group(1).decode()
            def post(path,values,endpoint=port,client=opener,csrf=token):
                values=dict(values,u5scrtytknfrfrms=csrf)
                status,body,_=fetch(endpoint,path,data=urllib.parse.urlencode(values).encode(),opener=client)
                check(status==200 and b'Fatal error' not in body,path.split('?')[0])
            post('/u5admin/new2.php?typ=p',{'name':'aclpage'})
            post('/u5admin/new2.php?typ=f',{'name':'aclfile'})
            def save(logins,content,page='aclpage',title='',**connection):
                form={'page':page,'name':page,'coco':'2147483646','hidden':'0','ishomepage':'0','logins':logins}
                for lang in range(1,6):
                    for f in ('content','title','key','desc'): form[f+'_'+str(lang)]=''
                form['content_5']=content
                form['title_5']=title
                post('/u5admin/savepage.php?i=i1',form,**connection)
            save('?reader:example;','[label:aclfile?view=1]')
            boundary='u5-provision-test-boundary'
            part=lambda name,value:('--'+boundary+'\r\nContent-Disposition: form-data; name="'+name+'"\r\n\r\n'+value+'\r\n').encode()
            data=part('name','aclfile')+part('u5scrtytknfrfrms',token)+('--'+boundary+'\r\nContent-Disposition: form-data; name="userfile"; filename="sample.pdf"\r\nContent-Type: application/pdf\r\n\r\n%PDF-1.4 fixture\r\n--'+boundary+'--\r\n').encode()
            upload_form=get('/u5admin/sendfile.php?name=aclfile&l=_de&typ=f')[1]
            action=re.search(rb'action="(sendfile2\.php[^"]+)"',upload_form).group(1).decode().replace('&amp;','&')
            result=fetch(port,'/u5admin/'+action,{'Content-Type':'multipart/form-data; boundary='+boundary},data,opener)
            file=site/'r/aclfile/aclfile_de.pdf';pw=site/'r/aclfile/.htpasswd'
            check(result[0]==200 and file.is_file() and 'reader:' in pw.read_text(),'first multilingual HTTP upload inherits earlier private reference')
            save('','[aclfile]')
            check(not pw.exists(),'public edit publishes file permissions')
            save('?reader:example;','[aclfile]')
            check('reader:' in pw.read_text(),'withdrawal of public access applied by successful save')
            post('/u5admin/copy2.php?name=aclpage',{'name':'aclcopy'})
            check('reader:' in pw.read_text(),'copy retains group')
            # Check the normal thumbnail endpoint using the configured Basic reader.
            png=base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGOY2VEOAANWAZm83CTKAAAAAElFTkSuQmCC')
            (file.parent/'aclfile.png').write_bytes(png)
            thumb='/thumb.php?f=r/aclfile/aclfile.png&w=2'
            reader='Basic '+base64.b64encode(b'reader:example').decode()
            status,body,headers=fetch(port,thumb,{'Authorization':reader})
            check(status==200 and body.startswith(png[:8]) and 'private' in headers.get('Cache-Control',''),'authorised thumbnail response')
            modified=headers['Last-Modified']
            status,body,_=fetch(port,thumb,{'Authorization':reader,'If-Modified-Since':modified})
            check(status==304 and not body,'authorised conditional response')
            status,body,_=fetch(port,thumb,{'If-Modified-Since':modified})
            check(status==401 and not body.startswith(png[:8]),'anonymous conditional request receives login challenge')
            post('/u5admin/new2.php?typ=p',{'name':'!aclmember'})
            signed="""chdir($argv[1]);require 'config.php';$e=base64_encode('member@example.invalid');echo http_build_query(['e'=>$e,'k'=>sha1(date('Ymd').$password.$sessioncookiehashsalt.$e)]);"""
            query=subprocess.check_output([php,'-d','display_errors=0','-r',signed,str(site)],text=True)
            status,body,_=fetch(port,'/saml/autointranetenroll.php?'+query)
            check(status==200 and b'parent.loginsave()' in body,'first SAML intranet enrolment publishes access')
            (site/'fileversions/htarunning.txt').write_text(str(int(time.time())))
            status,body,_=fetch(port,'/saml/autointranetenroll.php?'+query)
            check(status==200 and b'parent.loginsave()' in body,'returning member proceeds despite legacy running marker')
            # A real writer owns its ticket throughout these independent HTTP reads.
            post('/u5admin/new2.php?typ=p',{'name':'!aclother'})
            writer_code="""chdir($argv[1]);$_SERVER['HTTP_HOST']='localhost';$_SERVER['REQUEST_URI']='/';
require_once 'config.php';require_once 'mysql.php';require_once 'myfunctions.inc.php';require_once 'provision-changes.inc.php';
if ($host!=='127.0.0.1' || !preg_match('/^u5rename_web_[a-f0-9]+$/D',$db)) exit(2);
mysql_connect($host,$username,$password);mysql_select_db($db);
u5ProvisionIdentityChange(getcwd(),false);
$row=mysql_fetch_assoc(u5ProvisionQuery('SELECT salt FROM intranetsalt LIMIT 1'));
echo floor(crc32(u5flatidnlower('member@example.invalid').$row['salt'])).PHP_EOL;flush();
if (trim((string)fgets(STDIN))==='revoke') {
    u5ProvisionQuery("UPDATE intranetmembers SET members=''");
    echo 'revoked'.PHP_EOL;flush();fgets(STDIN);
}"""
            controlled=[php,'-d','display_errors=0','-d','mysqli.default_port='+os.environ['U5CMS_TEST_PORT'],
                        '-r',writer_code,str(site)]
            with subprocess.Popen(controlled,stdin=subprocess.PIPE,stdout=subprocess.PIPE,text=True) as writer:
                try:
                    password=writer.stdout.readline().strip()
                    check(password.isdecimal(),'intranet writer owns the pending ticket')
                    credentials='Basic '+base64.b64encode(('member@example.invalid:'+password).encode()).decode()
                    paths=('/index.php?c=!aclmember','/index.php?c=!aclother','/u5sys._searchsi.php?q=example')
                    for path in paths:
                        check(fetch(port,path,{'Authorization':credentials})[0]==200,'retained access during edit '+path)
                    writer.stdin.write('revoke\n');writer.stdin.flush()
                    check(writer.stdout.readline().strip()=='revoked','membership removed while ticket remains open')
                    for path in paths:
                        check(fetch(port,path,{'Authorization':credentials})[0]==401,'withdrawn access during edit '+path)
                        check(get(path)[0]==200,'editor continues during revocation '+path)
                finally:
                    writer.stdin.close()
                    writer.wait(timeout=20)
            # Leave the file private for the actual web server below.
        apache=os.environ.get('U5_TEST_APACHE') or shutil.which('apache2')
        if os.environ.get('GITHUB_ACTIONS') and not apache:
            raise RuntimeError('Apache is required for the direct media access regression')
        if apache:
            apache_port=freeport()
            mods=Path(os.environ.get('U5_TEST_APACHE_MODULES','/usr/lib/apache2/modules'))
            file_port=freeport()
            conf=tmp/'apache.conf'
            modules={'mpm_prefork':'mpm_prefork','authz_core':'authz_core','authz_host':'authz_host','access_compat':'access_compat','authn_core':'authn_core','auth_basic':'auth_basic','authn_file':'authn_file','authz_user':'authz_user'}
            modules.update(proxy='proxy', proxy_http='proxy_http')
            conf.write_text('\n'.join([f'ServerRoot "{tmp}"',f'PidFile "{tmp}/http.pid"',f'ErrorLog "{tmp}/apache.log"','ServerName localhost',f'Listen 127.0.0.1:{apache_port}',f'DocumentRoot "{site}"']+
                [f'LoadModule {key}_module "{mods}/mod_{value}.so"' for key,value in modules.items()]+[f'<Directory "{site}">','AllowOverride All','Require all granted','</Directory>',
                f'ProxyPass /f.php http://127.0.0.1:{file_port}/f.php']))
            with php_server(port), php_server(file_port), server([apache,'-X','-f',str(conf)],site,apache_port):
                status,body,_=fetch(apache_port,'/r/aclfile/aclfile_de.pdf')
                check(status==401 and b'%PDF' not in body,'Apache enforces private file on direct URL')
                reader='Basic '+base64.b64encode(b'reader:example').decode()
                status,body,_=fetch(apache_port,'/r/aclfile/aclfile_de.pdf',{'Authorization':reader})
                check(status==200 and body.startswith(b'%PDF'),'Apache serves the file to an authorised reader')
                # The anonymous HTTP requests run while the real editor holds its ticket,
                # before the database write. Only the disposable fixture is instrumented.
                for name in ('aclimage','aclsecond','aclprivate'):
                    post('/u5admin/new2.php?typ=i',{'name':name})
                for name in ('aclimage','aclsecond','aclprivate'):
                    directory=site/'r'/name
                    directory.mkdir(exist_ok=True)
                    (directory/(name+'_de.png')).write_bytes(png)
                post('/u5admin/new2.php?typ=p',{'name':'aclshared'})
                save('','[aclsecond]',page='aclshared')
                post('/u5admin/new2.php?typ=p',{'name':'aclprivatesource'})
                save('?reader:example;','[aclprivate]',page='aclprivatesource')
                save('','[aclimage]')

                def assert_image(label,expected,name='aclimage'):
                    direct='/r/'+name+'/'+name+'_de.png'
                    via_file='/f.php?f='+direct[1:]+'?t=1669877279'
                    for path,code in zip((via_file,direct),expected):
                        status,body,_=fetch(apache_port,path)
                        check(status==code and (body==png if code==200 else png not in body),
                              f'{label} {path}: {status} (expected {code})')
                    status,body,_=fetch(file_port,'/thumb.php?f='+direct[1:]+'&w=2')
                    check(status==expected[0] and (body==png if status==200 else png not in body),
                          f'{label} thumbnail: {status} (expected {expected[0]})')

                assert_image('published public image',(200,200))
                assert_image('independently published second image',(200,200),'aclsecond')
                assert_image('private third image before grant',(401,401),'aclprivate')
                # Two independent public pages add references concurrently. The
                # second page already publishes the first edit's new target.
                # A repeated reference and a title change must not change access.
                peer=freeport()
                other=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
                other.addheaders=[('Authorization',auth)]
                shared=site/'fixture-pause-shared'
                shared_ready=site/'fixture-pause-shared.ready'
                with php_server(peer):
                    page=fetch(peer,'/u5admin/rename.php?name=homepage',opener=other)[1]
                    csrf=re.search(rb'name="u5scrtytknfrfrms"[^>]*value="([^"]+)"',page).group(1).decode()
                    pause.touch()
                    shared.touch()
                    with ThreadPoolExecutor(max_workers=2) as pool:
                        first=pool.submit(save,'','[aclimage] [aclsecond] [aclsecond]',title='Updated title')
                        second=pool.submit(save,'','[aclsecond] [aclimage]',page='aclshared',
                                           endpoint=peer,client=other,csrf=csrf)
                        try:
                            deadline=time.monotonic()+8
                            while time.monotonic()<deadline and not (ready.exists() and shared_ready.exists()):
                                if first.done() or second.done(): break
                                time.sleep(.02)
                            check(ready.exists() and shared_ready.exists()
                                  and not first.done() and not second.done(),'two real page saves overlap')
                            assert_image('original image during overlapping public additions',(200,200))
                            assert_image('repeated public reference during overlapping saves',(200,200),'aclsecond')
                            assert_image('unrelated private image during overlapping saves',(401,401),'aclprivate')
                        finally:
                            pause.unlink()
                            shared.unlink()
                        first.result(timeout=15)
                        second.result(timeout=15)
                    ready.unlink()
                    shared_ready.unlink()
                readback="""chdir($argv[1]);require 'config.php';
if ($host!=='127.0.0.1' || !preg_match('/^u5rename_web_[a-f0-9]+$/D',$db)) exit(2);
$c=new mysqli($host,$username,$password,$db);
echo json_encode($c->query("SELECT name,content_5,title_5 FROM resources WHERE name IN ('aclpage','aclshared') AND deleted=0 ORDER BY name")->fetch_all());"""
                stored=json.loads(subprocess.check_output([php,'-d','display_errors=0','-d','mysqli.default_port='+os.environ['U5CMS_TEST_PORT'],
                                                           '-r',readback,str(site)]))
                check(stored==[['aclpage','[aclimage] [aclsecond] [aclsecond]','Updated title'],
                               ['aclshared','[aclsecond] [aclimage]','']],'both concurrent edits were stored intact')
                assert_image('public image after concurrent edits',(200,200))
                assert_image('second image after concurrent edits',(200,200),'aclsecond')
                assert_image('private image after concurrent edits',(401,401),'aclprivate')
                save('','[aclsecond]',page='aclshared')
                save('','[aclimage]')
                # The other public page remains a live source when this page
                # changes its audience or removes a reference. Pause exactly
                # between preparing access and writing the page.
                save('','[aclimage] [aclsecond]',page='aclshared')
                for rights,body in [('?reader:example;','[aclimage]'),('','[aclimage]'),('','')]:
                    pause.touch()
                    with ThreadPoolExecutor(max_workers=1) as pool:
                        saving=pool.submit(save,rights,body)
                        try:
                            deadline=time.monotonic()+8
                            while not ready.exists() and not saving.done() and time.monotonic()<deadline:
                                time.sleep(.02)
                            check(ready.exists(),'shared image edit reached the publication boundary')
                            assert_image('independent page still public during edit',(200,200))
                            assert_image('unrelated private image during edit',(401,401),'aclprivate')
                        finally:
                            pause.unlink()
                        saving.result()
                    ready.unlink()
                    assert_image('independent page still public after edit',(200,200))
                save('','[aclimage]')
                save('','[aclsecond]',page='aclshared')
                # Compare direct and mediated responses while a real editor
                # holds a ticket. Use distinct bytes to detect a wrong fallback.
                assets = [
                    ('aclmark', 'f', 'svg', b'<svg xmlns="http://www.w3.org/2000/svg"><title>Mark</title></svg>'),
                    ('aclguide', 'd', 'pdf', b'%PDF-1.4\n% Synthetic guide\n%%EOF\n'),
                    ('aclsound', 'v', 'mp3', b'ID3\x04\x00\x00\x00\x00\x00\x00'),
                    ('aclmovie', 'v', 'mp4', b'\x00\x00\x00\x14ftypisom\x00\x00\x00\x00isom'),
                    ('vaclmovie', 'i', 'png', png),
                ]
                for name,kind,extension,payload in assets:
                    post('/u5admin/new2.php?typ='+kind,{'name':name})
                    directory=site/'r'/name
                    directory.mkdir(exist_ok=True)
                    (directory/(name+'_de.'+extension)).write_bytes(payload)
                for page_name in ('aclmediaentry','aclnotice'):
                    post('/u5admin/new2.php?typ=p',{'name':page_name})
                # The poster inherits from the video without a page of its own.
                links='r/aclmark/aclmark_de.svg [aclguide] [aclsound] [aclmovie]'
                save('',links,page='aclmediaentry')

                def check_media(label,expected):
                    errors=[]
                    for name,kind,extension,payload in assets:
                        path='/r/'+name+'/'+name+'_de.'+extension
                        for url,code in zip(('/f.php?f='+path[1:]+'?t=123',path),expected):
                            status,body,_=fetch(apache_port,url)
                            if status!=code or (body!=payload if code==200 else payload in body):
                                errors.append((url,code,status,len(body)))
                    check(not errors,label+' '+str(errors))

                def check_save_boundary(page_name,rights,content,label,during,after):
                    pause.touch()
                    with ThreadPoolExecutor(max_workers=1) as pool:
                        saving=pool.submit(save,rights,content,page=page_name)
                        try:
                            deadline=time.monotonic()+8
                            while not ready.exists() and not saving.done() and time.monotonic()<deadline:
                                time.sleep(.02)
                            check(ready.exists() and not saving.done(),label+' reached the write boundary')
                            check_media(label+' during save',during)
                        finally:
                            pause.unlink()
                        saving.result()
                    ready.unlink()
                    check_media(label+' after save',after)

                check_media('public files before editing',(200,200))
                question='Editorial note: déjà terminé?'
                check_save_boundary('aclnotice','?reader:example;',question,
                                    'unrelated multilingual prose',(200,200),(200,200))
                check_save_boundary('aclnotice','?reader:example;',question+' '+links,
                                    'private references alongside a public source',(200,200),(200,200))
                check_save_boundary('aclmediaentry','',links+' '+question,
                                    'retained references in the edited page',(200,200),(200,200))
                check_save_boundary('aclmediaentry','?reader:example;',links+' '+question,
                                    'last public source becomes private',(503,403),(401,401))

                # A sole public reference survives an ordinary page Rename.
                # Hold the operation after guard selection, before publishing.
                rename=site/'u5admin/resource-rename.inc.php'
                source=rename.read_text()
                planned="u5RenameStorageCheckpoint('rename:planned');"
                assert source.count(planned)==1
                rename.write_text(source.replace(planned,planned+"""
        if (is_file($root.'/fixture-pause')) {
            touch($root.'/fixture-pause.ready');
            $until=microtime(true)+12;
            while (is_file($root.'/fixture-pause') && microtime(true)<$until) {usleep(10000);clearstatcache();}
        }"""))
                try:
                    for old,new in [('aclpage','aclrenamed'),('aclrenamed','aclpage')]:
                        pause.touch()
                        with ThreadPoolExecutor(max_workers=1) as pool:
                            moving=pool.submit(post,'/u5admin/rename2.php?name='+old,{'name':new,'ulinks':'yes'})
                            try:
                                deadline=time.monotonic()+8
                                while not ready.exists() and not moving.done() and time.monotonic()<deadline:
                                    time.sleep(.02)
                                check(ready.exists(),'Rename reached its plan checkpoint')
                                assert_image('public image during page Rename',(200,200))
                                assert_image('private image during page Rename',(401,401),'aclprivate')
                            finally:
                                pause.unlink()
                            moving.result()
                        ready.unlink()
                        assert_image('public image after page Rename',(200,200))
                finally:
                    rename.write_text(source)
                for acl,content,label,during,after in [
                    ('','[aclimage] [aclsecond] [aclprivate] [Intégration:aclpage]','adding a second image and an accented link label',(200,200),(200,200)),
                    ('?reader:example;','[aclimage] [aclsecond] [aclprivate] [Intégration:aclpage]','restricting the last public page',(503,403),(401,401)),
                ]:
                    pause.touch()
                    with ThreadPoolExecutor(max_workers=1) as pool:
                        saving=pool.submit(save,acl,content)
                        try:
                            deadline=time.monotonic()+10
                            while not ready.exists() and not saving.done() and time.monotonic()<deadline:
                                time.sleep(.02)
                            check(ready.exists(),label+' reached the access preparation boundary')
                            assert_image(label+' during save',during)
                            if not acl:
                                assert_image('already public image added to another public page during save',(200,200),'aclsecond')
                                assert_image('private image stays protected before the public grant commits',(401,401),'aclprivate')
                            else:
                                assert_image('private image access withdrawal guarded during save',(503,403),'aclprivate')
                        finally:
                            pause.unlink()
                        saving.result()
                    ready.unlink()
                    assert_image(label+' after save',after)
                    assert_image('second image remains independently public after save',(200,200),'aclsecond')
                    assert_image('third image has the expected committed access',after,'aclprivate')
    finally:
        subprocess.run(setup+['cleanup',db],check=True)
