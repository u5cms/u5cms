<?php
require_once __DIR__.'/archive-link.php';

function boxArchiveMessage(array $cfg, array $job): array
{
    $host = boxArchiveHost($cfg);
    if (($job['origin'] ?? null) !== $host || !u5ArchiveName($host, $job['file'])
        || !preg_match('/^[a-f0-9]{64}$/D', $job['sha256'])) {
        throw new RuntimeException('Archive identity mismatch.');
    }
    $url = 'https://'.$host.'/ff.php?archive='.rawurlencode($job['file']);
    $time = new DateTimeImmutable($job['utc']);
    $default = ['subject'=>boxArchiveSubject($host, $job),
            'body'=>$url."\n\nDownload the encrypted cumulative archive and file it with this email.\n"
                ."Origin: ".$host."\nCreated: ".$time->format('c')."\nFile: ".$job['file']."\nSHA-256: ".$job['sha256']."\n"
                ."Compare the digest before filing and again after retrieving the filed copy. "
                ."Use the separately supplied password. Report any discrepancy to the operator.\n"];
    $template = $cfg['archive_template'] ?? null;
    if ($template === null) return $default;
    static $reported = false;
    $fallback = static function () use ($default, &$reported): array {
        if (!$reported) {
            error_log('u5CMS evidence archive: invalid mail template or contact; using English default.');
            $reported = true;
        }
        return $default;
    };
    $contact = $cfg['ops_contact'] ?? null;
    if (!is_string($template) || !is_string($contact)) return $fallback();
    $contact = trim($contact);
    $template = str_replace("\r\n", "\n", $template);
    $values = ['{{BOX}}'=>$host, '{{DATE}}'=>$time->format('Y-m-d'), '{{CREATED_AT_TZ}}'=>$time->format('c'),
        '{{FILENAME}}'=>$job['file'], '{{SHA256}}'=>$job['sha256'], '{{DOWNLOAD_URL}}'=>$url, '{{OPS_CONTACT}}'=>$contact];
    if (!$contact || preg_match('/[[:cntrl:]]/', $contact) || !str_contains($template, "\n\n")
        || preg_match('//u', $template) !== 1 || preg_match('//u', $contact) !== 1
        || str_starts_with($template, "\xEF\xBB\xBF") || preg_match('/[\x00-\x08\x0B-\x1F\x7F]/', $template)) {
        return $fallback();
    }
    foreach ($values as $key => $value) {
        if (!str_contains($template, $key)) return $fallback();
    }
    [$subject, $body] = explode("\n\n", strtr($template, $values), 2);
    if (!trim($subject) || preg_match('/[[:cntrl:]]/', $subject) || !str_starts_with($body, $url."\n\n")
        || substr_count($subject.$body, $url) !== 1 || str_contains($subject.$body, '{{') || str_contains($subject.$body, '}}')) {
        return $fallback();
    }
    return compact('subject', 'body');
}
