"""Build the public yuba distribution from an exact release and its two published install files."""
import datetime
import hashlib
import io
import re
from pathlib import Path, PurePosixPath
import subprocess
import sys
import urllib.request
import zipfile

TARGET = '64c4fed84a0494adca2e0d0f1ef94df855515c89'
TREE = '28b70ec4ecbeefd059dfabda7dfb49a53a4659a1'
EXTRAS = {
    'config.php': '20f2a67d53b9c1a4a8757bf719725f6b5f4a9157e91f2d8f14224df35ab14eb3',
    'favicon.ico': 'e015996d91462e6bfeada6ff99d12b0bab9d7f397f3a5690f9e1e1d6df7296e1',
}
PUBLIC_ZIPS = (
    'https://yuba.ch/u5cmszip/u5cmszip_en.zip',
    'https://yuba.ch/r/u5cmszip/u5cmszip_en.zip',
    'https://yuba.ch/f.php?f=r%2Fu5cmszip%2Fu5cmszip_en.zip',
)


def git(*args):
    return subprocess.check_output(['git', *args])


def previous_distribution():
    for url in PUBLIC_ZIPS:
        try:
            req = urllib.request.Request(url, headers={'User-Agent': 'u5CMS public distribution build'})
            with urllib.request.urlopen(req, timeout=35) as response:
                data = response.read(32 * 1024 * 1024 + 1)
            if len(data) > 32 * 1024 * 1024:
                raise ValueError('Unexpected public archive size')
            with zipfile.ZipFile(io.BytesIO(data)) as archive:
                names = archive.namelist()
                if len(names) != len(set(names)):
                    raise ValueError('Ambiguous archive members')
                roots = [n[:-len('r/runonce.php')] for n in names
                         if n.endswith('r/runonce.php') and all(n[:-len('r/runonce.php')] + f in names for f in EXTRAS)]
                if len(roots) != 1:
                    raise ValueError('Cannot identify the distribution root')
                prefix = roots[0]
                if prefix and (not prefix.endswith('/') or len(PurePosixPath(prefix).parts) != 1 or
                               prefix.startswith('/') or '..' in PurePosixPath(prefix).parts or '\\' in prefix):
                    raise ValueError('Unexpected distribution root')
                extras = {}
                for name, expected in EXTRAS.items():
                    item = archive.getinfo(prefix + name)
                    if item.file_size > 65536:
                        raise ValueError('Unexpected distribution member size')
                    body = archive.read(item)
                    if hashlib.sha256(body).hexdigest() != expected:
                        raise ValueError('Published install file differs from the verified baseline: ' + name)
                    extras[name] = body
                readme = archive.read(prefix + 'README.md').splitlines()[0]
                version = re.fullmatch(rb'# u5CMS ([0-9]+(?:[.][0-9]+)+)', readme)
                if not version:
                    raise ValueError('Cannot identify the publicly served distribution version')
                print('Public distribution at build time:', version.group(1).decode(), len(data),
                      'bytes, SHA-256', hashlib.sha256(data).hexdigest(), flush=True)
                return prefix.replace('12.10.27', '12.10.28'), extras
        except (OSError, ValueError, zipfile.BadZipFile) as error:
            print('Distribution source:', type(error).__name__, str(error), flush=True)
    raise RuntimeError('The published install files could not be verified.')


def blob_id(data):
    return hashlib.sha1(b'blob ' + str(len(data)).encode() + b'\0' + data).hexdigest()


assert git('rev-parse', TARGET + '^{tree}').decode().strip() == TREE
prefix, extras = previous_distribution()
entries = {}
for record in git('ls-tree', '-r', '-t', '-z', TARGET).split(b'\0'):
    if not record:
        continue
    meta, path = record.split(b'\t', 1)
    mode, kind, oid = meta.decode().split()
    name = path.decode('utf-8')
    assert kind in ('tree', 'blob') and name not in EXTRAS
    assert not name.startswith('/') and '..' not in PurePosixPath(name).parts and '\\' not in name
    entries[name + ('/' if kind == 'tree' else '')] = (int(mode, 8), oid, kind)

stamp = int(git('show', '-s', '--format=%ct', TARGET).strip())
date = datetime.datetime.fromtimestamp(stamp, datetime.timezone.utc).timetuple()[:6]
output = Path(sys.argv[1])
expected = {}


def add(archive, name, mode, content, oid=None):
    info = zipfile.ZipInfo(prefix + name, date)
    info.create_system = 3
    is_dir = info.filename.endswith('/')
    info.external_attr = ((0o40755 if is_dir else mode) << 16) | (16 if is_dir else 0)
    archive.writestr(info, content, compress_type=zipfile.ZIP_STORED if is_dir else zipfile.ZIP_DEFLATED,
                     compresslevel=9)
    expected[info.filename] = oid


with zipfile.ZipFile(output, 'x') as archive:
    if prefix:
        add(archive, '', 0o40755, b'')
    for name, (mode, oid, kind) in entries.items():
        if kind == 'tree':
            add(archive, name, mode, b'')
        else:
            body = git('cat-file', 'blob', oid)
            add(archive, name, mode, body, oid)
    for name, body in extras.items():
        add(archive, name, 0o100644, body, blob_id(body))

with zipfile.ZipFile(output) as archive:
    assert archive.testzip() is None
    assert len(archive.namelist()) == len(expected) and set(archive.namelist()) == set(expected)
    for name, oid in expected.items():
        if oid:
            assert blob_id(archive.read(name)) == oid, name
    for name, sha in EXTRAS.items():
        assert hashlib.sha256(archive.read(prefix + name)).hexdigest() == sha
    runonce = hashlib.sha256(archive.read(prefix + 'r/runonce.php')).hexdigest()
    print('Verified', len(expected), 'archive entries and r/runonce.php SHA-256', runonce)
print('Distribution ZIP:', output.name, output.stat().st_size, 'bytes, SHA-256', hashlib.sha256(output.read_bytes()).hexdigest())
