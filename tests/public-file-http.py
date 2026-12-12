"""Exercise public resource redirects and refreshed bytes on loopback only."""
from http.client import HTTPConnection
import os
from pathlib import Path
import shutil
import socket
import subprocess
import sys
import tempfile
import time
from urllib.parse import urlencode

tests = Path(__file__).resolve().parent
root = Path(os.environ.get('U5_MEDIA_SOURCE', tests.parent))
php = os.environ.get('U5_TEST_PHP', 'php')


def get(port, path):
    client = HTTPConnection('127.0.0.1', port, timeout=5)
    try:
        client.request('GET', path)
        response = client.getresponse()
        return response.status, response.getheader('Location'), response.read()
    finally:
        client.close()


def exercise(site, port):
    count = 0
    for mode in ('yes', 'no'):
        (site / 'mode').write_text(mode)
        for name in ('tiles', '!tiles'):
            for language in ('de', 'fr', 'it', 'rm', 'en'):
                path = f'r/{name}/{name}_{language}.svg'
                target = site / path
                target.parent.mkdir(exist_ok=True)
                for stamp in ('1700000123', '1700000124'):
                    data = (f'<svg xmlns="http://www.w3.org/2000/svg">'
                            f'<title>{name} {language} {stamp}</title></svg>').encode()
                    target.write_bytes(data)
                    assert get(port, '/' + path) == (200, None, data)
                    nested = path + '?t=' + stamp
                    for query, suffix in (
                        (urlencode({'f': nested}), '?t=' + stamp),
                        ('f=' + nested, '?t=' + stamp),
                        (urlencode({'f': nested, 's': '267'}), '?t=' + stamp + '&s=267'),
                        (urlencode({'f': path + '?t=1', 't': stamp}), '?t=' + stamp),
                        (urlencode({'f': path}), ''),
                    ):
                        status, location, _ = get(port, '/f.php?' + query)
                        expected = '/' + path + suffix
                        assert (status, location) == (302, expected), (mode, query, status, location, expected)
                        assert get(port, expected) == (200, None, data), expected
                        count += 1
        binary = b'Example download\x00\xff'
        (site / 'r/tiles/example.bin').write_bytes(binary)
        download = '/r/tiles/example.bin'
        assert get(port, '/f.php?f=' + download[1:])[:2] == (302, download)
        assert get(port, download) == (200, None, binary)
    return count


with tempfile.TemporaryDirectory() as folder:
    site = Path(folder)
    (site / 'r').mkdir()
    for filename in ('f.php', 'filecache.inc.php'):
        shutil.copyfile(root / filename, site / filename)
    # Retain the real path guard and request validation. No application database.
    (site / 'connect.inc.php').write_text("""<?php
require_once getenv('U5_SOURCE') . '/myfunctions.inc.php';
$usesessioninsteadofbasicauth = file_get_contents(__DIR__ . '/mode');
""")
    with socket.socket() as probe:
        probe.bind(('127.0.0.1', 0))
        port = probe.getsockname()[1]
    router = []
    if '--browser' in sys.argv:
        # Give only synthetic public SVGs a long lifetime to expose stale redirects.
        (site / 'router.php').write_text("""<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (!preg_match('~^/r/!?tiles/!?tiles_(de|fr|it|rm|en)[.]svg$~D', $path)) return false;
header('Content-Type: image/svg+xml');
header('Cache-Control: public, max-age=3600');
readfile(__DIR__ . $path);
""")
        router = ['router.php']
    with (site / 'server.log').open('w') as log:
        server = subprocess.Popen(
            [php, '-d', 'display_errors=0', '-d', 'log_errors=1', '-d', 'error_reporting=32767',
             '-S', f'127.0.0.1:{port}', *router], cwd=site, env=dict(os.environ, U5_SOURCE=str(root)),
            stdout=log, stderr=log)
        try:
            for _ in range(100):
                if server.poll() is not None:
                    raise RuntimeError('Fixture server stopped during startup')
                try:
                    with socket.create_connection(('127.0.0.1', port), timeout=1):
                        break
                except OSError:
                    time.sleep(.05)
            else:
                raise TimeoutError('Fixture server did not start')
            if router:
                (site / 'mode').write_text('no')
                subprocess.run(['node', tests / 'first-tile-cache.cjs',
                                f'http://127.0.0.1:{port}', site], check=True, timeout=90)
            else:
                count = exercise(site, port)
        finally:
            server.terminate()
            server.wait(timeout=5)
    errors = [line for line in (site / 'server.log').read_text().splitlines()
              if any(label in line for label in ('PHP Warning:', 'PHP Fatal error:', 'PHP Deprecated:'))]
    assert not errors, errors[:3]
    if not router:
        print(f'PASS {count} public image redirects and two binary downloads')
