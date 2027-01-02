<?php
// Called from the disposable MariaDB test only. Each consumer is a new PHP process.
if (PHP_SAPI !== 'cli' || !isset($database) || !function_exists('u5TrustedDbAssert')) {
    http_response_code(404);
    exit;
}
function u5CheckIndependentRequests($database) {
    $dir = sys_get_temp_dir() . '/u5request-' . bin2hex(random_bytes(12));
    $root = dirname(__DIR__);
    $files = ['revision-check.inc.php', 'image-text-revision-check.inc.php', 'trusteddevice.inc.php', 'trusted-request.inc.php', 'u5admin/u5idn.inc.php'];
    mkdir($dir, 0700);
    try {
        mkdir($dir . '/u5admin', 0700);
        foreach ($files as $path) u5TrustedDbAssert(copy($root . '/' . $path, $dir . '/' . $path), 'Test fixture copy failed.');
        $config = <<<'CONFIG'
<?php
$mymail = 'admin@example.test';
$host = '127.0.0.1:' . (getenv('U5CMS_TEST_PORT') ?: '33361');
$username = getenv('U5CMS_TEST_USER') ?: 'root';
$password = getenv('U5CMS_TEST_PASSWORD') ?: '';
$db = getenv('U5_TRUSTED_DB');
$u5trusteddeviceenabled = 'yes';
$usesessioninsteadofbasicauth = 'yes';
$u5trusteddeviceusers = ['alice@example.test'=>2];
$canonicalprotocolanddomain = 'https://cms.example.test';
CONFIG;
        putenv('U5_TRUSTED_DB=' . $database);
        $writeConfig = static function ($extra = '') use ($dir, $config) {
            file_put_contents($dir . '/config.php', $config . "\n" . $extra);
        };
        $writeConfig();
        file_put_contents($dir . '/app.php', <<<'APP'
<?php
function tnuoc($array) { return count($array); }
require __DIR__ . '/trusted-request.inc.php';
[$_COOKIE, $_SERVER] = json_decode(stream_get_contents(STDIN), true);
$_SERVER['SCRIPT_FILENAME'] = __FILE__;
$before = $_COOKIE;
$user = u5TrustedRequestIdentity();
if ($_COOKIE !== $before || isset($GLOBALS['password']) || isset($GLOBALS['host']) ||
    isset($_SERVER['PHP_AUTH_USER']) || session_status() === PHP_SESSION_ACTIVE) exit(3);
echo json_encode($user);
APP
        );
        $probe = static function ($cookies, $expected, $label, $server = []) use ($dir) {
            $server += ['HTTPS'=>'on', 'HTTP_HOST'=>'cms.example.test'];
            $process = proc_open([PHP_BINARY, $dir . '/app.php'], [['pipe','r'],['pipe','w'],['pipe','w']], $pipes);
            fwrite($pipes[0], json_encode([$cookies, $server]));
            fclose($pipes[0]);
            $out = stream_get_contents($pipes[1]);
            $err = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            u5TrustedDbAssert(proc_close($process) === 0 && $err === '' && $out === json_encode($expected), $label);
        };
        $user = 'alice@example.test';
        $host = '127.0.0.1:' . (getenv('U5CMS_TEST_PORT') ?: '33361');
        $key = u5TrustedDeviceInstallationKey('admin@example.test', $host, getenv('U5CMS_TEST_USER') ?: 'root',
            getenv('U5CMS_TEST_PASSWORD') ?: '', $database);
        $selector = bin2hex(random_bytes(16));
        $validator = bin2hex(random_bytes(32));
        $signature = hash('sha256', $validator);
        $credential = bin2hex(random_bytes(24));
        $account = hash('sha256', $credential);
        $name = '__Host-u5td-' . $key;
        $jar = [$name=>$selector . '.' . $validator];
        u5TrustedDbQuery("UPDATE accounts SET pw='$credential' WHERE email='$user'");
        u5TrustedDbQuery("INSERT INTO u5trusteddevices (installation_id,username,slot,selector,validator_hash,account_hash,created_at,last_used_at,revoked_at)
            VALUES ('$key','$user',2,'$selector','$signature','$account',1,1,0)");
        $probe([], null, 'No cookie on return');
        $probe(['u'=>$user,'p'=>'ordinary'], null, 'Ordinary login alone');
        $probe($jar, $user, 'Fresh request without a prior CMS login');
        $probe($jar, $user, 'Retained profile after restart', ['REMOTE_ADDR'=>'192.0.2.7','HTTP_USER_AGENT'=>'Example/2']);
        $probe($jar, null, 'Other host', ['HTTP_HOST'=>'other.example.test']);
        $probe($jar, null, 'Cleartext', ['HTTPS'=>'off']);
        $probe([$name=>$selector . '.' . str_repeat('0',64)], null, 'Unverified registration');
        $probe($jar + ['u'=>'bob@example.test'], null, 'Other session account');
        $probe($jar + ['u'=>$user], $user, 'Same account after a separate request');
        foreach ([
            '$mymail="other@example.test";', '$u5trusteddeviceenabled="no";', '$usesessioninsteadofbasicauth="no";',
            '$u5oidc=["enabled"=>true];', '$u5trusteddeviceusers=["alice@example.test"=>1];',
            '$u5trusteddeviceusers=[];', 'unset($db);'
        ] as $extra) {
            $writeConfig($extra);
            $probe($jar, null, 'Inactive, ineligible or different installation');
        }
        $writeConfig();
        foreach (['accounts','u5trusteddevices'] as $table) {
            u5TrustedDbQuery("RENAME TABLE $table TO unavailable");
            try {
                $probe($jar, null, 'Read unavailable');
            } finally {
                u5TrustedDbQuery("RENAME TABLE unavailable TO $table");
            }
            $probe($jar, $user, 'Read recovered');
        }
        $identityFixture = file_get_contents($dir . "/app.php");
        require __DIR__ . '/revision-check-regression.php';
        require __DIR__ . '/image-text-revision-check-regression.php';
        file_put_contents($dir . "/app.php", $identityFixture);
        $stored = mysql_fetch_assoc(u5TrustedDbQuery("SELECT * FROM u5trusteddevices WHERE selector='$selector'"));
        u5TrustedDbAssert((int)$stored['last_used_at']===1 && (int)$stored['revoked_at']===0, 'Application modified registration.');
        u5TrustedDbQuery("UPDATE accounts SET pw='changed' WHERE email='$user'");
        $probe($jar, null, 'Changed credentials');
        u5TrustedDbQuery("UPDATE accounts SET pw='$credential' WHERE email='$user'");
        u5TrustedDbQuery("UPDATE u5trusteddevices SET revoked_at=1 WHERE selector='$selector'");
        $probe($jar, null, 'Revoked registration');
        echo "trusted-request-regression: ok\n";
    } finally {
        putenv('U5_TRUSTED_DB');
        foreach (array_merge($files, ['app.php','config.php']) as $path) {
            if (is_file($dir . '/' . $path)) unlink($dir . '/' . $path);
        }
        if (is_dir($dir . '/u5admin')) rmdir($dir . '/u5admin');
        rmdir($dir);
    }
}
u5CheckIndependentRequests($database);
