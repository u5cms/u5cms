#!/usr/bin/env python3
"""Run thumb.php itself in isolated CLI fixtures; no listener or real auth data.

Usage: python3 tests/thumbnail-original-quality.py --php /path/to/php --source DIR
DIR must contain thumb.php and filecache.inc.php. PHP GD is required.
"""
import argparse
import email.utils
import hashlib
import json
from pathlib import Path
import shutil
import struct
import subprocess
import tempfile
from urllib.parse import urlencode


def image_size(raw):
    if raw.startswith(b'\x89PNG\r\n\x1a\n'):
        return list(struct.unpack('>II', raw[16:24]))
    if not raw.startswith(b'\xff\xd8'):
        return None
    at = 2
    while at < len(raw):
        if raw[at] != 255:
            return None
        while raw[at] == 255:
            at += 1
        marker = raw[at]
        at += 1
        if marker in (0xD8, 0xD9) or 0xD0 <= marker <= 0xD7:
            continue
        size = struct.unpack('>H', raw[at:at + 2])[0]
        if marker in (0xC0, 0xC1, 0xC2):
            height, width = struct.unpack('>HH', raw[at + 3:at + 7])
            return [width, height]
        at += size
    return None


def run(php, source):
    cases = [
        dict(name='larger_box', params={'w': 2000, 'h': 2000}, original=True),
        dict(name='same_box', params={'w': 200, 'h': 200}, original=True),
        dict(name='same_width', params={'w': 200}, original=True),
        dict(name='same_height', params={'h': 100}, original=True),
        dict(name='downsize', params={'w': 100, 'h': 100}, dimensions=[100, 50]),
        dict(name='explicit_single_upscale', params={'w': 400}, dimensions=[400, 200]),
        dict(name='square', params={'w': 80, 'h': 80, 'sq': 1}, dimensions=[80, 80]),
        dict(name='crop_handler', params={'w': 2000, 'h': 2000, 'ed': 1}, body=b'CROP_ROUTE'),
        # The existing no-size and PNG routes append the legacy closing-tag whitespace.
        dict(name='no_dimension', params={}, body=b' \n'),
        dict(name='private_denied', params={'w': 2000, 'h': 2000}, private=True, status=401, body=b'FIXTURE_DENIED'),
        dict(name='private_allowed', params={'w': 2000, 'h': 2000}, private=True, auth=True, original=True),
        dict(name='renderer_changed', params={'w': 2000, 'h': 2000}, modified_since=1700000000, original=True),
        dict(name='renderer_cached', params={'w': 2000, 'h': 2000}, modified_since=1700000200, status=304, body=b''),
        dict(name='private_conditional_denied', params={'w': 2000, 'h': 2000}, private=True, modified_since=1700000200, status=401, body=b'FIXTURE_DENIED'),
        dict(name='png', params={'w': 2000, 'h': 2000}, suffix='png', original=True, legacy_suffix=True),
        dict(name='uppercase_jpeg', params={'w': 2000, 'h': 2000}, suffix='JPG', original=True),
    ]
    results = []
    with tempfile.TemporaryDirectory(prefix='u5-thumbnail-quality-') as directory:
        fixture = Path(directory)
        for name in ['thumb.php', 'filecache.inc.php']:
            shutil.copyfile(str(source / name), str(fixture / name))
        (fixture / 'connect.inc.php').write_text("""<?php
$stdimagequality=80;
$_GET['ed']=$_GET['ed'] ?? 0;
$_GET['sq']=$_GET['sq'] ?? 0;
function u5ProhibTravers($file,$base) { return $file; }
function tnuoc($items) { return count($items); }
""", encoding='utf-8')
        (fixture / 'mime.inc.php').write_text("<?php $m=['png'=>'image/png'];\n", encoding='utf-8')
        (fixture / 'thumbcrop.inc.php').write_text("<?php echo 'CROP_ROUTE'; exit;\n", encoding='utf-8')
        (fixture / 'ft.idn.inc.php').write_text("""<?php
if (($_SERVER['HTTP_X_FIXTURE_AUTH'] ?? '') !== 'allow') {
    http_response_code(401); echo 'FIXTURE_DENIED'; exit;
}
""", encoding='utf-8')
        for folder in ['public', 'private']:
            (fixture / 'r' / folder).mkdir(parents=True)
        (fixture / 'r/private/.htpasswd').write_text('isolated fixture only\n', encoding='utf-8')
        generator = """$i=imagecreatetruecolor(200,100);
for($y=0;$y<100;$y++){for($x=0;$x<200;$x++){
$c=imagecolorallocate($i,($x*3+$y)%256,($y*5+$x)%256,($x+$y*2)%256);imagesetpixel($i,$x,$y,$c);}}
imagestring($i,3,8,8,'Example',imagecolorallocate($i,255,255,255));
imagejpeg($i,$argv[1].'/r/public/input.jpg',96);
imagepng($i,$argv[1].'/r/public/input.png');"""
        creation = subprocess.run([php, '-r', generator, str(fixture)], stdout=subprocess.PIPE,
                                  stderr=subprocess.PIPE, timeout=15)
        if creation.returncode or creation.stderr:
            raise RuntimeError(creation.stderr.decode('utf-8', 'replace'))
        original = (fixture / 'r/public/input.jpg').read_bytes()
        png = (fixture / 'r/public/input.png').read_bytes()
        (fixture / 'r/private/input.jpg').write_bytes(original)
        (fixture / 'r/public/input.JPG').write_bytes(original)
        import os
        for path in (fixture / 'r').rglob('*'):
            if path.is_file():
                os.utime(str(path), (1700000000, 1700000000))
        os.utime(str(fixture / 'thumb.php'), (1700000100, 1700000100))
        runner = """parse_str($argv[1],$_GET);
$_SERVER=array_merge($_SERVER,json_decode($argv[2],true));
register_shutdown_function(function(){fwrite(STDERR,'U5_FIXTURE_STATUS '.json_encode(['status'=>http_response_code() ?: 200])."\\n");});
ob_start();require 'thumb.php';"""
        for case in cases:
            params = dict(case['params'])
            params['f'] = 'r/' + ('private' if case.get('private') else 'public') + '/input.' + case.get('suffix', 'jpg')
            server = {'REQUEST_METHOD': 'GET'}
            if case.get('auth'):
                server['HTTP_X_FIXTURE_AUTH'] = 'allow'
            if case.get('modified_since'):
                server['HTTP_IF_MODIFIED_SINCE'] = email.utils.formatdate(case['modified_since'], usegmt=True)
            process = subprocess.run([php, '-d', 'display_errors=stderr', '-d', 'error_reporting=32767',
                                      '-r', runner, urlencode(params), json.dumps(server)], cwd=str(fixture),
                                     stdout=subprocess.PIPE, stderr=subprocess.PIPE, timeout=15)
            lines = process.stderr.decode('utf-8', 'replace').splitlines()
            status_line = [line for line in lines if line.startswith('U5_FIXTURE_STATUS ')]
            status = json.loads(status_line[-1].split(' ', 1)[1])['status'] if status_line else None
            warnings = [line for line in lines if not line.startswith('U5_FIXTURE_STATUS ')]
            body = process.stdout
            source_original = png if case.get('suffix') == 'png' else original
            expected_original = source_original + (b' \n' if case.get('legacy_suffix') else b'')
            good = not process.returncode and not warnings and status == case.get('status', 200)
            if case.get('original'):
                good = good and body == expected_original
            if 'body' in case:
                good = good and body == case['body']
            if 'dimensions' in case:
                good = good and image_size(body) == case['dimensions']
            results.append(dict(case=case['name'],passed=bool(good),status=status,
                                dimensions=image_size(body),bytes=len(body),sha256=hashlib.sha256(body).hexdigest(),
                                original_bytes=body == source_original,warnings=warnings))
    return dict(passed=sum(x['passed'] for x in results),failed_cases=[x['case'] for x in results if not x['passed']],cases=results)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--php', default=shutil.which('php'))
    parser.add_argument('--source', type=Path, default=Path(__file__).resolve().parents[1])
    args = parser.parse_args()
    if not args.php:
        parser.error('PHP CLI with GD is required')
    result = run(args.php, args.source.resolve())
    print(json.dumps(result, indent=2))
    return 0 if not result['failed_cases'] else 1


if __name__ == '__main__':
    raise SystemExit(main())
