#!/usr/bin/env python3
"""Exercise the real feature-only file updater on disposable custom sites."""
import importlib.util
import json
from pathlib import Path
import stat
import subprocess
import sys
import tempfile

ROOT = Path(__file__).resolve().parent.parent
script = ROOT / "scripts/classic-page-tools-rollout.py"
spec = importlib.util.spec_from_file_location("rollout", script)
rollout = importlib.util.module_from_spec(spec)
spec.loader.exec_module(rollout)

with tempfile.TemporaryDirectory() as temporary:
    base = Path(temporary)
    sites = [base / "site-a", base / "site-b"]
    originals = [b"// Custom legacy source: \xe4\xf6\xfc\r\nvar retained=1;", b"// Independent source\nvar retained=2;\n"]
    targets = []
    for site, original in zip(sites, originals):
        (site / "js").mkdir(parents=True)
        target = site / "js/u5_scripts.js"
        target.write_bytes(original)
        target.chmod(0o640)
        targets.append(target)
    backup = base / "private-backup"
    command = [sys.executable, str(script), "--source", str(ROOT / "js/u5_scripts.js"), "--backup-dir", str(backup)]
    for site in sites:
        command += ["--site-root", str(site)]
    def run(arguments=(), success=True):
        result = subprocess.run(command + list(arguments), stdout=subprocess.PIPE, stderr=subprocess.PIPE, universal_newlines=True)
        assert (result.returncode == 0) == success, result.stderr
        return json.loads(result.stdout) if success else result
    dry = run()
    assert not dry["applied"] and all(s["changed"] for s in dry["sites"])
    assert not backup.exists()
    assert [p.read_bytes() for p in targets] == originals
    first = run(["--apply"])
    block = rollout.addendum((ROOT / "js/u5_scripts.js").read_bytes())
    for target, original in zip(targets, originals):
        assert target.read_bytes().startswith(original + b"\n;\n")
        assert target.read_bytes().count(rollout.BEGIN) == 1
        assert stat.S_IMODE(target.stat().st_mode) == 0o640
        assert (backup / (rollout.sha(str(target).encode()) + ".before.js")).read_bytes() == original
    after = [p.read_bytes() for p in targets]
    repeat = run(["--apply"])
    assert not any(s["changed"] for s in repeat["sites"])
    assert [p.read_bytes() for p in targets] == after
    assert json.loads((backup / "manifest.json").read_text()) == first
    targets[0].write_bytes(originals[0])
    targets[1].write_bytes(originals[1] + rollout.BEGIN)
    run(["--apply"], success=False)
    assert targets[0].read_bytes() == originals[0]
    targets[1].unlink()
    targets[1].symlink_to(targets[0])
    run(["--apply"], success=False)
    assert targets[0].read_bytes() == originals[0] and targets[1].is_symlink()
    assert rollout.updated(after[0], block) == after[0]
    print("PASS feature-only rollout: dry run, preserved custom/Latin-1/CRLF prefixes, permissions, exact backups, repeat safety and all-source preflight")
