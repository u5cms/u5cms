<?php
declare(strict_types=1);

// A link identifies a retained file. It never grants access.
function u5ArchiveName(string $origin, string $file): bool
{
    return filter_var($origin, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false
        && preg_match('/^'.preg_quote($origin, '/').'_cumulative_[0-9]{8}-[0-9]{6}_[0-9a-f]{8}\.zip$/D', $file) === 1;
}

function u5ArchiveOpen(array $box, string $name)
{
    $origin = $box['origin'] ?? '';
    if (empty($box['enabled']) || !u5ArchiveName($origin, $name)) return false;
    $root = dirname(__DIR__);
    $private = realpath($box['private'] ?? '');
    $out = realpath($box['out'] ?? $root.'/fileversions/box-archives');
    if (!$private || !$out || $private === $root || str_starts_with($private, $root.'/')) return false;
    $journal = $private.'/state.json';
    if (!is_file($journal) || is_link($journal)) return false;
    $state = json_decode(file_get_contents($journal), true, 512, JSON_THROW_ON_ERROR);
    if (($state['version'] ?? null) !== 1 || !is_array($state['jobs'] ?? null)) return false;
    $digest = null;
    foreach ($state['jobs'] as $job) {
        if (($job['file'] ?? null) !== $name) continue;
        if ($digest !== null || ($job['origin'] ?? null) !== $origin) return false;
        $digest = $job['sha256'] ?? '';
    }
    $path = $out.'/'.$name;
    if (!$digest || is_link($path) || !is_file($path) || realpath($path) !== $path) return false;
    $stream = fopen($path, 'rb');
    if (!$stream) return false;
    $hash = hash_init('sha256');
    $bytes = hash_update_stream($hash, $stream);
    if (!$bytes || $bytes !== fstat($stream)['size'] || !hash_equals($digest, hash_final($hash)) || !rewind($stream)) {
        fclose($stream);
        return false;
    }
    return $stream;
}
