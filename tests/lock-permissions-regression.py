#!/usr/bin/env python3
"""Real non-root PHP locks: read-only files, contention, process death and index completion."""
from pathlib import Path
import fcntl
import json
import os
import select
import shutil
import signal
import stat
import subprocess
import tempfile
import time

repo = Path(__file__).resolve().parent.parent
source = Path(os.environ.get('U5_LOCK_SOURCE_ROOT', repo)).resolve()
php = [os.environ.get('U5_TEST_PHP', 'php')]
php += json.loads(os.environ.get('U5_TEST_PHP_ARGS', '[]'))
expected = set(filter(None, os.environ.get('U5_LOCK_EXPECT_FAILURES', '').split(',')))
checks = 0
failures = set()
identity = None
if os.geteuid() == 0:
    import pwd
    account = pwd.getpwnam('nobody')
    identity = (account.pw_uid, account.pw_gid)


def check(value, message):
    global checks
    checks += 1
    if not value:
        raise AssertionError(message)


def child_identity():
    if identity:
        os.setgroups([])
        os.setgid(identity[1])
        os.setuid(identity[0])


def writable(path):
    if identity:
        os.chown(path, *identity)


with tempfile.TemporaryDirectory(prefix='u5-lock-access-') as temporary:
    temp = Path(temporary)
    temp.chmod(0o755)
    application = temp / 'application'
    shutil.copytree(source, application, ignore=shutil.ignore_patterns('.git', 'tests', 'qa'))
    for directory, folders, files in os.walk(application):
        Path(directory).chmod(0o755)
        for name in files:
            path = Path(directory) / name
            if not path.is_symlink():
                path.chmod(0o644)
    worker = temp / 'worker.php'
    writable(application / 'fileversions')
    shutil.copyfile(repo / 'tests/lock-permissions-worker.php', worker)
    worker.chmod(0o644)
    kinds = {
        'rename-storage': 'codeassets-12.11.0.lock.php',
        'rename-gate': 'resource-rename.lock.php',
        'provision': 'provision.lock',
        'index-named': 'indexerrunning.txt',
        'index-full': 'indexerrunning.txt',
    }
    for kind, filename in kinds.items():
        site = temp / kind
        state = site / 'fileversions'
        state.mkdir(parents=True)
        writable(site)
        writable(state)
        path = state / filename
        initial = b'0' if kind.startswith('index-') else b'<?php exit; ?>\n'
        path.write_bytes(initial)
        path.chmod(0o444)
        original = path.stat()
        command = php + [str(worker), str(application), str(site), kind]

        def run(operation='once'):
            return subprocess.run(command + [operation], capture_output=True, text=True,
                                  preexec_fn=child_identity, timeout=15)

        result = run('complete' if kind == 'index-full' else 'once')
        if result.returncode:
            failures.add(kind)
            print(f'COUNTEREXAMPLE {kind}: {result.stderr.strip()}')
            continue
        check(result.stdout == 'OK\n', f'{kind}: normal operation completes')
        check(path.read_bytes() == initial, f'{kind}: mutex bytes are unchanged')
        check(path.stat().st_ino == original.st_ino, f'{kind}: the locked inode is retained')
        check(stat.S_IMODE(path.stat().st_mode) == 0o444, f'{kind}: no chmod workaround')
        check(path.stat().st_uid == original.st_uid, f'{kind}: no chown workaround')
        if kind == 'index-full':
            check((state / 'lastindex.txt').exists(), 'full index publishes its successful watermark')
            check(not (state / 'indexer-progress.php').exists(), 'full index finalises its checkpoint')
        with path.open('rb') as held:
            fcntl.flock(held, fcntl.LOCK_EX | fcntl.LOCK_NB)
            result = run()
            check(result.returncode == 0 and result.stdout == 'BUSY\n',
                  f'{kind}: a read-only external holder excludes PHP')
        process = subprocess.Popen(command + ['hold'], stdin=subprocess.PIPE,
                                   stdout=subprocess.PIPE, stderr=subprocess.PIPE,
                                   text=True, preexec_fn=child_identity)
        try:
            check(bool(select.select([process.stdout], [], [], 10)[0]), f'{kind}: holder starts')
            check(process.stdout.readline() == 'READY\n', f'{kind}: PHP owns the mutex')
            with path.open('rb') as contender:
                try:
                    fcntl.flock(contender, fcntl.LOCK_EX | fcntl.LOCK_NB)
                except BlockingIOError:
                    pass
                else:
                    raise AssertionError(f'{kind}: PHP failed to exclude a competing process')
            result = run()
            check(result.returncode == 0 and result.stdout == 'BUSY\n', f'{kind}: PHP excludes PHP')
            process.kill()
            process.wait(timeout=5)
            with path.open('rb') as released:
                fcntl.flock(released, fcntl.LOCK_EX | fcntl.LOCK_NB)
            check(True, f'{kind}: SIGKILL releases the existing inode')
        finally:
            if process.poll() is None:
                process.kill()
                process.wait(timeout=5)
            process.stdin.close()
            process.stdout.close()
            process.stderr.close()
        if kind != 'index-full':
            path.chmod(0o644)
            path.write_bytes(b'')
            path.chmod(0o444)
            result = run()
            check(result.returncode == 0 and result.stdout == 'OK\n', f'{kind}: empty read-only mutex works')
            check(path.read_bytes() == b'', f'{kind}: no attempted guard write through read-only handle')
            path.unlink()
            result = run()
            check(result.returncode == 0 and result.stdout == 'OK\n', f'{kind}: missing mutex is created normally')
    check(failures == expected, f'Unexpected failures: actual={sorted(failures)}, expected={sorted(expected)}')
    print(f'PASS: {checks} native lock access/concurrency checks; historical failures: {sorted(failures)}')
