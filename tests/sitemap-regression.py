"""Render the actual sitemap against synthetic, connection-local MariaDB rows."""
import os
from pathlib import Path
import shutil
import subprocess
import tempfile

if not os.environ.get('U5CMS_TEST_PORT', '').isdigit():
    raise SystemExit('Set U5CMS_TEST_PORT for the disposable database.')

root = Path(__file__).resolve().parents[1]
worker = r"""<?php
error_reporting(E_ERROR | E_PARSE);
require 'mysql.php';
if (!mysql_connect('127.0.0.1:'.getenv('U5CMS_TEST_PORT'), getenv('U5CMS_TEST_USER') ?: 'root',
    getenv('U5CMS_TEST_PASSWORD') ?: '') || !mysql_select_db(getenv('U5CMS_TEST_DB') ?: 'test')) {
    throw new RuntimeException('Disposable database unavailable');
}
function checked($sql) {
    if (!mysql_query($sql)) throw new RuntimeException(mysql_error());
}
function tnuoc($items) { return count($items); }
require 'connect.inc.php';
define('PIDVESAexcludes', '');
[$lan1na, $lan2na, $lan3na, $lan4na, $lan5na] = ['de','fr','it','rm','en'];
$slot = (int)$argv[1];
$_GET = ['l'=>['de','fr','it','rm','en'][$slot]];
$doesfindpasswordprotectedcontent = $argv[2];
$doeshideintranetcontenttopublic = 'yes';
$searchenginesqladditionalbooland = "AND name != 'excluded'";
checked("CREATE TEMPORARY TABLE resources (
    name VARCHAR(64), typ CHAR(1) DEFAULT 'p', deleted INT DEFAULT 0, hidden INT DEFAULT 0,
    logins VARCHAR(32) DEFAULT '', title_1 TEXT DEFAULT 'Alpha', title_2 TEXT DEFAULT 'Beta',
    title_3 TEXT DEFAULT 'Gamma', title_4 TEXT DEFAULT 'Delta', title_5 TEXT DEFAULT 'Epsilon',
    search_1 TEXT DEFAULT 'a', search_2 TEXT DEFAULT 'b', search_3 TEXT DEFAULT 'c',
    search_4 TEXT DEFAULT 'd', search_5 TEXT DEFAULT 'e', content_1 MEDIUMTEXT)");
if ($argv[3] !== 'empty') {
    checked("INSERT INTO resources(name,hidden,deleted,logins,typ) VALUES
        ('visible',0,0,'','p'),('protected',0,0,'group:member','p'),('hidden',1,0,'','p'),
        ('removed',0,1,'','p'),('code',0,0,'','c'),('excluded',0,0,'','p'),
        ('!internal',0,0,'','p'),('picture',0,0,'','i')");
    checked("INSERT INTO resources(name,title_1,title_2,title_3,title_4,title_5)
        VALUES('fallback','Fallback','','','','')");
    if ($argv[3] === 'large') {
        for ($i=0; $i<80; $i++) {
            checked("INSERT INTO resources(name,content_1) VALUES ('page$i', REPEAT('x',524288))");
        }
    }
}
require 'u5sys._sitemap.php';
fwrite(STDERR, ' peak='.memory_get_peak_usage(true));
"""
with tempfile.TemporaryDirectory() as tmp:
    work = Path(tmp)
    for name in ('mysql.php', 'u5sys._sitemap.php', 'getfile.inc.php', 'alloc.inc.php'):
        shutil.copyfile(root / name, work / name)
    # Exercise the product's language selection without opening an installed CMS.
    source = (root / 'connect.inc.php').read_bytes()
    start = source.index(b'function def(')
    end = source.index(b'\n}', start) + 2
    (work / 'connect.inc.php').write_bytes(b'<?php\n' + source[start:end])
    (work / 'indexupdate.inc.php').touch()
    failures = []
    (work / 'render.php').write_text(worker)
    for mode, slots in [('normal', range(5)), ('large', [0]), ('empty', [0])]:
        for slot in slots:
            for policy in ('no', 'yes'):
                result = subprocess.run(['php', '-d', 'memory_limit=24M', 'render.php', str(slot),
                                         policy, mode], cwd=work, capture_output=True, timeout=15)
                page = result.stdout.decode('latin1')
                if result.returncode or '<h1>Sitemap</h1>' not in page:
                    failures.append((mode, slot, policy, result.stderr[-300:], page[-520:]))
                    continue
                links = page.count('<h5><a ')
                expected = 0 if mode == 'empty' else 3 + (80 if mode == 'large' else 0)
                if links != expected:
                    raise AssertionError((mode, slot, policy, links, expected))
                if mode != 'empty':
                    language = ('de', 'fr', 'it', 'rm', 'en')[slot]
                    title = ('Alpha', 'Beta', 'Gamma', 'Delta', 'Epsilon')[slot]
                    assert f'?c=visible&amp;l={language}&amp;q=%">{title}</a>' in page
                    assert '?c=fallback&amp;' in page and '>Fallback</a>' in page
                    assert ('?c=protected&amp;' in page) == (policy == 'yes')
                    assert ('?c=picture&amp;' in page) == (policy == 'no')
                    if mode == 'large':
                        assert all(f'?c=page{i}&amp;' in page for i in range(80))
                print(mode, slot, policy, links, result.stderr.decode().strip())
    if failures:
        raise RuntimeError(failures)
