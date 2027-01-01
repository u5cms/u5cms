"""Run a clean evidence installation against the disposable CI database and a local mail capture."""
import email
import email.policy
import json
import os
from pathlib import Path
import shutil
import subprocess
import sys
import tempfile

ROOT = Path(__file__).resolve().parents[1]
with tempfile.TemporaryDirectory(prefix="u5-box-") as tmp:
    private = Path(tmp)
    site = private / "site"
    site.mkdir()
    for name in ["evidence", "mail"]:
        shutil.copytree(ROOT / name, site / name)
    shutil.copy(ROOT / "form-evidence.inc.php", site)
    (site / "fileversions/box-archives").mkdir(parents=True)
    (site / "fileversions/.htpasswd").write_text("fixture:disabled")
    (private / "state").mkdir()
    (site / "config.php").write_text("""<?php
$base = dirname(__DIR__);
$host = '127.0.0.1';
$username = getenv('U5CMS_TEST_USER') ?: 'root';
$password = getenv('U5CMS_TEST_PASSWORD') ?: '';
$db = getenv('U5_BOX_FIXTURE_DB');
$mymail = 'operator@example.org';
$u5samlsspauthsourcekey = 'fixture-sp';
$u5EvidenceBox = ['enabled'=>is_file($base.'/enabled'),'origin'=>'box.example.org',
    'signing_key'=>str_repeat('x',64),'private'=>$base.'/state','password_file'=>$base.'/password',
    'archive_recipients'=>['records@example.org']];
if (getenv('U5_TEST_TEMPLATE')) {
    $u5EvidenceBox['archive_template'] = file_get_contents(getenv('U5_TEST_TEMPLATE'));
    $u5EvidenceBox['ops_contact'] = 'desk@example.org';
}
require __DIR__.'/evidence/configure.php';
""")
    (site / "index.php").write_text('<?php require __DIR__."/config.php"; echo "fixture";')
    capture = private / "capture"
    capture.write_text('#!/bin/sh\ncat > "$(mktemp "$U5_EVIDENCE_FIXTURE_DIR/received.XXXXXX")"\n')
    capture.chmod(0o700)
    env = dict(os.environ, U5_EVIDENCE_FIXTURE_DIR=tmp)
    subprocess.run(["node", str(ROOT / "tests/evidence-offline.mjs"), tmp, "initialise"], check=True)
    subprocess.run([os.environ.get("U5_TEST_PHP", "php"), str(ROOT / "tests/evidence-installation.php")], env=env, check=True)
    subprocess.run(["node", str(ROOT / "tests/evidence-offline.mjs"), tmp, "recover"], check=True)
    captures = list(private.glob("received.*"))
    archives = {item.name: item for item in (site / "fileversions/box-archives").glob("*.zip")}
    assert len(captures) == len(archives) == 2
    for capture_file in captures:
        message = email.message_from_bytes(capture_file.read_bytes(), policy=email.policy.default)
        assert not list(message.iter_attachments())
        body = message.get_content().replace("\r\n", "\n")
        prefix = "https://box.example.org/ff.php?archive="
        url = body.splitlines()[0]
        assert url.startswith(prefix) and body.startswith(url+"\n\n") and body.count(url) == 1
        retained = archives.pop(url[len(prefix):])
        import hashlib
        assert hashlib.sha256(retained.read_bytes()).hexdigest() in body
        assert (private / "password").read_text().strip() not in body
        if os.getenv("U5_TEST_TEMPLATE"):
            job = next(j for j in json.loads((private / "state/state.json").read_text())["jobs"].values()
                       if j["file"] == retained.name)
            expected = Path(os.environ["U5_TEST_TEMPLATE"]).read_text()
            for key, value in dict(BOX=job["origin"], DATE=job["utc"][:10], CREATED_AT_TZ=job["utc"],
                                   FILENAME=retained.name, DOWNLOAD_URL=url, SHA256=job["sha256"],
                                   OPS_CONTACT="desk@example.org").items():
                expected = expected.replace("{{"+key+"}}", value)
            subject, text = expected.split("\n\n", 1)
            assert str(message["Subject"]) == subject and body.rstrip("\n") == text.rstrip("\n")
    state = json.loads((private / "state/state.json").read_text())
    assert len(state["jobs"]) == 2
    assert all(job["recipients"] == {"records@example.org": "accepted"} for job in state["jobs"].values())
    print("Verified installation, SP filter, ZIP recovery, two link-only messages, cron and fallback.")

    # Use the real fileversions identity check with a disposable configuration.
    import base64
    import http.client
    import re
    for name in ["ff.php", "ft.idn.inc.php", "ft.idn.inc.inc.php", "u5admin/u5idn.inc.php"]:
        (site / name).parent.mkdir(exist_ok=True)
        shutil.copy(ROOT / name, site / name)
    if (ROOT / "request.inc.php").exists():
        shutil.copy(ROOT / "request.inc.php", site)
    helpers = (ROOT / "connect.inc.php").read_bytes().split(b"function pwdhsh(", 1)[1]
    (site / "connect.inc.php").write_bytes(b"""<?php
require __DIR__.'/config.php';
if (is_file(__DIR__.'/request.inc.php')) require_once __DIR__.'/request.inc.php';
$usesessioninsteadofbasicauth = is_file(__DIR__.'/session') ? 'yes' : 'no';
$sticksessiontoip = 'no';
$sessioncookiehashsalt = 'test';
function tnuoc($value) { return count($value); }
function pwdhsh(""" + helpers)
    acl = site / "fileversions/.htpasswd"
    password = os.urandom(12).hex()
    stored = "{SHA}"+base64.b64encode(hashlib.sha1(password.encode()).digest()).decode()
    acl.write_text("reader:"+stored)
    auth = {"Authorization": "Basic "+base64.b64encode(("reader:"+password).encode()).decode()}
    server = subprocess.Popen([os.environ.get("U5_TEST_PHP","php"), "-S", "127.0.0.1:0", "-t", str(site)],
                              cwd=site, stderr=subprocess.PIPE)
    try:
        port = int(re.search(rb"127.0.0.1:(\d+)", server.stderr.readline())[1])
        def request(name, headers=auth, method="GET"):
            conn = http.client.HTTPConnection("127.0.0.1", port, timeout=5)
            conn.request(method,"/ff.php?archive="+name,headers=headers)
            res = conn.getresponse()
            data = res.read()
            conn.close()
            assert not res.getheader("Location")
            return res.status, data

        name = retained.name
        original = retained.read_bytes()
        assert request(name, {})[0] == 401
        assert request(name, {"Authorization":"Basic d3Jvbmc6d3Jvbmc="})[0] == 401
        assert request(name) == (200, original)
        assert request(name, method="HEAD") == (200, b"")
        assert request("%2e%2e%2f"+name)[0] == 404
        unlisted = retained.with_name("box.example.org_cumulative_20000101-000000_12345678.zip")
        unlisted.write_bytes(original)
        assert request(unlisted.name)[0] == 404
        retained.write_bytes(b"changed")
        assert request(name)[0] == 404
        retained.unlink()
        retained.symlink_to(unlisted)
        assert request(name)[0] == 404
        retained.unlink()
        retained.write_bytes(original)
        journal = private / "state/state.json"
        recorded = journal.read_bytes()
        for entry in state["jobs"].values():
            entry["origin"] = "other.example.org"
        journal.write_text(json.dumps(state))
        assert request(name)[0] == 404
        journal.write_bytes(recorded)
        (site / "session").touch()
        assert request(name, {})[0] == 401
        token = hashlib.sha1(("testoperator@example.org127.0.0.1"+os.getenv("U5CMS_TEST_USER","root")
                              +os.getenv("U5CMS_TEST_PASSWORD","")+stored).encode()).hexdigest()
        session = {"Cookie":"u=reader; p="+token}
        assert request(name, session) == (200, original)
        acl.write_text("different:"+stored)
        assert request(name, session)[0] == 401
        acl.unlink()
        assert request(name, session)[0] == 404
        assert len(list(private.glob("received.*"))) == 2 and recorded == journal.read_bytes()
        print("Verified protected archive retrieval, expiry of access, journal binding and no resend.")
    finally:
        server.terminate()
        server.wait(timeout=5)

# Exercise the complete form and attachment path in fresh disposable databases.
subprocess.run([sys.executable, str(ROOT / "tests/evidence-intake.py")], check=True)
