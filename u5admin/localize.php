<?php
require_once('connect.inc.php');
$publicFile = filter_input(INPUT_GET, 'publicfile');
if ($publicFile !== null) {
    require_once __DIR__.'/keepfilename-storage.inc.php';
    require_once __DIR__.'/publicfile-usage.inc.php';
    try {
        u5ExistingPublicFile(dirname(__DIR__), $publicFile);
        $fileMatches = u5PublicFileUsage($publicFile);
    } catch (RuntimeException $error) {
        http_response_code($error->getMessage() === 'File not found.' ? 404 : 500);
        exit(htmlspecialchars($error->getMessage()));
    }
    // This classic window and the repository controls use Windows-1252.
    $displayName = mb_encode_numericentity(htmlspecialchars($publicFile, ENT_QUOTES, 'UTF-8'), array(128, 0x10ffff, 0, 0x7fffffff), 'UTF-8');
} else {
    $displayName = $_GET['name'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=WINDOWS-1252"/>
    <title>localize <?php echo $displayName ?></title>
    <script>if('<?php echo $_GET['name']?>'=='::LOGINPAGE::'||'<?php echo $_GET['name']?>'=='LOGINPAGE::')location.href='defineloginglobals.php';</script>
    <script>
        // Localize can be opened directly from PIDVESA or from its Public files window.
        let repositoryWindow = null;
        try {
            if (opener && !opener.closed) {
                repositoryWindow = opener.parent.frames.i3 ? opener : opener.opener;
            }
        } catch (_) {}
    </script>
    <script src="shortcut.js"></script>
    <script>
        shortcut.add("Ctrl+S", function () {
            parent.close();
        })
    </script>
    <?php require('backendcss.php'); ?></head>

<body>
<h1><i><?php echo $displayName ?></i> is used in</h1>
<?php
if ($publicFile === null) {
require('../config.php');
$ormanualfullpath = '';
require_once('codeassets-usage.inc.php');
$codeType=mysql_query("SELECT typ FROM resources WHERE name='".mysql_real_escape_string($_GET['name'])."' LIMIT 1");
if ($codeType===false) die('Cannot inspect resource type.');
$codeType=mysql_fetch_assoc($codeType);
$codeUsage=$codeType && strtolower((string)$codeType['typ'])==='c' ? 'OR '.u5CodeAssetUsageSql($_GET['name']) : '';

$replacestart = "replace(replace(replace(replace(replace(replace(";
$replaceend = ",'[[[[',' '),'[[[',' '),'[[',' '),']]]]',' '),']]]',' '),']]',' ')";

if ($ignoremanualfullpaths != 'yes') $ormanualfullpath = "
OR
(" . $replacestart . "content_1" . $replaceend . " LIKE '%r/" . mysql_real_escape_string($_GET['name']) . "/%' OR " . $replacestart . "content_2" . $replaceend . " LIKE '%r/" . mysql_real_escape_string($_GET['name']) . "/%' OR " . $replacestart . "content_3" . $replaceend . " LIKE '%r/" . mysql_real_escape_string($_GET['name']) . "/%' OR " . $replacestart . "content_4" . $replaceend . " LIKE '%r/" . mysql_real_escape_string($_GET['name']) . "/%' OR " . $replacestart . "content_5" . $replaceend . " LIKE '%r/" . mysql_real_escape_string($_GET['name']) . "/%')
OR
(" . $replacestart . "title_1" . $replaceend . " LIKE '%r/" . mysql_real_escape_string($_GET['name']) . "/%' OR " . $replacestart . "title_2" . $replaceend . " LIKE '%r/" . mysql_real_escape_string($_GET['name']) . "/%' OR " . $replacestart . "title_3" . $replaceend . " LIKE '%r/" . mysql_real_escape_string($_GET['name']) . "/%' OR " . $replacestart . "title_4" . $replaceend . " LIKE '%r/" . mysql_real_escape_string($_GET['name']) . "/%' OR " . $replacestart . "title_5" . $replaceend . " LIKE '%r/" . mysql_real_escape_string($_GET['name']) . "/%')
OR
(" . $replacestart . "desc_1" . $replaceend . " LIKE '%r/" . mysql_real_escape_string($_GET['name']) . "/%' OR " . $replacestart . "desc_2" . $replaceend . " LIKE '%r/" . mysql_real_escape_string($_GET['name']) . "/%' OR " . $replacestart . "desc_3" . $replaceend . " LIKE '%r/" . mysql_real_escape_string($_GET['name']) . "/%' OR " . $replacestart . "desc_4" . $replaceend . " LIKE '%r/" . mysql_real_escape_string($_GET['name']) . "/%' OR " . $replacestart . "desc_5" . $replaceend . " LIKE '%r/" . mysql_real_escape_string($_GET['name']) . "/%')
OR
(" . $replacestart . "key_1" . $replaceend . " LIKE '%r/" . mysql_real_escape_string($_GET['name']) . "/%' OR " . $replacestart . "key_2" . $replaceend . " LIKE '%r/" . mysql_real_escape_string($_GET['name']) . "/%' OR " . $replacestart . "key_3" . $replaceend . " LIKE '%r/" . mysql_real_escape_string($_GET['name']) . "/%' OR " . $replacestart . "key_4" . $replaceend . " LIKE '%r/" . mysql_real_escape_string($_GET['name']) . "/%' OR " . $replacestart . "key_5" . $replaceend . " LIKE '%r/" . mysql_real_escape_string($_GET['name']) . "/%')

OR
(" . $replacestart . "content_1" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "content_2" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "content_3" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "content_4" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "content_5" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\"%')
OR
(" . $replacestart . "title_1" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "title_2" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "title_3" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "title_4" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "title_5" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\"%')
OR
(" . $replacestart . "desc_1" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "desc_2" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "desc_3" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "desc_4" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "desc_5" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\"%')
OR
(" . $replacestart . "key_1" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "key_2" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "key_3" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "key_4" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "key_5" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\"%')

OR
(" . $replacestart . "content_1" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "&%' OR " . $replacestart . "content_2" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "&%' OR " . $replacestart . "content_3" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "&%' OR " . $replacestart . "content_4" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "&%' OR " . $replacestart . "content_5" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "&%')
OR
(" . $replacestart . "title_1" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "&%' OR " . $replacestart . "title_2" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "&%' OR " . $replacestart . "title_3" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "&%' OR " . $replacestart . "title_4" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "&%' OR " . $replacestart . "title_5" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "&%')
OR
(" . $replacestart . "desc_1" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "&%' OR " . $replacestart . "desc_2" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "&%' OR " . $replacestart . "desc_3" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "&%' OR " . $replacestart . "desc_4" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "&%' OR " . $replacestart . "desc_5" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "&%')
OR
(" . $replacestart . "key_1" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "&%' OR " . $replacestart . "key_2" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "&%' OR " . $replacestart . "key_3" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "&%' OR " . $replacestart . "key_4" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "&%' OR " . $replacestart . "key_5" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "&%')

OR
(" . $replacestart . "content_1" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\'%' OR " . $replacestart . "content_2" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\'%' OR " . $replacestart . "content_3" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\'%' OR " . $replacestart . "content_4" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\'%' OR " . $replacestart . "content_5" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\'%')
OR
(" . $replacestart . "title_1" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\'%' OR " . $replacestart . "title_2" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\'%' OR " . $replacestart . "title_3" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\'%' OR " . $replacestart . "title_4" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\'%' OR " . $replacestart . "title_5" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\'%')
OR
(" . $replacestart . "desc_1" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\'%' OR " . $replacestart . "desc_2" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\'%' OR " . $replacestart . "desc_3" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\'%' OR " . $replacestart . "desc_4" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\'%' OR " . $replacestart . "desc_5" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\'%')
OR
(" . $replacestart . "key_1" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\'%' OR " . $replacestart . "key_2" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\'%' OR " . $replacestart . "key_3" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\'%' OR " . $replacestart . "key_4" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\'%' OR " . $replacestart . "key_5" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\'%')

OR
(" . $replacestart . "content_1" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\\\\\%' OR " . $replacestart . "content_2" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\\\\\%' OR " . $replacestart . "content_3" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\\\\\%' OR " . $replacestart . "content_4" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\\\\\%' OR " . $replacestart . "content_5" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\\\\\%')
OR
(" . $replacestart . "title_1" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\\\\\%' OR " . $replacestart . "title_2" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\\\\\%' OR " . $replacestart . "title_3" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\\\\\%' OR " . $replacestart . "title_4" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\\\\\%' OR " . $replacestart . "title_5" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\\\\\%')
OR
(" . $replacestart . "desc_1" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\\\\\%' OR " . $replacestart . "desc_2" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\\\\\%' OR " . $replacestart . "desc_3" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\\\\\%' OR " . $replacestart . "desc_4" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\\\\\%' OR " . $replacestart . "desc_5" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\\\\\%')
OR
(" . $replacestart . "key_1" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\\\\\%' OR " . $replacestart . "key_2" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\\\\\%' OR " . $replacestart . "key_3" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\\\\\%' OR " . $replacestart . "key_4" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\\\\\%' OR " . $replacestart . "key_5" . $replaceend . " LIKE '%c=" . mysql_real_escape_string($_GET['name']) . "\\\\\%')
";

$sql_a = "SELECT * FROM resources WHERE deleted!=1 AND name!='-' AND
(

(" . $replacestart . "content_1" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "content_2" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "content_3" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "content_4" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "content_5" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "]%')
OR
(" . $replacestart . "content_1" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "content_2" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "content_3" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "content_4" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "content_5" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "]%')
OR
(" . $replacestart . "content_1" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "content_2" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "content_3" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "content_4" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "content_5" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "?%')
OR
(" . $replacestart . "content_1" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "content_2" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "content_3" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "content_4" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "content_5" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "?%')
OR
(" . $replacestart . "content_1" . $replaceend . " LIKE '%[go:]" . mysql_real_escape_string($_GET['name']) . "[:go]%' OR " . $replacestart . "content_2" . $replaceend . " LIKE '%[go:]" . mysql_real_escape_string($_GET['name']) . "[:go]%' OR " . $replacestart . "content_3" . $replaceend . " LIKE '%[go:]" . mysql_real_escape_string($_GET['name']) . "[:go]%' OR " . $replacestart . "content_4" . $replaceend . " LIKE '%[go:]" . mysql_real_escape_string($_GET['name']) . "[:go]%' OR " . $replacestart . "content_5" . $replaceend . " LIKE '%[go:]" . mysql_real_escape_string($_GET['name']) . "[:go]%')
OR
(" . $replacestart . "content_1" . $replaceend . " LIKE '%[lo:]" . mysql_real_escape_string($_GET['name']) . "[:lo]%' OR " . $replacestart . "content_2" . $replaceend . " LIKE '%[lo:]" . mysql_real_escape_string($_GET['name']) . "[:lo]%' OR " . $replacestart . "content_3" . $replaceend . " LIKE '%[lo:]" . mysql_real_escape_string($_GET['name']) . "[:lo]%' OR " . $replacestart . "content_4" . $replaceend . " LIKE '%[lo:]" . mysql_real_escape_string($_GET['name']) . "[:lo]%' OR " . $replacestart . "content_5" . $replaceend . " LIKE '%[lo:]" . mysql_real_escape_string($_GET['name']) . "[:lo]%')
OR
(" . $replacestart . "content_1" . $replaceend . " LIKE '%name=\"thanks\" value=\"" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "content_2" . $replaceend . " LIKE '%name=\"thanks\" value=\"" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "content_3" . $replaceend . " LIKE '%name=\"thanks\" value=\"" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "content_4" . $replaceend . " LIKE '%name=\"thanks\" value=\"" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "content_5" . $replaceend . " LIKE '%name=\"thanks\" value=\"" . mysql_real_escape_string($_GET['name']) . "\"%')

 OR

(" . $replacestart . "title_1" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "title_2" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "title_3" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "title_4" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "title_5" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "]%')
OR
(" . $replacestart . "title_1" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "title_2" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "title_3" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "title_4" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "title_5" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "]%')
OR
(" . $replacestart . "title_1" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "title_2" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "title_3" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "title_4" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "title_5" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "?%')
OR
(" . $replacestart . "title_1" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "title_2" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "title_3" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "title_4" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "title_5" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "?%')
OR
(" . $replacestart . "title_1" . $replaceend . " LIKE '%[go:]" . mysql_real_escape_string($_GET['name']) . "[:go]%' OR " . $replacestart . "title_2" . $replaceend . " LIKE '%[go:]" . mysql_real_escape_string($_GET['name']) . "[:go]%' OR " . $replacestart . "title_3" . $replaceend . " LIKE '%[go:]" . mysql_real_escape_string($_GET['name']) . "[:go]%' OR " . $replacestart . "title_4" . $replaceend . " LIKE '%[go:]" . mysql_real_escape_string($_GET['name']) . "[:go]%' OR " . $replacestart . "title_5" . $replaceend . " LIKE '%[go:]" . mysql_real_escape_string($_GET['name']) . "[:go]%')
OR
(" . $replacestart . "title_1" . $replaceend . " LIKE '%[lo:]" . mysql_real_escape_string($_GET['name']) . "[:lo]%' OR " . $replacestart . "title_2" . $replaceend . " LIKE '%[lo:]" . mysql_real_escape_string($_GET['name']) . "[:lo]%' OR " . $replacestart . "title_3" . $replaceend . " LIKE '%[lo:]" . mysql_real_escape_string($_GET['name']) . "[:lo]%' OR " . $replacestart . "title_4" . $replaceend . " LIKE '%[lo:]" . mysql_real_escape_string($_GET['name']) . "[:lo]%' OR " . $replacestart . "title_5" . $replaceend . " LIKE '%[lo:]" . mysql_real_escape_string($_GET['name']) . "[:lo]%')
OR
(" . $replacestart . "title_1" . $replaceend . " LIKE '%name=\"thanks\" value=\"" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "title_2" . $replaceend . " LIKE '%name=\"thanks\" value=\"" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "title_3" . $replaceend . " LIKE '%name=\"thanks\" value=\"" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "title_4" . $replaceend . " LIKE '%name=\"thanks\" value=\"" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "title_5" . $replaceend . " LIKE '%name=\"thanks\" value=\"" . mysql_real_escape_string($_GET['name']) . "\"%')

 OR
 
(" . $replacestart . "desc_1" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "desc_2" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "desc_3" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "desc_4" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "desc_5" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "]%')
OR
(" . $replacestart . "desc_1" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "desc_2" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "desc_3" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "desc_4" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "desc_5" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "]%')
OR
(" . $replacestart . "desc_1" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "desc_2" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "desc_3" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "desc_4" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "desc_5" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "?%')
OR
(" . $replacestart . "desc_1" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "desc_2" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "desc_3" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "desc_4" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "desc_5" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "?%')
OR
(" . $replacestart . "desc_1" . $replaceend . " LIKE '%[go:]" . mysql_real_escape_string($_GET['name']) . "[:go]%' OR " . $replacestart . "desc_2" . $replaceend . " LIKE '%[go:]" . mysql_real_escape_string($_GET['name']) . "[:go]%' OR " . $replacestart . "desc_3" . $replaceend . " LIKE '%[go:]" . mysql_real_escape_string($_GET['name']) . "[:go]%' OR " . $replacestart . "desc_4" . $replaceend . " LIKE '%[go:]" . mysql_real_escape_string($_GET['name']) . "[:go]%' OR " . $replacestart . "desc_5" . $replaceend . " LIKE '%[go:]" . mysql_real_escape_string($_GET['name']) . "[:go]%')
OR
(" . $replacestart . "desc_1" . $replaceend . " LIKE '%[lo:]" . mysql_real_escape_string($_GET['name']) . "[:lo]%' OR " . $replacestart . "desc_2" . $replaceend . " LIKE '%[lo:]" . mysql_real_escape_string($_GET['name']) . "[:lo]%' OR " . $replacestart . "desc_3" . $replaceend . " LIKE '%[lo:]" . mysql_real_escape_string($_GET['name']) . "[:lo]%' OR " . $replacestart . "desc_4" . $replaceend . " LIKE '%[lo:]" . mysql_real_escape_string($_GET['name']) . "[:lo]%' OR " . $replacestart . "desc_5" . $replaceend . " LIKE '%[lo:]" . mysql_real_escape_string($_GET['name']) . "[:lo]%')
OR
(" . $replacestart . "desc_1" . $replaceend . " LIKE '%name=\"thanks\" value=\"" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "desc_2" . $replaceend . " LIKE '%name=\"thanks\" value=\"" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "desc_3" . $replaceend . " LIKE '%name=\"thanks\" value=\"" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "desc_4" . $replaceend . " LIKE '%name=\"thanks\" value=\"" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "desc_5" . $replaceend . " LIKE '%name=\"thanks\" value=\"" . mysql_real_escape_string($_GET['name']) . "\"%')

 OR

(" . $replacestart . "key_1" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "key_2" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "key_3" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "key_4" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "key_5" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "]%')
OR
(" . $replacestart . "key_1" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "key_2" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "key_3" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "key_4" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "]%' OR " . $replacestart . "key_5" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "]%')
OR
(" . $replacestart . "key_1" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "key_2" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "key_3" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "key_4" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "key_5" . $replaceend . " LIKE '%[" . mysql_real_escape_string($_GET['name']) . "?%')
OR
(" . $replacestart . "key_1" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "key_2" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "key_3" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "key_4" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "?%' OR " . $replacestart . "key_5" . $replaceend . " LIKE '%:" . mysql_real_escape_string($_GET['name']) . "?%')
OR
(" . $replacestart . "key_1" . $replaceend . " LIKE '%[go:]" . mysql_real_escape_string($_GET['name']) . "[:go]%' OR " . $replacestart . "key_2" . $replaceend . " LIKE '%[go:]" . mysql_real_escape_string($_GET['name']) . "[:go]%' OR " . $replacestart . "key_3" . $replaceend . " LIKE '%[go:]" . mysql_real_escape_string($_GET['name']) . "[:go]%' OR " . $replacestart . "key_4" . $replaceend . " LIKE '%[go:]" . mysql_real_escape_string($_GET['name']) . "[:go]%' OR " . $replacestart . "key_5" . $replaceend . " LIKE '%[go:]" . mysql_real_escape_string($_GET['name']) . "[:go]%')
OR
(" . $replacestart . "key_1" . $replaceend . " LIKE '%[lo:]" . mysql_real_escape_string($_GET['name']) . "[:lo]%' OR " . $replacestart . "key_2" . $replaceend . " LIKE '%[lo:]" . mysql_real_escape_string($_GET['name']) . "[:lo]%' OR " . $replacestart . "key_3" . $replaceend . " LIKE '%[lo:]" . mysql_real_escape_string($_GET['name']) . "[:lo]%' OR " . $replacestart . "key_4" . $replaceend . " LIKE '%[lo:]" . mysql_real_escape_string($_GET['name']) . "[:lo]%' OR " . $replacestart . "key_5" . $replaceend . " LIKE '%[lo:]" . mysql_real_escape_string($_GET['name']) . "[:lo]%')
OR
(" . $replacestart . "key_1" . $replaceend . " LIKE '%name=\"thanks\" value=\"" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "key_2" . $replaceend . " LIKE '%name=\"thanks\" value=\"" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "key_3" . $replaceend . " LIKE '%name=\"thanks\" value=\"" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "key_4" . $replaceend . " LIKE '%name=\"thanks\" value=\"" . mysql_real_escape_string($_GET['name']) . "\"%' OR " . $replacestart . "key_5" . $replaceend . " LIKE '%name=\"thanks\" value=\"" . mysql_real_escape_string($_GET['name']) . "\"%')

OR

   (typ='f' AND (
   
(" . $replacestart . "content_1" . $replaceend . " LIKE '" . mysql_real_escape_string($_GET['name']) . "' OR " . $replacestart . "content_2" . $replaceend . " LIKE '" . mysql_real_escape_string($_GET['name']) . "' OR " . $replacestart . "content_3" . $replaceend . " LIKE '" . mysql_real_escape_string($_GET['name']) . "' OR " . $replacestart . "content_4" . $replaceend . " LIKE '" . mysql_real_escape_string($_GET['name']) . "' OR " . $replacestart . "content_5" . $replaceend . " LIKE '" . mysql_real_escape_string($_GET['name']) . "')

    ))

OR

   (name='".mysql_real_escape_string(u5CodeTemplateName())."' AND (
   
(" . $replacestart . "content_1" . $replaceend . " LIKE '%{{{" . mysql_real_escape_string($_GET['name']) . "}}}%' OR " . $replacestart . "content_1" . $replaceend . " LIKE '%[_" . mysql_real_escape_string($_GET['name']) . "_]%')

    ))

$ormanualfullpath

$codeUsage

)
ORDER BY typ, name
";

$result_a = mysql_query($sql_a);
if ($result_a == false) echo 'SQL_a-Query failed!...!<p>';

$num_a = mysql_num_rows($result_a);
} else {
    $num_a = count($fileMatches);
}

for ($i_a = 0; $i_a < $num_a; $i_a++) {
    $row_a = $publicFile === null ? mysql_fetch_array($result_a) : $fileMatches[$i_a];

    if ($row_a['deleted'] == 2) $isarchived = '<small><small>(a)</small></small>';
    else $isarchived = '';

    echo '<a style="text-decoration:none" title="localize (where linked in)" href="localize.php?name=' . $row_a['name'] . '"><span id="o_'.$row_a['name'].'">L</span></a>&nbsp;';
    echo '<a style="text-decoration:none" title="focus in repository" href="javascript:void(0)" onclick="if(!repositoryWindow){alert(\'Context window missing!\')} else {repositoryWindow.parent.i3.location.href=\'focus.php?c=' . $row_a['name'] . '\'}">F</a>&nbsp;';

    if ($row_a['typ'] == 'p') echo $row_a['typ'] . ': ' . '<a style="text-decoration:none" title="Open right (+Alt=left)" href="javascript:void(0)" onclick="if(!repositoryWindow){alert(\'Context window missing!\')} else{if(event.altKey)repositoryWindow.parent.i3.parent.i1.lgotopage(\'' . $row_a['name'] . '\');else repositoryWindow.parent.i3.parent.i2.gotopage(\'' . $row_a['name'] . '\')}">' . $row_a['name'] . '</a> ' . $isarchived . '<br>';
    else  echo $row_a['typ'] . ': ' . $row_a['name'] . ' ' . $isarchived . ' ' . '<a style="text-decoration:none" title="show link to data" href="javascript:void(0)" onclick="if(!repositoryWindow){alert(\'Context window missing!\')} else{repositoryWindow.parent.i3.location.href=\'open.php?name=' . $row_a['name'] . '&typ=' . $row_a['typ'] . '\'}">&rarr;</a><br>';
}

if ($num_a == 0) {
echo 'NOWHERE';

    if ($publicFile === null) {
    $sql_a = "SELECT typ FROM resources WHERE name='" . mysql_real_escape_string($_GET['name']) . "'";
    $result_a = mysql_query($sql_a);
    if ($result_a == false) echo 'SQL_a-Query schlug fehl!...!<p>';
    $row_a = mysql_fetch_array($result_a);
    if ($row_a['typ'] == 'c') echo ' (CSS imports are not localized)';
    }
}
?>
<?php if ($publicFile !== null) { include('selfclose.inc.php'); } else { include('focuslinktitle.inc.php'); } ?>
<?php 
$sqlget="SELECT * FROM resources WHERE deleted!=1";
$h=sha1($username.$password.$_SERVER['PHP_AUTH_USER'].$_SERVER['PHP_AUTH_PW'].$sqlget)
?>
<iframe style="display:none" src="filter2.inc.php?sql=<?php echo rawurlencode($sqlget)?>&h=<?php echo $h ?>"></iframe>
</body>
</html>
