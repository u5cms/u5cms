from pathlib import Path
from importlib import import_module
import email, email.policy, http.client, http.server, json, os, re, shutil, signal, socket, ssl, subprocess, tempfile, threading, time

root = Path(os.environ.get('U5_DOCUMENTATION_SOURCE', Path(__file__).resolve().parent.parent)).resolve()
lab = Path(__file__).resolve().parent
php = [os.environ.get('U5_TEST_PHP', 'php'), '-d', 'mysqli.default_port=' + os.environ['U5CMS_TEST_PORT']]
os.environ['U5CMS_FIXTURE_PASSWORD'] = __import__('secrets').token_urlsafe(36)

subprocess.run(php + [str(lab / 'core-script.php')], check=True)

def port():
    with socket.socket() as probe:
        probe.bind(('127.0.0.1', 0))
        return probe.getsockname()[1]

with tempfile.TemporaryDirectory(prefix='u5-documentation-') as temporary:
    directory = Path(temporary)
    output = Path(os.environ.get('U5_DOCUMENTATION_OUTPUT', directory/'evidence'))
    output.mkdir(parents=True,exist_ok=True)
    site = directory / 'site'
    shutil.copytree(root, site, ignore=shutil.ignore_patterns('.git','tests'))
    fixture = json.loads(subprocess.check_output(php+[str(root/'tests/rename-web-fixture.php'),str(site)],cwd=site,text=True))
    # Capture the actual SMTP envelopes and MIME messages from the serial-mail exercise.
    mailbox = directory / 'mailbox'
    mailbox.mkdir()
    def capture_message(wire):
        with tempfile.NamedTemporaryFile(dir=mailbox, suffix='.eml', delete=False) as capture:
            capture.write(wire)
    smtp = import_module('international-email-smtp').Peer(connections=2, accept_timeout=300, on_message=capture_message)
    config = (site/'config.php').read_text(encoding='latin1')
    config += "\n$usesessioninsteadofbasicauth='yes';\n$u5trusteddeviceenabled='yes';\n$u5trusteddeviceusers=array('alice@example.org'=>2,'bob@example.org'=>1);\n"
    config += f"\n$usesmtp='yes';\n$mysmtpoptions=new SmtpOptions(['name'=>'cms.example.org','host'=>'127.0.0.1','port'=>{smtp.port},'connection_class'=>'smtp']);\n"
    # Exercise both documented dispatch methods in the two existing browser runs.
    paced_mail = os.environ.get('U5_TEST_ENGINE') == 'firefox'
    if paced_mail:
        config += "\n$serialmailmethod=1;\n$minimumwaitingbetweenserialmailcroncallinseconds=4;\n"
    (site/'config.php').write_text(config,encoding='latin1')
    setup = """
        $_SERVER['REQUEST_URI'] = '/';
        $_SERVER['HTTP_HOST'] = 'localhost';
        require 'connect.inc.php';
        mysql_query("UPDATE accounts SET email='alice@example.org' WHERE id=1");
        foreach (['bob@example.org', 'charlie@example.org'] as $email) {
            mysql_query("INSERT INTO accounts(email,pw,accadmin) SELECT '$email',pw,0 FROM accounts WHERE id=1");
        }
        mkdir('r/workshopmap');
        // Make the original wider than either viewport so the viewer can zoom to actual size.
        $map = imagecreatetruecolor(2000, 1125);
        if (!imagejpeg($map, 'r/workshopmap/workshopmap_de.jpg')) throw new RuntimeException('Cannot create test image');
        if (!mysql_query("INSERT INTO resources (name,typ,content_1,content_2,title_1,title_2,desc_1,desc_2,logins,lastmut)
            VALUES ('workshopmap','i','North entrance','North entrance','Workshop map','Workshop map','Map caption','Map caption','',UNIX_TIMESTAMP())"))
            throw new RuntimeException(mysql_error());
    """
    subprocess.run(php+['-r',setup],cwd=site,check=True,stdout=subprocess.DEVNULL)
    lesson = "[[[[A small workshop]]]]\nUse [b]precise words[/] and [i]short sentences[/].\n[[[Reusable content]]]\n[$$$:docfragment]\n[Open the fragment:docfragment]\n[h:]<p id=\"literal-markers\">&#91;b&#93;Keep these markers&#91;/&#93;</p><section id=\"included-html\">[$$$:docfragment]</section>[:h]"
    form = "[fo:]\n[fi:]\n[le:]Workshop registration[:le]\n[h:]\n<input type=\"hidden\" name=\"thanks\" value=\"documentationSaved()\">\n<input type=\"hidden\" name=\"in2my\" value=\"off\">\n<input type=\"hidden\" name=\"em2cu\" value=\"off\">\n<input type=\"hidden\" name=\"em2me\" value=\"off\">\n<label for=\"participant\">Your name</label><input id=\"participant\" name=\"participant_mandatory\">\n<button type=\"submit\">Register for the workshop</button>\n<p id=\"submission-status\"></p>\n<script>function documentationSaved(){document.getElementById('submission-status').textContent='Your registration was saved.';}</script>\n[:h]\n[:fi]\n[:fo]"
    pages={'doclesson':['First-language version.',lesson], 'docfragment':['A reusable opening.','A reusable opening.'], 'docfallback':['Fallback text from the first language.',''], 'docform':[form,form], 'docsearch':['A search exercise.','The atlasquartz workshop begins here.']}
    maps = '\n'.join('[' + ':' * count + 'workshopmap]' for count in range(6))
    pages['docimagezoom'] = [maps, maps]
    # Run each exercise from the same page sources that readers copy from the handbook.
    example_pages = {}
    for guide in ('dat.md', 'dat/parameters.md', 'forms/survey-results.md', 'forms/manage-entries.md', 'forms/multipage-surveys.md',
                  'questionnaires.md', 'forms/gfdf.md', 'calendar.md', 'dat/recipes.md'):
        handbook = (root/'docs'/guide).read_text(encoding='utf-8')
        example_pages.update(re.findall(r'^### `([a-z]+)`\n\n```text\n(.*?)\n```$', handbook, re.MULTILINE | re.DOTALL))
    expected_pages = {'courseentry', 'courses', 'coursedetail', 'mycourses', 'mycourse', 'datcheck',
                      'workshoppoll', 'pollresults', 'polltitles', 'loanentry', 'myloans', 'timepreference',
                      'youremail', 'workshopchoice', 'workshopformat', 'workshopthanks',
                      'workshopevaluation', 'evaluationthanks', 'evaluationreport', 'evaluationdat',
                      'evententry', 'eventsaved', 'events'}
    if set(example_pages) != expected_pages:
        raise ValueError('Expected the named page sources in the DAT and form guides')
    for name, source in example_pages.items():
        copy = root/'docs/examples/pages'/(name+'.txt')
        if copy.read_text(encoding='utf-8').rstrip('\n') != source:
            raise ValueError('Downloadable page source differs from the tutorial: '+name)
    pages.update({name: [source, source, True] for name, source in example_pages.items()
                  if not (os.environ.get('U5_DOCUMENTATION_ILLUSTRATIONS')
                          and name in {'workshopevaluation', 'evaluationthanks'})})
    insert = """
        $_SERVER['REQUEST_URI'] = '/';
        $_SERVER['HTTP_HOST'] = 'localhost';
        require 'connect.inc.php';
        foreach (json_decode($argv[1], true) as $name => $page) {
            $name = mysql_real_escape_string($name);
            $first = mysql_real_escape_string($page[0]);
            $second = mysql_real_escape_string($page[1]);
            $logins = empty($page[2]) ? '' : '?';
            $modified = time();
            $saved = mysql_query("INSERT INTO resources (name,typ,content_1,content_2,title_1,title_2,logins,lastmut)
                VALUES ('$name','p','$first','$second','$name','$name','$logins',$modified)");
            if (!$saved) throw new RuntimeException(mysql_error());
        }
    """
    subprocess.run(php + ['-r', insert, json.dumps(pages)], cwd=site, check=True, stdout=subprocess.DEVNULL)
    router = directory/'router.php'
    router.write_text("<?php $_SERVER['HTTPS']='on'; return false;\n")
    subprocess.run(['openssl','req','-x509','-newkey','rsa:2048','-nodes','-keyout',str(directory/'key.pem'),'-out',str(directory/'cert.pem'),'-days','1','-subj','/CN=localhost','-addext','subjectAltName=DNS:localhost,IP:127.0.0.1'],check=True,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
    class Proxy(http.server.BaseHTTPRequestHandler):
        # Keep browser connections open across frames and chart assets. Each
        # response has an explicit length, even when PHP closes its own socket.
        protocol_version = "HTTP/1.1"
        timeout = 30
        def log_message(self,*args): pass
        def handle_request(self):
            connection=http.client.HTTPConnection('127.0.0.1',backend_port,timeout=20)
            length=int(self.headers.get('Content-Length','0'))
            body=self.rfile.read(length) if length else None
            headers={k:v for k,v in self.headers.items() if k.lower() not in ['connection','accept-encoding']}
            headers['X-Forwarded-Proto']='https'
            try:
                connection.request(self.command,self.path,body,headers)
                response=connection.getresponse();data=response.read()
                self.send_response(response.status)
                for key,value in response.getheaders():
                    if key.lower() not in ['connection','transfer-encoding','content-length']:self.send_header(key,value)
                self.send_header('Content-Length',str(len(data)));self.end_headers();self.wfile.write(data)
            finally:connection.close()
        do_GET=handle_request
        do_POST=handle_request
    proxy=http.server.ThreadingHTTPServer(('127.0.0.1',0),Proxy)
    tls_port=proxy.server_port
    with (site/'config.php').open('a', encoding='latin1') as fixture_config:
        fixture_config.write(f"\n$canonicalprotocolanddomain='https://localhost:{tls_port}';\n")
    backend_port = port()
    server_log=(directory/'php.log').open('wb')
    server_environment = os.environ.copy()
    if os.environ.get('U5_DOCUMENTATION_ILLUSTRATIONS'):
        server_environment['PHP_CLI_SERVER_WORKERS'] = '4'
    server=subprocess.Popen(php+['-d','opcache.enable=0','-S','127.0.0.1:'+str(backend_port),'-t',str(site),str(router)],cwd=site,stdout=server_log,stderr=server_log,env=server_environment,start_new_session=True)
    tls=ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER);tls.load_cert_chain(directory/'cert.pem',directory/'key.pem')
    # Handshake on the first read in each worker. A speculative TCP connection
    # must not block the accept loop while a chart loads its nested frame.
    proxy.socket=tls.wrap_socket(proxy.socket,server_side=True,do_handshake_on_connect=False)
    thread=threading.Thread(target=proxy.serve_forever,daemon=True);thread.start()
    try:
        for _ in range(100):
            try:
                with socket.create_connection(('127.0.0.1',backend_port),timeout=1):break
            except OSError:time.sleep(.05)
        # Hold one connection before its TLS handshake. An independent HTTPS
        # request must still receive the exact chart image from the fixture.
        client = ssl.create_default_context(cafile=str(directory/'cert.pem'))
        with socket.create_connection(proxy.server_address, timeout=5) as pending:
            request = http.client.HTTPSConnection('127.0.0.1', tls_port, timeout=5, context=client)
            try:
                request.request('GET', '/images/blackpx.gif')
                response = request.getresponse()
                expected = (site/'images/blackpx.gif').read_bytes()
                assert response.status == 200 and response.read() == expected
                # A subsequent request must reuse the same TLS connection.
                first_socket = request.sock
                request.request('GET', '/images/blackpx.gif')
                response = request.getresponse()
                assert response.status == 200 and response.read() == expected
                assert first_socket is not None and request.sock is first_socket, 'Handbook proxy closed the connection'
            finally:
                request.close()
            with client.wrap_socket(pending, server_hostname='127.0.0.1'):
                pass
        print('PASS parallel handbook requests during a pending TLS handshake')
        environment=os.environ.copy();environment.update({'U5_DOCUMENTATION_SOURCE':str(root),'U5_DOCUMENTATION_SITE':str(site),'U5_DOCUMENTATION_MAILBOX':str(mailbox),'U5_DOCUMENTATION_ORIGIN':'https://localhost:'+str(tls_port),'U5_DOCUMENTATION_OUTPUT':str(output)})
        environment['U5_DOCUMENTATION_MAIL_MODE'] = 'paced' if paced_mail else 'direct'
        subprocess.run(['node', str(lab/'documentation-dat.cjs')], env=environment, check=True)
        smtp.finish()
        recipients = {'alex+workshop@example.org': ('Alex', 'We will send your joining link.'),
                      'jo@example.org': ('Jo', 'Please meet us at the library.')}
        delivered = set()
        for wire in smtp.messages:
            message = email.message_from_bytes(wire, policy=email.policy.default)
            addresses = message['To'].addresses
            assert len(addresses) == 1 and not message['Cc'] and not message['Bcc']
            address = addresses[0].addr_spec
            name, sentence = recipients[address]
            assert address not in delivered and message['From'].addresses[0].addr_spec == 'workshops@example.org'
            assert str(message['Subject']) == 'Workshop arrangements for ' + name
            for subtype in ('plain', 'html'):
                content = message.get_body(preferencelist=(subtype,)).get_content()
                assert 'Dear ' + name + ',' in content and sentence in content, (address, subtype, content)
                for other, other_sentence in recipients.values():
                    if other != name:
                        assert 'Dear ' + other + ',' not in content and other_sentence not in content
            delivered.add(address)
        assert delivered == set(recipients)
        envelopes = [command.split(':', 1)[1].strip().lower() for command in smtp.commands if command.upper().startswith('RCPT TO:')]
        assert sorted(envelopes) == sorted('<' + address + '>' for address in recipients), envelopes
        print('PASS serial mail transport: two individual envelopes, sender, subjects, plain text and HTML for each recipient')

        # Each independent guide gets fresh rate-limit accounting in this
        # disposable database; deliberate guest denials must not throttle the
        # following guide's otherwise ordinary login form.
        subprocess.run(php+['-r', "$_SERVER['REQUEST_URI']='/';$_SERVER['HTTP_HOST']='localhost';require 'connect.inc.php';if(!mysql_query('DELETE FROM loginattempts'))throw new RuntimeException(mysql_error());"],cwd=site,check=True)
        subprocess.run(['node',str(lab/'documentation-trusted-browser.cjs')],env=environment,check=True)
        print((output/'trusted-browser-observations.json').read_text())
        subprocess.run(['node',str(lab/'documentation-content.cjs')],env=environment,check=True)
        # Compare the affected assets from the last stable version with the same
        # disposable database, picture, browser and viewport. Never alter the checkout.
        if (root/'.git').exists() and (root/'render.inc.php').exists():
            baseline = 'v12.10.56'
            known = subprocess.run(['git','rev-parse','--verify','--quiet',baseline+'^{commit}'],
                                   cwd=root, capture_output=True, text=True)
            if known.returncode and os.environ.get('GITHUB_ACTIONS') == 'true':
                raise RuntimeError('The pan comparison requires the stable tag')
            if not known.returncode:
                assert known.stdout.strip() == 'df7532dce21427ff3f69893bd152ef1c4ebe9b49'
                asset = 'js/u5_scripts.js'
                (site/asset).write_bytes(subprocess.check_output(['git','show',baseline+':'+asset],cwd=root))
                subprocess.run(['node',str(lab/'documentation-content.cjs'),'--check-old-image-pan'],
                               env=environment,check=True)
            else:
                print('Pan comparison unavailable in a checkout without the stable tag')
            baseline = 'v12.10.54'
            known = subprocess.run(['git','rev-parse','--verify','--quiet',baseline+'^{commit}'],
                                   cwd=root, capture_output=True, text=True)
            if known.returncode and os.environ.get('GITHUB_ACTIONS') == 'true':
                raise RuntimeError('The image comparison requires the stable tag')
            if not known.returncode:
                assert known.stdout.strip() == '73f753c0b366aa305eca7a1375100cc5fb8a5ab1'
                for asset in ('render.inc.php','js/u5_scripts.js','js/jquery.fancybox.min.js','js/jquery.fancybox.min.css'):
                    (site/asset).write_bytes(subprocess.check_output(['git','show',baseline+':'+asset],cwd=root))
                subprocess.run(['node',str(lab/'documentation-content.cjs'),'--check-old-image-zoom'],
                               env=environment,check=True)
            else:
                print('Image comparison unavailable in a checkout without the stable tag')
    finally:
        proxy.shutdown();proxy.server_close();os.killpg(server.pid, signal.SIGTERM);server.wait(timeout=10)
        shutil.copyfile(directory/'php.log',output/'documentation-server.log')
        subprocess.run(php+[str(root/'tests/rename-web-fixture.php'),'cleanup',fixture['database']],check=True)
