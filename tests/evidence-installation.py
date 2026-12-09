"""Run a clean evidence installation against the disposable CI database and a local mail capture."""
import email
import email.policy
import json
import os
from pathlib import Path
import shutil
import subprocess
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
        attachment, = message.iter_attachments()
        retained = archives.pop(attachment.get_filename())
        assert attachment.get_payload(decode=True) == retained.read_bytes()
    state = json.loads((private / "state/state.json").read_text())
    assert len(state["jobs"]) == 2
    assert all(job["recipients"] == {"records@example.org": "accepted"} for job in state["jobs"].values())
    print("Verified schema migration, SP filter, ZIP password failure, MIME attachments, retrieval, cron and page fallback.")
