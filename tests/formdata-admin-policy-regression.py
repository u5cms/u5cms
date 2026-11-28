"""Check the configured backend form-data policy through actual HTTP handlers."""
import base64
import http.client
import http.cookies
import json
import os
from pathlib import Path
import re
import secrets
import shutil
import socket
import subprocess
import tempfile
import time
import urllib.parse

ROOT = Path(__file__).resolve().parents[1]
APPLICATION = Path(os.environ.get('U5_AUDIT_APPLICATION', ROOT))
PHP = [os.environ.get('U5_TEST_PHP', 'php'), '-d', 'opcache.enable=0',
       '-d', 'mysqli.default_port=' + os.environ['U5CMS_TEST_PORT']]
os.environ['U5CMS_FIXTURE_PASSWORD'] = secrets.token_urlsafe(36)
checks = 0

with tempfile.TemporaryDirectory(prefix='u5-formdata-policy-') as directory:
    work = Path(directory)
    site = work / 'site'
    shutil.copytree(APPLICATION, site, ignore=shutil.ignore_patterns('.git', 'tests', 'config.php'))
    fixture_script = ROOT / 'tests/rename-web-fixture.php'
    fixture = json.loads(subprocess.check_output(PHP + [str(fixture_script), str(site)], text=True))
    config = site / 'config.php'
    initial_config = config.read_bytes()
    helper = work / 'query.php'
    helper.write_text('''<?php
$_SERVER['HTTP_HOST']='localhost'; $_SERVER['REQUEST_URI']='/';
require $argv[1].'/config.php';
if ($host!=='127.0.0.1' || !preg_match('/^u5rename_web_[a-f0-9]+$/D',$db)) exit(1);
$c=new mysqli($host,$username,$password,$db); $c->set_charset('utf8mb4');
$r=$c->query($argv[2]); if ($r===false) throw new RuntimeException($c->error);
echo json_encode($r===true ? true : $r->fetch_all(MYSQLI_ASSOC),JSON_THROW_ON_ERROR);
''')

    def sql(query):
        return json.loads(subprocess.check_output(PHP + [str(helper), str(site), query], text=True))

    sql("INSERT INTO accounts(email,pw,accadmin) SELECT 'editor@example.invalid',pw,0 FROM accounts WHERE id=1")
    for name in ['first', 'second']:
        sql("INSERT INTO formdata(formname,headcsv,datacsv,status,notes,lastmut,authuser) "
            "VALUES('adminpolicy','title;','" + name + ";',1,'INITIAL',100,'author@example.invalid')")
    ids = [row['id'] for row in sql("SELECT id FROM formdata WHERE formname='adminpolicy' ORDER BY id")]
    assert len(ids) == 2

    def records():
        return sql("SELECT id,status,HEX(notes) notes,HEX(headcsv) head,HEX(datacsv) data,lastmut,authuser "
                   "FROM formdata WHERE formname='adminpolicy' ORDER BY id")

    def reset():
        sql("UPDATE formdata SET status=1,notes='INITIAL',lastmut=100 WHERE formname='adminpolicy'")

    with socket.socket() as probe:
        probe.bind(('127.0.0.1', 0))
        port = probe.getsockname()[1]
    router = work / 'router.php'
    router.write_text("<?php $_SERVER['HTTPS']='on'; return false;\n")
    log = (work / 'server.log').open('wb')
    server = subprocess.Popen(PHP + ['-S', '127.0.0.1:' + str(port), '-t', str(site), str(router)],
                              cwd=site, stdout=log, stderr=log)

    def request(path, user=None, fields=None, cookies=None):
        headers = {}
        if user is not None:
            auth = user + ':' + os.environ['U5CMS_FIXTURE_PASSWORD']
            headers['Authorization'] = 'Basic ' + base64.b64encode(auth.encode()).decode()
        if cookies:
            headers['Cookie'] = cookies
        body = None
        if fields is not None:
            body = urllib.parse.urlencode(fields, encoding='cp1252')
            headers['Content-Type'] = 'application/x-www-form-urlencoded'
        connection = http.client.HTTPConnection('127.0.0.1', port, timeout=15)
        try:
            connection.request('POST' if fields is not None else 'GET', path, body, headers)
            response = connection.getresponse()
            return response.status, response.read().decode('cp1252'), response.getheaders()
        finally:
            connection.close()

    try:
        for _ in range(100):
            try:
                with socket.create_connection(('127.0.0.1', port), timeout=.2):
                    break
            except OSError:
                time.sleep(.03)
        else:
            raise RuntimeError('The disposable PHP server did not start')

        for mode in ['basic', 'session']:
            for policy in ['yes', 'no', 'unset']:
                current = re.sub(br'\$formdataRqHIADRI\s*=\s*[\'\"][^\'\"]*[\'\"]\s*;', b'', initial_config)
                current += ("\n$usesessioninsteadofbasicauth='" + ('no' if mode == 'basic' else 'yes') + "';\n").encode()
                if policy != 'unset':
                    current += ("$formdataRqHIADRI='" + policy + "';\n").encode()
                config.write_bytes(current)
                for identity in ['auditadmin', 'editor@example.invalid', None]:
                    credentials = {'user': identity} if mode == 'basic' else {}
                    if mode == 'session' and identity is not None:
                        status, _, headers = request('/loginsave.php?u=u5admin/', fields={
                            'u': identity, 'p': os.environ['U5CMS_FIXTURE_PASSWORD']})
                        assert status == 302, (mode, policy, identity, 'session login')
                        jar = http.cookies.SimpleCookie()
                        for key, value in headers:
                            if key.lower() == 'set-cookie':
                                jar.load(value)
                        assert 'u' in jar and 'p' in jar
                        credentials['cookies'] = '; '.join(key + '=' + value.coded_value for key, value in jar.items())
                    token = 'invalid'
                    if identity is not None:
                        status, body, _ = request('/u5admin/new.php?typ=p', **credentials)
                        match = re.search(r'name=["\']u5scrtytknfrfrms["\'][^>]*value=["\']([^"\']+)', body)
                        assert status == 200 and match, (mode, policy, identity, 'actual CSRF form')
                        token = match.group(1)
                    allowed = identity == 'auditadmin' or (identity is not None and policy == 'no')
                    for action in ['status', 'assignment', 'bulk']:
                        reset()
                        before = records()
                        if action == 'status':
                            path = '/u5admin/statussave.php?id=' + ids[0] + '&status=4'
                            fields = None
                        elif action == 'assignment':
                            path = '/u5admin/notesave.php?id=' + ids[0]
                            fields = {'note': "P001 |||\r\n(reviewer@example.invalid); O'Connor"}
                        else:
                            path = '/u5admin/mass.php?n=adminpolicy'
                            fields = {'rowaid': ','.join(ids), 'newstatus': '4', 'u5scrtytknfrfrms': token}
                        status, body, _ = request(path, fields=fields, **credentials)
                        after = records()
                        label = (mode, policy, identity, action)
                        assert 'SQL_a-Query failed' not in body and 'Fatal error' not in body, label
                        if not allowed:
                            assert after == before, (label, 'restricted request changed data')
                        else:
                            assert status in (200, 302), (label, status)
                            expected = json.loads(json.dumps(before))
                            for row in expected:
                                if action == 'bulk' or row['id'] == ids[0]:
                                    if action == 'assignment':
                                        row['notes'] = fields['note'].replace(';', ',.').encode().hex().upper()
                                    else:
                                        row['status'] = '4'
                                        row['lastmut'] = next(value['lastmut'] for value in after if value['id'] == row['id'])
                                        assert int(row['lastmut']) >= 100
                            assert after == expected, (label, 'legitimate operation changed unrelated values')
                        checks += 1
                    if allowed:
                        reset()
                        before = records()
                        request('/u5admin/mass.php?n=adminpolicy', fields={
                            'rowaid': ','.join(ids), 'newstatus': '4', 'u5scrtytknfrfrms': 'invalid'}, **credentials)
                        assert records() == before, (mode, policy, identity, 'bulk CSRF')
                        checks += 1
        print(json.dumps({'status': 'PASS', 'checks': checks, 'authentication': ['basic', 'session'],
                          'policies': ['yes', 'no', 'unset'], 'handlers': ['status', 'assignment', 'bulk']}))
    finally:
        server.terminate()
        server.wait(timeout=10)
        log.close()
        subprocess.run(PHP + [str(fixture_script), 'cleanup', fixture['database']], check=True)
