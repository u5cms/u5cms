<?php
function u5EvidenceArchiveOptions(array $settings): array
{
    $options = $settings['box'];
    $root = dirname(__DIR__);
    $acl = $root.'/fileversions/.htpasswd';
    if (!is_file($acl) || !is_readable($acl) || !filesize($acl)) {
        throw new RuntimeException('Archive delivery requires the fileversions identity list.');
    }
    $private = realpath($options['private']);
    if (!$private || !is_dir($private) || $private === $root || str_starts_with($private, $root.'/')) {
        throw new RuntimeException('Set an existing private state directory outside the CMS web root.');
    }
    $out = $options['out'] ?? $root.'/fileversions/box-archives';
    if (!is_dir($out) || !is_writable($out)) throw new RuntimeException('The archive directory is missing or not writable.');
    $passwordFile = realpath($options['password_file']);
    if (!$passwordFile || !is_file($passwordFile) || !is_readable($passwordFile) || str_starts_with($passwordFile, $root.'/')) {
        throw new RuntimeException('The private ZIP password file is unavailable.');
    }
    $password = file_get_contents($passwordFile);
    if ($password === false || rtrim($password, "\r\n") === '') throw new RuntimeException('The ZIP password is empty.');
    $recipients = $options['archive_recipients'] ?? [];
    if (!is_array($recipients) || !$recipients) throw new RuntimeException('Configure at least one archive recipient.');
    $recipients = array_map('u5EvidenceEmail', $recipients);
    return [
        'origin'=>$options['origin'], 'root'=>$root, 'database'=>$settings['database'], 'connection'=>$settings['connection'],
        'private'=>$private, 'out'=>realpath($out), 'password'=>rtrim($password, "\r\n"),
        'recipients'=>array_values(array_unique($recipients)),
        'archive_template'=>$options['archive_template'] ?? null,
        'ops_contact'=>$options['ops_contact'] ?? '',
        'key_dir'=>$settings['key_dir'],
        'evidence_key'=>$options['signing_key'],
        'verification_keys'=>$options['verification_keys'] ?? [],
        'mail'=>$settings['mail'],
    ];
}

function u5EvidenceRunArchive(array $settings, bool $request): array
{
    $heartbeat = $settings['box']['private'].'/archive-cron.ok';
    if ($request && is_file($heartbeat) && filemtime($heartbeat) + 300 > time()) {
        return ['status'=>'scheduled'];
    }
    require_once __DIR__.'/archive-worker.php';
    $cfg = u5EvidenceArchiveOptions($settings);
    $connection = boxArchiveConnect($cfg);
    try {
        $result = (new BoxArchive($cfg, $connection, boxArchiveDeliver($cfg)))->run($request);
        if (!$request && $result['status'] === 'ok' && !touch($heartbeat)) {
            throw new RuntimeException('Cannot record the successful archive cron run.');
        }
        return $result;
    } finally {
        $connection->close();
    }
}

function u5EvidenceArchiveOnRequest(array $settings): void
{
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
    try {
        $result = u5EvidenceRunArchive($settings, true);
        if ($result['status'] === 'attention-required') error_log('u5CMS evidence archive delivery requires attention.');
    } catch (Throwable $error) {
        error_log('u5CMS evidence archive: '.$error->getMessage());
    }
}
