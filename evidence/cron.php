<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
umask(0077);
$root = dirname(__DIR__);
chdir($root);
$_SERVER += ['HTTP_HOST'=>'localhost', 'REQUEST_URI'=>'/evidence/cron.php', 'HTTPS'=>'on',
    'HTTP_USER_AGENT'=>'u5CMS evidence worker', 'HTTP_ACCEPT_LANGUAGE'=>'en', 'HTTP_ACCEPT_ENCODING'=>'', 'REMOTE_ADDR'=>'127.0.0.1'];
require $root.'/config.php';
if (empty($u5EvidenceBox['enabled'])) exit(0);
require_once __DIR__.'/dispatch.php';
try {
    $mode = $argv[1] ?? 'archive';
    if ($mode === 'encrypt' || $mode === '--check-encryption') {
        require_once __DIR__.'/encrypt.php';
        u5EncryptDueRows($mode === '--check-encryption');
    } elseif ($mode === 'archive') {
        $result = u5EvidenceRunArchive($GLOBALS['u5EvidenceWorkerSettings'], false);
        echo json_encode($result, JSON_THROW_ON_ERROR).PHP_EOL;
        if ($result['status'] === 'attention-required') exit(1);
    } else {
        throw new InvalidArgumentException('Supported actions: archive, encrypt, --check-encryption.');
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'u5CMS evidence worker: '.$error->getMessage().PHP_EOL);
    exit(1);
}
