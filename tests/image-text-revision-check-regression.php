<?php
// Runs after the page checks in the disposable Trusted installation.
if (PHP_SAPI !== 'cli' || !isset($database, $dir, $jar, $probe) || !function_exists('u5TrustedDbQuery')) {
    http_response_code(404);
    exit;
}

// Reuse the page's text and timestamp. The object and resource type must still match.
foreach (['resources', 'resources_log'] as $table) {
    u5TrustedDbQuery("INSERT INTO $table SELECT 'diagram','i',operator,ip,lastmut,deleted,
        logins,ishomepage,hidden,title_5,desc_5,key_5,content_5 FROM $table WHERE name='example'");
}
file_put_contents($dir . '/app.php', <<<'CHECK'
<?php
function tnuoc($array) { return count($array); }
require __DIR__ . '/revision-check.inc.php';
require __DIR__ . '/image-text-revision-check.inc.php';
[$_COOKIE, $_SERVER] = json_decode(stream_get_contents(STDIN), true);
$_SERVER['SCRIPT_FILENAME'] = __FILE__;
$case = $_SERVER['CASE'];
$object = $case === 'page' ? 'example' : 'diagram';
$meta = ['name'=>$object, 'typ'=>$case === 'page' ? 'p' : 'i', 'operator'=>'writer@example.test', 'ip'=>'192.0.2.8'];
$text = ['title'=>'Title', 'desc'=>null, 'key'=>'', 'content'=>'Grüsse'];
$proof = ['object_id'=>$object, 'lang'=>'de', 'revision'=>'1700000000', 'saved_at'=>1700000000,
    'content_hash'=>hash('sha256', serialize(['de',5,$text])),
    'source_hash'=>hash('sha256', serialize([$meta,1700000000,'de',5,$text]))];
if ($case === 'lang') $proof['lang'] = 'fr';
if ($case === 'saved_at') $proof['saved_at'] = '1700000000';
if (in_array($case, ['content_hash','source_hash'], true)) $proof[$case] = str_repeat('0',64);
$before = $_COOKIE;
$seen = [];
$rights = $case === 'page-rights' ? ['current','history'] : ['image-text-current','image-text-history'];
$policy = static function ($right, $site, $actor, $name, $lang, $revision) use (&$seen, $case, $object, $rights) {
    if ($site !== 'cms.example.test' || $name !== $object || $lang !== 'de' || $revision !== '1700000000'
        || $actor !== 'alice@example.test' || !in_array($right, $rights, true)) return false;
    $seen[] = $right;
    if ($right === $case || ($case === 'withdrawn' && count($seen) === 4)) return false;
    if ($case === 'exception') throw new RuntimeException('Policy unavailable');
    if ($case === 'nonboolean') return 1;
    if ($case === 'output') echo 'Unexpected output';
    if ($case === 'race' && count($seen) === 3) {
        require __DIR__ . '/config.php';
        $other = new mysqli($host, $username, $password, $db);
        $other->query("UPDATE resources SET title_5='Revised' WHERE name='diagram'");
        $other->close();
    }
    return true;
};
$result = u5CheckImageTextRevision($case === 'site' ? 'other.example.test' : 'cms.example.test',
    $case === 'actor' ? 'bob@example.test' : 'alice@example.test', $proof, $case === 'missing' ? null : $policy);
if ($result && $seen !== array_merge($rights, $rights)) exit(4);
if ($case === 'valid' && u5CheckPageRevision('cms.example.test', 'alice@example.test', $proof,
    static function () { return true; })) exit(5);
if ($before !== $_COOKIE || session_status() === PHP_SESSION_ACTIVE || isset($GLOBALS['password'])) exit(6);
echo json_encode($result);
CHECK
);
$verifyImage = static function ($case, $expected=false) use ($probe, $jar) {
    $probe($case === 'anonymous' ? [] : $jar, $expected, 'Image text check: ' . $case, ['CASE'=>$case]);
};
$verifyImage('valid', true);
foreach (['image-text-current','image-text-history','page-rights','page','withdrawn','exception','output',
          'missing','nonboolean','anonymous','site','actor','lang','saved_at','content_hash','source_hash'] as $case) {
    $verifyImage($case);
}
$where = " WHERE name='diagram'";
foreach ([
    ["UPDATE accounts SET accadmin=0 WHERE email='alice@example.test'", "UPDATE accounts SET accadmin=1 WHERE email='alice@example.test'"],
    ["UPDATE languages SET lan2na='DE'", "UPDATE languages SET lan2na='fr'"],
    ["UPDATE resources SET deleted=1$where", "UPDATE resources SET deleted=0$where"],
    ["UPDATE resources_log SET typ='p'$where", "UPDATE resources_log SET typ='i'$where"],
    ["UPDATE resources_log SET operator='other@example.test'$where", "UPDATE resources_log SET operator='writer@example.test'$where"],
    ["UPDATE resources_log SET desc_5=''$where", "UPDATE resources_log SET desc_5=NULL$where"],
    ["UPDATE resources_log SET key_5=NULL$where", "UPDATE resources_log SET key_5=''$where"],
    ["UPDATE resources_log SET hidden=1$where", "UPDATE resources_log SET hidden=0$where"],
    ["UPDATE resources_log SET lastmut=1700000001$where", "UPDATE resources_log SET lastmut=1700000000$where"],
    ["INSERT INTO resources_log SELECT * FROM resources$where", "DELETE FROM resources_log$where LIMIT 1"],
    ["INSERT INTO resources SELECT * FROM resources_log$where", "DELETE FROM resources$where LIMIT 1"]
] as $index => [$change, $restore]) {
    u5TrustedDbQuery($change);
    try { $verifyImage('database-' . $index); }
    finally { u5TrustedDbQuery($restore); }
}
$verifyImage('race');
$after = mysql_fetch_assoc(u5TrustedDbQuery("SELECT title_5 FROM resources WHERE name='diagram'"));
u5TrustedDbAssert($after['title_5'] === 'Revised', 'Concurrent edit did not execute.');
u5TrustedDbQuery("UPDATE resources SET title_5='Title' WHERE name='diagram'");
$verifyImage('restored', true);
echo "image-text-revision-check-regression: ok\n";
