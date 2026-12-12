<?php
require_once('connect.inc.php');
if (u5OidcEnabled()) die('Credentials for this website are managed by its OIDC identity provider.');
if (isset($u5samlsalt) && $u5samlsalt != '') {
    die('Credentials for this website are managed by its SAML identity provider.');
}
if(function_exists('PWRESETexec'))PWRESETexec();
?>
<!DOCTYPE html>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=WINDOWS-1252" />
<title>u5CMS password reset for backend users</title>
<?php require('u5admin/backendcss.php') ?>
</head>
<body>
<h1>Reset my u5CMS backend user password</h1>
<?php 
// Keep recovery attempts separate from the request-mail cooldown.
// A bounded set of private files serialises concurrent use of the same link.
$resetToken = $_GET['c'] ?? '';
if ($resetToken !== '' || isset($_GET['i'])) {
    $resetId = $_GET['i'] ?? '';
    if (!is_string($resetId) || !preg_match('/^[1-9][0-9]{0,9}$/D', $resetId)
        || (int)$resetId > 2147483647 || !is_string($resetToken)
        || $resetToken === '' || strlen($resetToken) > 255 || trim($resetToken) !== $resetToken
        || preg_match('/[[:cntrl:]]/', $resetToken)) {
        exit('Reset URL invalid or expired.');
    }

    $resetKey = hash('sha256', $resetId . ':' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    $resetPath = __DIR__ . '/fileversions/.reset-' . substr(hash('sha256', $resetId), 0, 3);
    $resetLock = fopen($resetPath, 'c+b');
    if (!$resetLock || !flock($resetLock, LOCK_EX | LOCK_NB)) {
        exit('Please try again in a moment.');
    }
    $resetNow = time();
    $resetRecords = json_decode(stream_get_contents($resetLock, 16384), true);
    if (!is_array($resetRecords)) $resetRecords = [];
    foreach ($resetRecords as $key => $record) {
        if (($record[0] ?? 0) <= $resetNow) unset($resetRecords[$key]);
    }
    if (($resetRecords[$resetKey][1] ?? 0) >= 10) {
        exit('Too many attempts. Please try again in five minutes.');
    }
$sql_a="SELECT * FROM accounts WHERE hash='".mysql_real_escape_string($_GET['c'])."' AND id='".mysql_real_escape_string($_GET['i'])."'";
$result_a=mysql_query($sql_a);

if ($result_a==false) {
exit('Password reset is temporarily unavailable.');
}

$num_a = mysql_num_rows($result_a);
$row_a = mysql_fetch_array($result_a);
if ($num_a==0 || !hash_equals((string)$row_a['hash'], $resetToken)) {
    if (!isset($resetRecords[$resetKey])) {
        if (count($resetRecords) >= 128) array_shift($resetRecords);
        $resetRecords[$resetKey] = [$resetNow + 300, 0];
    }
    ++$resetRecords[$resetKey][1];
    $resetData = json_encode($resetRecords);
    rewind($resetLock);
    if (fwrite($resetLock, $resetData) !== strlen($resetData)
        || !ftruncate($resetLock, strlen($resetData)) || !fflush($resetLock)) {
        error_log('u5CMS could not persist the recovery attempt counter.');
    }
    fclose($resetLock);
    trxlog('expired (' . $resetId . ')');
echo('Reset URL invalid or expired.');      
exit;
}
function genRandomString() {
    $length = 10;
    $characters = '0123456789abcdefghijklmnopqrstuvwxyz';
    $string = '';    

    for ($p = 0; $p < $length; $p++) {
        $string .= $characters[mt_rand(0, strlen($characters))];
    }

    return $string;
}
$p=genRandomString();
$u5mail_reset_delivery = u5mail_account_address($row_a);
$hash=rand(1000000000,9999999999).rand(1000000000,9999999999);
if($doublepasswordmailing!='no')u5mail_duplicate(($row_a['email'] ?? ''),"Your new u5CMS backend user password","Your new u5CMS backend user password is $p");
$zendfrom=$mymail;
$zendname=$mymail;
$zendto=$u5mail_reset_delivery;
$zendsubject='Your new u5CMS backend user password';
$zendmessage="Your new u5CMS backend user password is $p";
include('zendmail.php');
if (!$u5mail_sent) exit;
?>

<h2>Step 3</h2>
<ul>
<li>An e-mail containing the new password was sent to <b><?php echo htmlXspecialchars($row_a['email']) ?></b></li>
<li>With the new password, <a href="u5admin">log in</a> now</li>
</ul>

<?php 
trxlog('reseted '.$row_a['email'].' ('.$row_a['id'].')');



require_once __DIR__ . '/provision-changes.inc.php';
u5ProvisionIdentityChange(__DIR__,true);
$sql_a="UPDATE accounts SET pw='".pwdhsh($p)."', hash='$hash' WHERE hash='".mysql_real_escape_string($_GET['c'])."' AND id='".mysql_real_escape_string($_GET['i'])."'";
$result_a=mysql_query($sql_a);

if ($result_a==false) {
echo 'SQL_a-Query failed!...!<p>';
}

}
else {
if (!isset($_POST['e']) || !is_string($_POST['e']) || trim($_POST['e']) === '') {
    exit('Please request a reset using the password reset form.');
}

if(!isset($waitsecondsbetweenpasswordresets))$waitsecondsbetweenpasswordresets=(60*10);
if(time()-file_get_contents('fileversions/lastreset.txt')<$waitsecondsbetweenpasswordresets){
echo('<script>location.href="reset.php"</script>');
exit;	
}

file_put_contents('fileversions/lastreset.txt',time());

$u5mail_reset_requested = $_POST['e'] ?? '';
try { $u5mail_reset_delivery = u5mail_account_storage(u5mail_address($u5mail_reset_requested)); }
catch (Throwable $error) { u5mail_error($error); exit; }
$e=str_replace(' ','',trim(($_POST['e'] ?? '')));
require_once('u5admin/u5idn.inc.php');
$e=u5mail_account_key($e);

if (strpos($e,'@')<1 || strpos($e,'.')<1) die('<script type="text/javascript">alert("You have to enter a valid e-mail address!");location.href="reset.php"</script>');
$sql_a="SELECT * FROM accounts WHERE email='".mysql_real_escape_string($e)."'";
$result_a=mysql_query($sql_a);

if ($result_a==false) {
echo 'SQL_a-Query failed!...!<p>';
}

$num_a = mysql_num_rows($result_a);

$row_a = mysql_fetch_array($result_a);

if ($num_a>0) {
try { $u5mail_reset_delivery = u5mail_account_recovery_address($row_a, $u5mail_reset_requested); }
catch (Throwable $error) { u5mail_error($error); exit; }


if($doublepasswordmailing!='no')u5mail_duplicate($u5mail_reset_delivery,"Link to reset your u5CMS backend user password","Please click this link to reset your u5CMS backend user password:\n\n".str_replace(basename($scripturi),'',$scripturi)."reset2.php?c=".$row_a['hash']."&i=".$row_a['id']);
$zendfrom=$mymail;
$zendname=$mymail;
$zendto=$u5mail_reset_delivery;
$zendsubject='Link to reset your u5CMS backend user password';
$zendmessage="Please click this link to reset your u5CMS backend user password:\n\n".str_replace(basename($scripturi),'',$scripturi)."reset2.php?c=".$row_a['hash']."&i=".$row_a['id'];
include('zendmail.php');
if (!$u5mail_sent) exit;

trxlog('resetrq '.$e.' ('.$row_a['id'].')');

}

else {

if($dontmailyouarenotmemberalerttopwreseters!='yes')if($doublepasswordmailing!='no')u5mail_duplicate($u5mail_reset_delivery,"Sorry, $e is not an existing u5CMS backend username.","Sorry, $e is not an existing u5CMS backend username.");
$zendfrom=$mymail;
$zendname=$mymail;
$zendto=$u5mail_reset_delivery;
$zendsubject="Sorry, $e is not an existing u5CMS backend username.";
$zendmessage="Sorry, $e is not an existing u5CMS backend username.";
if($dontmailyouarenotmemberalerttopwreseters!='yes') { include('zendmail.php'); if (!$u5mail_sent) exit; }

if($dontmailyouarenotmemberalerttoadmin!='yes')if($doublepasswordmailing!='no')u5mail_duplicate($mymail,"Sorry, $e is not an existing u5CMS backend username.","Sorry, $e is not an existing u5CMS backend username.");
$zendfrom=$mymail;
$zendname=$mymail;
$zendto=$mymail;
$zendsubject="Sorry, $e is not an existing u5CMS backend username.";
$zendmessage="Sorry, $e is not an existing u5CMS backend username.";
if($dontmailyouarenotmemberalerttoadmin!='yes')include('zendmail.php');

trxlog('notreseted '.$e);

}      


?>
<h2>Step 2</h2>
<ul>
<li>An e-mail was sent to <b><?php echo htmlXspecialchars($e) ?></b></li>
<li>Please find this e-mail in your inbox</li>
<li>If it is overdue, do not forget to have a look to your spam folder too</li>
<li>Follow the instructions in the e-mail</li>
</ul>
<?php } ?>
</body>
</html>