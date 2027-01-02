<?php
// Run after the page checks in the disposable database and isolated application.
if (PHP_SAPI !== 'cli' || !isset($database, $dir, $jar, $probe) || !function_exists('u5TrustedDbQuery')) {
    http_response_code(404);
    exit;
}
$includes = ['/template-revision-check.inc.php', '/codeassets.inc.php', '/resource-activity.inc.php'];
try {
    foreach ($includes as $include) {
        u5TrustedDbAssert(copy(dirname(__DIR__) . $include, $dir . $include), 'Template fixture copy failed.');
    }
    foreach (['resources', 'resources_log'] as $table) {
        u5TrustedDbQuery("ALTER TABLE $table ADD title_1 TEXT, ADD desc_1 TEXT, ADD key_1 TEXT, ADD content_1 TEXT");
        u5TrustedDbQuery("INSERT INTO $table (name,typ,operator,ip,lastmut,deleted,logins,ishomepage,hidden,
            title_1,desc_1,key_1,content_1,title_5,desc_5,key_5,content_5)
            VALUES ('htmltemplate!html','c','writer@example.test','192.0.2.8',1700000000,2,'',0,0,
                'Layout',NULL,'','<main>{{{content}}}</main>','Layout',NULL,'','<main>{{{content}}}</main>')");
    }
    file_put_contents($dir . '/app.php', <<<'CHECK'
<?php
function tnuoc($array) { return count($array); }
require __DIR__ . '/revision-check.inc.php';
require __DIR__ . '/template-revision-check.inc.php';
[$_COOKIE, $_SERVER] = json_decode(stream_get_contents(STDIN), true);
$_SERVER['SCRIPT_FILENAME'] = __FILE__;
$case = $_SERVER['CASE'];
$page = $case === 'page-api';
$name = $case === 'other-code' ? 'layout!css' : 'htmltemplate!html';
if ($case === 'legacy-name') $name = 'htmltemplate';
$lang = $case === 'other-slot' ? 'de' : 'en';
$slot = $case === 'other-slot' ? 5 : 1;
$meta = ['name'=>$name, 'typ'=>$case === 'page-proof' ? 'p' : 'c', 'operator'=>'writer@example.test', 'ip'=>'192.0.2.8'];
$text = ['title'=>'Layout', 'desc'=>null, 'key'=>'', 'content'=>'<main>{{{content}}}</main>'];
$proof = ['object_id'=>$name, 'lang'=>$lang, 'revision'=>'1700000000', 'saved_at'=>1700000000,
    'content_hash'=>hash('sha256', serialize([$lang, $slot, $text])),
    'source_hash'=>hash('sha256', serialize([$meta, 1700000000, $lang, $slot, $text]))];
if ($case === 'saved_at') $proof['saved_at'] = $proof['revision'];
if ($case === 'revision') $proof['revision'] = '01700000000';
if (in_array($case, ['content_hash','source_hash'], true)) $proof[$case] = str_repeat('0', 64);
$rights = $page || $case === 'page-rights' ? ['current', 'history'] : ['template.current', 'template.history'];
$seen = [];
$policy = static function ($right, $site, $actor, $object, $language, $revision) use (&$seen, $case, $name, $lang, $rights) {
    if ($site !== 'cms.example.test' || $actor !== 'alice@example.test' || $object !== $name
        || $language !== $lang || $revision !== '1700000000' || !in_array($right, $rights, true)) return false;
    $seen[] = $right;
    if ($right === $case || ($case === 'withdrawn' && count($seen) === 4)) return false;
    if ($case === 'nonboolean') return 1;
    if ($case === 'exception') throw new RuntimeException('Policy unavailable');
    if ($case === 'output') echo 'Unexpected output';
    if ($case === 'untrusted' && count($seen) === 4) $_SERVER['HTTPS'] = 'off';
    if (count($seen) === 3 && $case === 'race') {
        require __DIR__ . '/config.php';
        $other = new mysqli($host, $username, $password, $db);
        $other->query("UPDATE resources SET content_1='Different' WHERE name='htmltemplate!html'");
        $other->close();
    }
    return true;
};
$before = $_COOKIE;
$check = $page ? 'u5CheckPageRevision' : 'u5CheckTemplateRevision';
$result = $check($case === 'site' ? 'other.example.test' : 'cms.example.test',
    $case === 'actor' ? 'bob@example.test' : 'alice@example.test', $proof, $case === 'missing' ? null : $policy);
if ($_COOKIE !== $before || isset($GLOBALS['password']) || session_status() === PHP_SESSION_ACTIVE
    || ($result && $seen !== array_merge($rights, $rights))) exit(4);
echo json_encode($result);
CHECK
    );
    $verifyTemplate = static function ($case, $expected=false) use ($probe, $jar) {
        $probe($case === 'anonymous' ? [] : $jar, $expected, 'Template check: ' . $case, ['CASE'=>$case]);
    };
    $verifyTemplate('valid', true);
    foreach (['template.current', 'template.history', 'page-api', 'page-rights', 'page-proof', 'other-slot',
              'withdrawn', 'nonboolean', 'exception', 'output', 'missing', 'anonymous', 'untrusted', 'site', 'actor',
              'saved_at', 'revision', 'content_hash', 'source_hash'] as $case) $verifyTemplate($case);
    $where = " WHERE name='htmltemplate!html'";
    foreach ([
        ["UPDATE accounts SET accadmin=0 WHERE email='alice@example.test'", "UPDATE accounts SET accadmin=1 WHERE email='alice@example.test'"],
        ["UPDATE languages SET lan2na='EN'", "UPDATE languages SET lan2na='fr'"],
        ["UPDATE languages SET lan1na='es'", "UPDATE languages SET lan1na='en'"],
        ["UPDATE resources_log SET desc_1=''$where", "UPDATE resources_log SET desc_1=NULL$where"],
        ["UPDATE resources_log SET deleted=0$where", "UPDATE resources_log SET deleted=2$where"],
        ["UPDATE resources_log SET typ='p'$where", "UPDATE resources_log SET typ='c'$where"],
        ["UPDATE resources_log SET operator='other@example.test'$where", "UPDATE resources_log SET operator='writer@example.test'$where"],
        ["UPDATE resources_log SET ip='192.0.2.9'$where", "UPDATE resources_log SET ip='192.0.2.8'$where"],
        ["UPDATE resources_log SET hidden=1$where", "UPDATE resources_log SET hidden=0$where"],
        ["UPDATE resources_log SET lastmut=1700000001$where", "UPDATE resources_log SET lastmut=1700000000$where"],
        ["INSERT INTO resources_log SELECT * FROM resources$where", "DELETE FROM resources_log$where LIMIT 1"],
        ["INSERT INTO resources SELECT * FROM resources_log$where", "DELETE FROM resources$where LIMIT 1"],
        ["INSERT INTO resources(name,typ,lastmut,deleted) VALUES('htmltemplate!html','p',1700000001,0)",
            "DELETE FROM resources$where AND deleted=0"],
        ["INSERT INTO resources_log(name,typ,lastmut,deleted) VALUES('htmltemplate!html','p',1700000000,0)",
            "DELETE FROM resources_log$where AND deleted=0"]
    ] as $i => [$change, $restore]) {
        u5TrustedDbQuery($change);
        try { $verifyTemplate('database-' . $i); }
        finally { u5TrustedDbQuery($restore); }
    }
    // Both rows agree in these cases. The independent record and fixed scope still govern.
    foreach ([
        'other-code' => ["name='layout!css'", "name='htmltemplate!html'"],
        'legacy-name' => ["name='htmltemplate'", "name='htmltemplate!html'"],
        'active' => ['deleted=0', 'deleted=2'],
        'discarded' => ['deleted=1', 'deleted=2'],
        'page-type' => ["typ='p'", "typ='c'"],
        'different-pair' => ["title_1='Changed'", "title_1='Layout'"]
    ] as $case => [$change, $restore]) {
        foreach (['resources', 'resources_log'] as $table) u5TrustedDbQuery("UPDATE $table SET $change WHERE name='htmltemplate!html'");
        $verifyTemplate($case);
        foreach (['resources', 'resources_log'] as $table) u5TrustedDbQuery("UPDATE $table SET $restore WHERE name IN ('htmltemplate!html','layout!css','htmltemplate')");
    }
    // A colliding legacy resource can leave this row present but no longer in use.
    foreach ([
        'legacy-export' => ['r', 'htmltemplate.css', 'legacy'],
        'renamed' => ['fileversions', 'codeassets-12.11.0.done.php', "<?php return ['template'=>'other!html'];"]
    ] as $case => [$folder, $file, $data]) {
        $path = "$dir/$folder/$file";
        mkdir("$dir/$folder", 0700);
        try {
            u5TrustedDbAssert(file_put_contents($path, $data) === strlen($data), 'Template mapping fixture failed.');
            $verifyTemplate($case);
        } finally {
            if (is_file($path)) unlink($path);
            rmdir("$dir/$folder");
        }
    }
    $verifyTemplate('race');
    $changed = mysql_fetch_assoc(u5TrustedDbQuery("SELECT content_1 FROM resources WHERE name='htmltemplate!html'"));
    u5TrustedDbAssert($changed['content_1'] === 'Different', 'Concurrent template edit did not execute.');
    u5TrustedDbQuery("UPDATE resources SET content_1='<main>{{{content}}}</main>' WHERE name='htmltemplate!html'");
    $verifyTemplate('restored', true);
    foreach (['resources', 'resources_log'] as $table) {
        u5TrustedDbQuery("DELETE FROM $table WHERE name='htmltemplate!html'");
        u5TrustedDbQuery("ALTER TABLE $table DROP title_1, DROP desc_1, DROP key_1, DROP content_1");
    }
    echo "template-revision-check-regression: ok\n";
} finally {
    foreach ($includes as $include) {
        if (is_file($dir . $include)) unlink($dir . $include);
    }
}
