"""Render both transaction views against a disposable MariaDB table."""
import os
from pathlib import Path
import shutil
import subprocess
import tempfile

root = Path(__file__).resolve().parents[1]
php = os.environ.get('U5_TEST_PHP', 'php')
with tempfile.TemporaryDirectory() as folder:
    site = Path(folder)
    shutil.copyfile(root / 'u5admin/trxlist.php', site / 'trxlist.php')
    for include in ['backendcss.php', 'selfclose.inc.php']:
        (site / include).touch()
    (site / 'connect.inc.php').write_text("""<?php
$viewtrxlistRqHIADRI = 'no';
$db = new mysqli('127.0.0.1', getenv('U5CMS_TEST_USER') ?: 'root',
    getenv('U5CMS_TEST_PASSWORD') ?: '', getenv('U5CMS_TEST_DB') ?: 'test',
    (int)getenv('U5CMS_TEST_PORT'));
function mysql_query($sql) {
    if (!str_starts_with(ltrim($sql), 'SELECT ')) throw new Exception('Unexpected write');
    return $GLOBALS['db']->query($sql);
}
function mysql_num_rows($result) { return $result->num_rows; }
function mysql_fetch_array($result) { return $result->fetch_assoc(); }
""")
    (site / 'render.php').write_text(r"""<?php
require_once 'connect.inc.php';
$db->query('CREATE TEMPORARY TABLE trxlog(id INT PRIMARY KEY, ts INT, operator VARCHAR(20), trx VARCHAR(255), ip VARCHAR(20))');
$events = ['expired  (3)', 'resetrq x', 'reseted x', 'notreseted x',
           'edit x', 'edit expired', 'expired (1)', 'reset page'];
foreach ($events as $key => $text) {
    $id = 10 + 2 * $key;
    $db->query("INSERT INTO trxlog VALUES($id,1,'test','$text','')");
}
function snapshot() {
    return $GLOBALS['db']->query('SELECT * FROM trxlog ORDER BY id')->fetch_all();
}
$before = snapshot();
foreach (['all', 'without-resets', 'all'] as $view) {
    $_GET = ['view' => $view];
    ob_start();
    include 'trxlist.php';
    $output = ob_get_clean();
    preg_match_all('~</a>([0-9]+)~', $output, $matches);
    $filtered = $view === 'without-resets';
    $expected = $filtered ? [1,2,3] : range(24,10,-2);
    if (array_map('intval', $matches[1]) !== $expected ||
        !str_contains($output, 'edit expired') || !str_contains($output, 'reset page') ||
        str_contains($output, 'reseted x') === $filtered || snapshot() !== $before) {
        throw new RuntimeException('Unexpected transaction view or history change');
    }
}
echo "Transaction report and original records verified.\n";
""")
    subprocess.run([php, 'render.php'], cwd=site, check=True)
