#!/usr/bin/env python3
"""Exercise f.php itself with an isolated, non-networking bootstrap.

Usage: python3 tests/file-redirect-timestamp.py [--php /path/to/php] [f.php]
The fixture exits at the path guard, before file projection or authentication.
"""
import argparse
import json
from pathlib import Path
import shutil
import subprocess
import tempfile
from urllib.parse import urlencode


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", default=shutil.which("php"))
    parser.add_argument("source", nargs="?", type=Path,
                        default=Path(__file__).resolve().parents[1] / "f.php")
    args = parser.parse_args()
    if not args.php:
        parser.error("PHP CLI is required; use --php to select it")
    source = args.source.resolve().read_bytes()
    file = "r/example/example.svg"
    stamp = "1700000123"
    cases = [
        ("encoded nested timestamp", urlencode({"f": file + "?t=" + stamp}), stamp, None),
        ("legacy nested timestamp", "f=" + file + "?t=" + stamp, stamp, None),
        ("explicit timestamp", urlencode({"f": file, "t": stamp}), int(stamp), None),
        ("explicit timestamp takes precedence", urlencode({"f": file + "?t=1", "t": stamp}), int(stamp), None),
        ("no timestamp", urlencode({"f": file}), "", None),
        ("nested extra parameter", urlencode({"f": file + "?t=" + stamp + "&x=1"}), stamp, None),
        ("zero explicit timestamp", urlencode({"f": file, "t": "0"}), 0, None),
        ("resize parameter retained", urlencode({"f": file + "?t=" + stamp, "s": "267"}), stamp, "267"),
    ]
    failures = []
    with tempfile.TemporaryDirectory(prefix="u5-file-timestamp-") as name:
        fixture = Path(name)
        (fixture / "f.php").write_bytes(source)
        shutil.copyfile(args.source.resolve().parent / 'request.inc.php', fixture / 'request.inc.php')
        (fixture / "connect.inc.php").write_text("""<?php
require_once __DIR__.'/request.inc.php';
function u5ProhibTravers($file, $base) {
    echo json_encode(['timestamp' => $GLOBALS['t'], 'file' => $file,
                      'size' => $_GET['s'] ?? null]);
    exit;
}
""", encoding="utf-8")
        runner = "parse_str($argv[1], $_GET); $_SERVER['QUERY_STRING']=$argv[1]; require 'f.php';"
        for label, query, timestamp, size in cases:
            result = subprocess.run(
                [args.php, "-d", "display_errors=stderr", "-d", "error_reporting=32767",
                 "-r", runner, query], cwd=fixture, stdout=subprocess.PIPE, stderr=subprocess.PIPE, universal_newlines=True, timeout=10)
            expected = {"timestamp": timestamp, "file": file, "size": size}
            try:
                actual = json.loads(result.stdout)
            except json.JSONDecodeError:
                actual = result.stdout
            if result.returncode or result.stderr or actual != expected:
                failures.append({"case": label, "expected": expected, "actual": actual,
                                 "exit_code": result.returncode, "stderr": result.stderr})
    if failures:
        print(json.dumps({"passed": len(cases) - len(failures), "failures": failures}, indent=2))
        return 1
    print(json.dumps({"passed": len(cases), "failures": []}))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
