<?php
set_time_limit(3600);
require_once('connect.inc.php');
if (isset($_GET['archive'])) {
    header('Cache-Control: private, no-store');
    header('Referrer-Policy: no-referrer');
    $name = $_GET['archive'];
    $box = $GLOBALS['u5EvidenceWorkerSettings']['box'] ?? [];
    $f = __DIR__.'/fileversions/archive';
    if (!is_string($name) || empty($box['enabled']) || !is_file(dirname($f).'/.htpasswd')
        || !in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
        http_response_code(404);
        exit;
    }
    // Use the parent fileversions identity list even in Basic mode. Never redirect
    // to the statically denied directory or accept an intranet bypass here.
    $automaticallyskipintranetlogin = 'no';
    $_SERVER += ['PHP_AUTH_USER'=>'', 'PHP_AUTH_PW'=>''];
    http_response_code(401);
    require __DIR__.'/ft.idn.inc.php';
    if ($unknown !== 'ok') { http_response_code(403); exit; }
    require_once __DIR__.'/evidence/archive-link.php';
    try {
        $stream = u5ArchiveOpen($box, $name);
    } catch (Throwable $error) {
        $stream = false;
    }
    if (!$stream) { http_response_code(404); exit; }
    http_response_code(200);
    header('Content-Type: application/zip');
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: attachment; filename="'.$name.'"');
    header('Content-Length: '.fstat($stream)['size']);
    if ($_SERVER['REQUEST_METHOD'] === 'GET') fpassthru($stream);
    fclose($stream);
    exit;
}
$t=isset($_GET['t']) && is_scalar($_GET['t']) ? (int)$_GET['t'] : 0;
if(!isset($_GET['t'])){
$t=explode('?t=',($_SERVER['QUERY_STRING'] ?? ''));
$t=explode('&',$t[1]);
$t=$t[0];
}

$filebase = 'fileversions';
$f = explode('?', ($_GET['f'] ?? ''));
$_GET['f'] = $f[0];
$f = explode('/', ($_GET['f'] ?? ''));
$f = $filebase . '/' . basename(($_GET['f'] ?? ''));
$f=u5ProhibTravers($f, $filebase);
if (is_file(__DIR__.'/fileversions/.u5-provision.php')) {
    require_once __DIR__.'/provision-work.inc.php';
    u5ProvisionRecoverFile(__DIR__,__DIR__.'/fileversions/.u5-provision.php');
}


if(substr(basename(($_GET['f'] ?? '')),0,1)=='.')die('forbidden');

if($usesessioninsteadofbasicauth=='no') {
    if ($t != '' && $_GET['s'] != '') $f .= '?t=' . $t . '&s=' . $_GET['s'];
    else if ($t != '') $f .= '?t=' . $t;
    header("Location: " . str_replace(($_SERVER['DOCUMENT_ROOT'] ?? ''), '', $f));
	exit;
}

require_once('filecache.inc.php');
////////////////////////////////////////////////
if (file_exists(dirname($f) . '/.htpasswd')) {
require('ft.idn.inc.php');
////////////////////////////////////////////////

    if (!file_exists($f)) die('File ' . $f . ' does not exist.');
    u5FileCacheHeaders($f,true);
    require_once('mime.inc.php');
    $ext = explode('.', basename($f));
    $ext = $ext[count($ext) - 1];
    header("Content-type: " . $m[strtolower($ext)]);
	  header('Content-length: ' . filesize($f));
    header("Content-Disposition:inline;filename=" . basename($f));
    $file = @fopen($f,"rb");
    if ($file===false) { http_response_code(404); exit; }
    while(!feof($file))
    {
	   print(@fread($file, 1024*8));
	   ob_flush();
	   flush();
    }
    fclose($file);
} else {
    $s = $_GET['s'] ?? '';
    if ($t != '' && $s != '') $f .= '?t=' . $t . '&s=' . $s;
    else if ($t != '') $f .= '?t=' . $t;
    header("Location: " . str_replace(($_SERVER['DOCUMENT_ROOT'] ?? ''), '', $f));
}
?>
