<?php
// Keep names reversible in the classic fileversions list, whose URL and comma separators are literal.
function u5PublicArchiveName($name, $day) {
    $prefix = $day.'-PublicFiles~';
    $safe = preg_replace_callback('/[^A-Za-z0-9._-]/', static function ($match) {
        return '~'.strtoupper(bin2hex($match[0]));
    }, $name);
    // The classic archive viewer serves files inline. Keep active or unfamiliar formats as binary downloads.
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $binary = in_array($ext, array('apk','pdf','txt','png','jpg','jpeg','gif','webp','avif','bmp','mp3','mp4','webm','ogg','zip'), true) ? '' : '.bin';
    if (strlen($prefix.$safe.$binary) > 255) {
        $safe = substr($safe, 0, 100).'~hash~'.hash('sha256', $name).'.'.pathinfo($name, PATHINFO_EXTENSION);
    }
    return $prefix.$safe.$binary;
}

// Both temporary archive files live on the archive filesystem. A failed publish restores the previous daily snapshot.
function u5InstallPublicFile($root, $stage, $target, $day) {
    $dir = $root.'/fileversions';
    $archive = $dir.'/'.u5PublicArchiveName(basename($target), $day);
    if (!is_dir($dir) || is_link($dir) || is_link($archive) || (file_exists($archive) && !is_file($archive))) {
        throw new RuntimeException('Cannot store the daily file version.');
    }
    $temporary = tempnam($dir, '.u5-version-');
    $previous = null;
    try {
        if ($temporary === false || realpath(dirname($temporary)) !== realpath($dir)
            || !copy($stage, $temporary) || filesize($temporary) !== filesize($stage)
            || !chmod($temporary, is_file($archive) ? (fileperms($archive) & 0777) : (0666 & ~umask()))) {
            throw new RuntimeException('Cannot store the daily file version.');
        }
        if (is_file($archive)) {
            $previous = $dir.'/.u5-previous-'.bin2hex(random_bytes(12));
            if (!@link($archive, $previous) && !copy($archive, $previous)) {
                throw new RuntimeException('Cannot preserve the existing daily version.');
            }
        }
        if (!rename($temporary, $archive)) throw new RuntimeException('Cannot store the daily file version.');
        $temporary = null;
        if (!@rename($stage, $target)) {
            if ($previous === null) unlink($archive);
            elseif (!rename($previous, $archive)) {
                $previous = null; // Keep the recovery copy if the filesystem fails during rollback.
                throw new RuntimeException('Publication failed. Check the daily version before retrying.');
            }
            throw new RuntimeException('The file could not be published.');
        }
    } finally {
        if ($temporary && is_file($temporary)) unlink($temporary);
        if ($previous && is_file($previous)) unlink($previous);
    }
}

// trxlog.trx holds 255 characters. Retain a readable name and an exact identity even for a long Unicode name.
function u5PublicLogKey($name) {
    $encoded = rawurlencode($name);
    return strlen($encoded) <= 94 ? $encoded : substr($encoded, 0, 20).'|sha256|'.hash('sha256', $name);
}

function u5LogPublicFile($action, $name, $revision, $previous = '') {
    trxlog($action.' public file r/F/'.u5PublicLogKey($name).' #'.$revision.($previous === '' ? '' : ' '.$previous));
}

function u5PublicFileHistory($files) {
    if (!$files) return array();
    $names = array();
    foreach ($files as $name => $info) $names[u5PublicLogKey($name)] = $name;
    $result = mysql_unbuffered_query("SELECT operator, ts, trx FROM trxlog
        WHERE trx LIKE 'upload public file r/F/%' OR trx LIKE 'replace public file r/F/%'
           OR trx LIKE 'delete public file r/F/%' OR trx LIKE 'publish public file r/F/%'
           OR trx LIKE 'publish r/F/%' ORDER BY id");
    $history = array();
    $lastRevision = array();
    if (!$result) return $history;
    while ($row = mysql_fetch_assoc($result)) {
        $text = $row['trx'];
        if (preg_match('~^(upload|replace|delete) public file r/F/(.+) #([a-f0-9]{64})(?: ([a-f0-9]{64}))?$~D', $text, $m)) {
            if (!isset($names[$m[2]])) continue;
            $name = $names[$m[2]];
            $action = $m[1];
            if ($action === 'replace' && ($m[4] ?? null) !== ($lastRevision[$name] ?? null)) {
                unset($history[$name]['first']);
            }
            $lastRevision[$name] = $m[3];
            $current = $files[$name]['revision'] === $m[3];
        } elseif (preg_match('~^(publish|delete) public file r/F/([^ ]+)$~D', $text, $m)
            || preg_match('~^(publish) r/F/([^ ]+) from .+$~D', $text, $m)) {
            $name = rawurldecode($m[2]);
            if (!isset($files[$name]) || rawurlencode($name) !== $m[2] || strlen($text) >= 255) continue;
            $action = $m[1];
            unset($lastRevision[$name]);
            $current = $files[$name]['modified'] === (int)$row['ts'];
        } else continue;
        if ($action === 'delete') {
            unset($history[$name]);
            continue;
        }
        $event = array('action' => $action, 'actor' => $row['operator'], 'time' => (int)$row['ts']);
        if ($action === 'upload') $history[$name] = array('first' => $event);
        elseif ($action === 'publish') unset($history[$name]['first']);
        if ($current) $history[$name]['current'] = $event;
        else unset($history[$name]['current']);
    }
    mysql_free_result($result);
    return $history;
}
