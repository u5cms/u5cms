<?php
require_once __DIR__.'/publicfile-history.inc.php';
function u5PublicFilename($source, $stem, $allowed) {
    if (!is_string($source) || !is_string($stem) || !preg_match('/\.([a-z0-9]+)$/iD', $source, $match)
        || !in_array(strtolower($match[1]), $allowed, true)) {
        throw new RuntimeException('Choose a file with an extension permitted by the backend upload settings.');
    }
    $name = $stem === '' ? $source : $stem.'.'.$match[1];
    if (strlen($name) > 255 || !preg_match('//u', $name) || preg_match('~^[. ]|[\\\\/:*?"<>|;\p{C}]~u', $name)
        || preg_match('/^(?:con|prn|aux|nul|com[1-9]|lpt[1-9])(?:\.|$)/i', $name)
        || preg_match('/^(?:web\.config|desktop\.ini|crossdomain\.xml|clientaccesspolicy\.xml)$/iD', $name)
        || preg_match('/\.(?:php[a-z0-9]*|pht[a-z0-9]*|phar|cgi|fcgi|pl|py|rb|asp[a-z0-9]*|jsp[a-z0-9]*|shtm[l]?|htaccess|htpasswd)(?:\.|$)/i', $name)) {
        throw new RuntimeException('Choose a filename without a path, a leading dot or space, control characters or reserved server characters.');
    }
    return $name;
}

// Serve named files as downloads on Apache, including allowed formats such as SVG.
function u5PublicDownloadRules($dir) {
    $policy = $dir.'/.htaccess';
    if (is_link($policy)) throw new RuntimeException('Cannot initialise public download rules.');
    if (is_file($policy)) return;
    $rules = "Options -Indexes -ExecCGI -Includes\nSetHandler default-handler\nForceType application/octet-stream\n"
        ."<IfModule mod_headers.c>\nHeader set Content-Disposition attachment\n"
        ."Header set X-Content-Type-Options nosniff\nHeader set Content-Security-Policy \"sandbox; default-src 'none'\"\n</IfModule>\n";
    $stage = $dir.'/.u5-'.bin2hex(random_bytes(12));
    try {
        if (file_put_contents($stage, $rules) !== strlen($rules) || !rename($stage, $policy)) {
            throw new RuntimeException('Cannot initialise public download rules.');
        }
    } finally {
        if (is_file($stage)) @unlink($stage);
    }
}

function u5PublicFileRevision($file) {
    clearstatcache(true, $file);
    if (!is_file($file) || is_link($file)) return '';
    $info = stat($file);
    return hash('sha256', implode(':', array($file, $info['dev'], $info['ino'], $info['size'], $info['mtime'], $info['ctime'])));
}

function u5PublicFiles($root) {
    $dir = $root.'/r/F';
    $files = array();
    if (!is_dir($dir) || is_link($dir)) return $files;
    foreach (scandir($dir) ?: array() as $entry) {
        if ($entry[0] === '.' || !preg_match('//u', $entry)) continue;
        $file = $dir.'/'.$entry;
        $revision = u5PublicFileRevision($file);
        if ($revision === '') continue;
        $info = stat($file);
        if ($info !== false) $files[$entry] = array('revision' => $revision, 'size' => $info['size'], 'modified' => $info['mtime']);
    }
    uksort($files, static function ($left, $right) use ($files) {
        return ($files[$right]['modified'] <=> $files[$left]['modified'])
            ?: strnatcasecmp($left, $right)
            ?: strcmp($left, $right);
    });
    return $files;
}

function u5PublishNamedFile($root, $upload, $name, $expected) {
    $dir = $root.'/r/F';
    if (is_link($dir) || (!is_dir($dir) && !@mkdir($dir, 0777) && !is_dir($dir))) {
        throw new RuntimeException('Cannot open the public upload folder r/F/.');
    }
    $lock = u5PublicFileLock($root);
    $stage = null;
    try {
        u5PublicDownloadRules($dir);
        $target = $dir.'/'.$name;
        $revision = u5PublicFileRevision($target);
        if (is_link($target) || (file_exists($target) && $revision === '')) {
            throw new RuntimeException('This name is reserved in the public upload folder.');
        }
        if ($expected !== $revision) {
            throw new RuntimeException('The destination already exists or has changed. Select the file again and review the replacement.');
        }
        // Stage a complete upload on the destination filesystem before changing a public link.
        $stage = tempnam($dir, '.u5-');
        if ($stage === false || realpath(dirname($stage)) !== realpath($dir)
            || !move_uploaded_file($upload, $stage)) throw new RuntimeException('The file could not be stored.');
        // tempnam creates mode 0600; public static-file servers must be able to read the download.
        if (!@chmod($stage, 0644) || !touch($stage)) throw new RuntimeException('The file could not be published.');
        u5InstallPublicFile($root, $stage, $target, date('Ymd'));
        u5LogPublicFile($revision === '' ? 'upload' : 'replace', $name, u5PublicFileRevision($target), $revision);
        $stage = null;
    } finally {
        if ($stage && is_file($stage)) @unlink($stage);
        fclose($lock);
    }
}

function u5PublicFileLock($root) {
    $lockPath = $root.'/fileversions/keep-filename.lock';
    $lock = @fopen($lockPath, 'c+') ?: @fopen($lockPath, 'rb');
    if (!$lock) throw new RuntimeException('Cannot open the public upload lock.');
    if (!flock($lock, LOCK_EX)) {
        fclose($lock);
        throw new RuntimeException('Cannot lock the public upload folder.');
    }
    return $lock;
}

// Existing files may predate the current upload extension policy.
function u5ExistingPublicFile($root, $entry) {
    if (!is_string($entry) || $entry === '' || $entry[0] === '.' || !preg_match('//u', $entry)
        || strpbrk($entry, "/\\\0") !== false || is_link($root.'/r/F')) {
        throw new RuntimeException('File not found.');
    }
    $path = $root.'/r/F/'.$entry;
    if (u5PublicFileRevision($path) === '') throw new RuntimeException('File not found.');
    return $path;
}

function u5DeletePublicFile($root, $entry, $revision) {
    $lock = u5PublicFileLock($root);
    try {
        $path = u5ExistingPublicFile($root, $entry);
        if ($revision !== u5PublicFileRevision($path)) {
            throw new RuntimeException('The file has changed. Review it before deleting it.');
        }
        if (!unlink($path)) throw new RuntimeException('The file could not be deleted.');
        u5LogPublicFile('delete', $entry, $revision);
    } finally {
        fclose($lock);
    }
}
