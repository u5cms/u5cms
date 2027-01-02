<?php
// The parent fixture has its own database and a registered synthetic account.
if (PHP_SAPI !== 'cli' || !isset($database, $dir, $jar, $probe) || !function_exists('u5TrustedDbQuery')) {
    http_response_code(404);
    exit;
}
u5TrustedDbQuery('ALTER TABLE accounts ADD accadmin TINYINT DEFAULT 0');
u5TrustedDbQuery("UPDATE accounts SET accadmin=1 WHERE email='alice@example.test'");
u5TrustedDbQuery('CREATE TABLE languages(lan1na VARCHAR(5),lan2na VARCHAR(5),lan3na VARCHAR(5),lan4na VARCHAR(5),lan5na VARCHAR(5)) ENGINE=MyISAM');
u5TrustedDbQuery("INSERT INTO languages VALUES('en','fr','it','rm','de')");
$schema = 'name VARCHAR(255), typ CHAR(1), operator VARCHAR(255), ip VARCHAR(64), lastmut INT, deleted INT,
           logins TEXT, ishomepage TINYINT, hidden TINYINT, title_5 TEXT, desc_5 TEXT, key_5 TEXT, content_5 TEXT';
foreach (['resources','resources_log'] as $table) {
    u5TrustedDbQuery("CREATE TABLE $table ($schema) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4");
    u5TrustedDbQuery("INSERT INTO $table VALUES('example','p','writer@example.test','192.0.2.8',1700000000,0,
        '',0,0,'Title',NULL,'',CONVERT(0x4772c3bc737365 USING utf8mb4))");
}
$revisionFixture = <<<'CHECK'
<?php
function tnuoc($array) { return count($array); }
require __DIR__ . '/revision-check.inc.php';
[$_COOKIE, $_SERVER] = json_decode(stream_get_contents(STDIN), true);
$_SERVER['SCRIPT_FILENAME'] = __FILE__;
$case = $_SERVER['CASE'];
$meta = ['name'=>'example', 'typ'=>'p', 'operator'=>'writer@example.test', 'ip'=>'192.0.2.8'];
$text = ['title'=>'Title', 'desc'=>null, 'key'=>'', 'content'=>'Grüsse'];
$proof = ['object_id'=>'example', 'lang'=>'de', 'revision'=>'1700000000', 'saved_at'=>1700000000,
    'content_hash'=>hash('sha256',serialize(['de',5,$text])),
    'source_hash'=>hash('sha256',serialize([$meta,1700000000,'de',5,$text]))];
if (isset($proof[$case])) $proof[$case] = $case === 'lang' ? 'en' : 'mismatch';
$hits = 0;
$policy = static function ($right, $host, $actor, $object, $lang, $revision) use (&$hits, $case) {
    if ($host !== 'cms.example.test' || $object !== 'example' || $revision !== '1700000000' ||
        $actor !== 'alice@example.test' || !in_array($right, ['current','history'], true)) return false;
    if ($case === 'exception') throw new RuntimeException('policy unavailable');
    if ($case === 'nonboolean') return 1;
    if ($case === $right || ($case === 'withdrawn' && $hits >= 2)) return false;
    if (++$hits === 3 && $case === 'race') {
        require __DIR__ . '/config.php';
        $other = new mysqli($host, $username, $password, $db);
        $other->query("UPDATE resources SET lastmut=1700000001");
        $other->close();
    }
    return true;
};
$before = $_COOKIE;
$result = u5CheckPageRevision($case === 'instance' ? 'elsewhere.example.test' : 'cms.example.test',
    $case === 'other' ? 'bob@example.test' : 'alice@example.test', $proof, $case === 'missing' ? null : $policy);
if ($before !== $_COOKIE || session_status() === PHP_SESSION_ACTIVE || isset($GLOBALS['password']) ||
    ($result && $hits !== 4)) exit(4);
echo json_encode($result);
CHECK;
file_put_contents($dir . '/app.php', $revisionFixture);
$verifyPage = static function ($case, $expected=false) use ($probe, $jar) {
    $probe($case === 'anonymous' ? [] : $jar, $expected, 'Revision check: ' . $case, ['CASE'=>$case]);
};
$verifyPage('valid', true);
foreach (['current','history','exception','withdrawn','missing','nonboolean','anonymous','instance','other',
          'lang','object_id','revision','saved_at','content_hash','source_hash'] as $scenario) $verifyPage($scenario);
foreach ([
    ['UPDATE accounts SET accadmin=0', "UPDATE accounts SET accadmin=1 WHERE email='alice@example.test'"],
    ["UPDATE languages SET lan2na='de'", "UPDATE languages SET lan2na='fr'"],
    ["UPDATE languages SET lan2na='DE'", "UPDATE languages SET lan2na='fr'"],
    ["UPDATE languages SET lan5na=''", "UPDATE languages SET lan5na='de'"],
    ["UPDATE resources_log SET typ='c'", "UPDATE resources_log SET typ='p'"],
    ["UPDATE resources_log SET deleted=1", "UPDATE resources_log SET deleted=0"],
    ["UPDATE languages SET lan5na='es'", "UPDATE languages SET lan5na='de'"],
    ["UPDATE resources SET deleted=2", "UPDATE resources SET deleted=0"],
    ["UPDATE resources_log SET desc_5=''", "UPDATE resources_log SET desc_5=NULL"],
    ["UPDATE resources_log SET ip='192.0.2.9'", "UPDATE resources_log SET ip='192.0.2.8'"],
    ["UPDATE resources_log SET title_5='Tit'", "UPDATE resources_log SET title_5='Title'"],
    ["UPDATE resources_log SET hidden=1", "UPDATE resources_log SET hidden=0"],
    ['INSERT INTO resources_log SELECT * FROM resources', 'DELETE FROM resources_log LIMIT 1'],
    ['INSERT INTO resources SELECT * FROM resources_log', 'DELETE FROM resources LIMIT 1'],
    ['RENAME TABLE resources_log TO unavailable', 'RENAME TABLE unavailable TO resources_log'],
    ['UPDATE resources_log SET lastmut=1700000001', 'UPDATE resources_log SET lastmut=1700000000']
] as $i => [$change, $restore]) {
    u5TrustedDbQuery($change);
    try { $verifyPage('database-' . $i); }
    finally { u5TrustedDbQuery($restore); }
}
// Matching rows alone do not establish the independent evidence.
foreach (['resources', 'resources_log'] as $table) {
    u5TrustedDbQuery("UPDATE $table SET title_5='Another title'");
}
$verifyPage('changed-pair');
foreach (['resources', 'resources_log'] as $table) {
    u5TrustedDbQuery("UPDATE $table SET title_5='Title'");
}
$verifyPage('race');
u5TrustedDbAssert((int)mysql_fetch_assoc(u5TrustedDbQuery('SELECT lastmut FROM resources'))['lastmut'] === 1700000001,
    'Concurrent change did not execute.');
u5TrustedDbQuery('UPDATE resources SET lastmut=1700000000');
$verifyPage('restored', true);
echo "revision-check-regression: ok\n";
require __DIR__ . '/template-revision-check-regression.php';
