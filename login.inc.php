<?php
require_once('connect.inc.php');
u5ValidateTextRequest($_GET,array('c','n'));
require_once('u5admin/u5idn.inc.php');

if ($autoresolvefastcgiproblems == 'yes') {
    if ($basicauthvarname == '') $basicauthvarname = 'HTTP_AUTHORIZATION';
    list($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW']) = explode(':', base64_decode(substr($_SERVER[$basicauthvarname], 6)));
}

if ($usesessioninsteadofbasicauth != 'no') {
    require_once __DIR__ . '/trusteddevice.inc.php';
    $u5TrustedDeviceSession = u5TrustedDeviceResume();
    if (is_array($u5TrustedDeviceSession)) {
        $_SERVER['PHP_AUTH_USER'] = $u5TrustedDeviceSession['username'];
        $_SERVER['PHP_AUTH_PW'] = $u5TrustedDeviceSession['password_cookie'];
        $_COOKIE['u'] = $_SERVER['PHP_AUTH_USER'];
        $_COOKIE['p'] = $_SERVER['PHP_AUTH_PW'];
    } else {
        u5ValidateTextRequest($_COOKIE,array('u','p'));
        $_SERVER['PHP_AUTH_USER'] = $_COOKIE['u'] ?? '';
        $_SERVER['PHP_AUTH_PW'] = $_COOKIE['p'] ?? '';
    }
    if (!u5OidcRequired()) {
        setcookie('u', ($_SERVER['PHP_AUTH_USER'] ?? ''), 0, '/', '', $httpsisinuse, true);
        setcookie('p', ($_SERVER['PHP_AUTH_PW'] ?? ''), 0, '/', '', $httpsisinuse, true);
    }
}

$_SERVER['PHP_AUTH_USER'] = trim(($_SERVER['PHP_AUTH_USER'] ?? ''));
$_SERVER['PHP_AUTH_PW'] = trim(($_SERVER['PHP_AUTH_PW'] ?? ''));
$unknown = 'unknown';

if ($usesessioninsteadofbasicauth == 'no') {
$_SERVER['PHP_AUTH_USER']=u5allnument($_SERVER['PHP_AUTH_USER']);
$_SERVER['PHP_AUTH_USER']=html_entity_decode(($_SERVER['PHP_AUTH_USER'] ?? ''), ENT_COMPAT,'WINDOWS-1252');
$_SERVER['PHP_AUTH_PW']=u5allnument($_SERVER['PHP_AUTH_PW']);
$_SERVER['PHP_AUTH_PW']=html_entity_decode(($_SERVER['PHP_AUTH_PW'] ?? ''), ENT_COMPAT,'WINDOWS-1252');
}
require_once __DIR__.'/onlymine.inc.php';
$u5DomainLogin=u5onlymineUsesDomain() && strpos($_SERVER['PHP_AUTH_USER'],'@')!==false;
$u5LoginDomain=$u5DomainLogin ? u5onlymineRemotepart($_SERVER['PHP_AUTH_USER']) : '';
$_SERVER['PHP_AUTH_USER']=u5flatidn($_SERVER['PHP_AUTH_USER']);


if (!isset($_GET['c'])) $_GET['c'] = '';
if (!isset($_GET['n'])) $_GET['n'] = '';
if ($_GET['c'] == '' && $_GET['n'] != '') $_GET['c'] = $_GET['n'];
if (!isset($thatpage) || $thatpage == '') $thatpage = $_GET['c'];

require_once __DIR__ . '/provision-changes.inc.php';
$u5PendingLogins=u5ProvisionPendingLogins(__DIR__,(string)$thatpage);
if ($u5PendingLogins===null) {
    $sql = "SELECT name, logins FROM resources WHERE logins NOT LIKE '' AND name='" . mysql_real_escape_string($thatpage) . "'";
    $result = mysql_query($sql);
    $num = @mysql_num_rows($result);
} else {
    $num=1;
}

if ($num > 0) {
if ($u5DomainLogin && !u5onlymineDomainMatchesLogin($u5LoginDomain,$_SERVER['PHP_AUTH_USER'])) {
    http_response_code(403);
    exit('The account domain cannot be verified from its stored login name.');
}

    if ($unknown != 'ok' || $_SERVER['PHP_AUTH_USER'] == '' || $_SERVER['PHP_AUTH_PW'] == '') {
        if ($u5PendingLogins===null) {
            $sql = "SELECT name, logins FROM resources WHERE name='" . mysql_real_escape_string($thatpage) . "'";
            $result = mysql_query($sql);
            if ($result == false) die('SQL_a-Query failed!...!<p>');
            $num = @mysql_num_rows($result);
            $row = mysql_fetch_array($result);
        } else {
            $row=array('logins'=>$u5PendingLogins);
        }
            if ($row['logins']!=='') require('login.idn.inc.php');
			if (str_replace('?' . u5flatidnlower($_SERVER['PHP_AUTH_USER']) . ':' . $_SERVER['PHP_AUTH_PW'] . ';', '', ($row['logins'] ?? '')) != $row['logins']) $unknown = 'ok';
        }
/////////////////////////////////////////////////////////////////////////////////////////////

    $accountFields = 'email, pw';
    if ($u5DomainLogin) {
        require_once __DIR__.'/mail/accounts.php';
        if (u5mail_account_delivery_column(false)) $accountFields .= ', email_delivery';
    }
    $sql_a = "SELECT $accountFields FROM accounts";
    $result_a = mysql_query($sql_a);
    if ($result_a == false) echo 'SQL_a-Query failed!...!<p>';

    $num_a = mysql_num_rows($result_a);

    for ($i_a = 0; $i_a < $num_a; $i_a++) {
        $row_a = mysql_fetch_array($result_a);
        if ($u5DomainLogin && u5onlymineRemotepart(u5mail_account_address($row_a))!==$u5LoginDomain) continue;
        if ($usesessioninsteadofbasicauth != 'no') {
            if (u5flatidnlower($_SERVER['PHP_AUTH_USER']) == u5flatidnlower($row_a['email']) && $_SERVER['PHP_AUTH_PW'] == pwdcookieget($row_a['pw'])) $unknown = 'ok';
        } else {
            if (u5flatidnlower($row_a['email']) == u5flatidnlower($_SERVER['PHP_AUTH_USER']) && $row_a['pw'] == pwdhsh($_SERVER['PHP_AUTH_PW'])) $unknown = 'ok';
        }
    }
/////////////////////////////////////////////////////////////////////////////////////////////
if($automaticallyskipintranetlogin!='yes' || $thatpage[0]!='!') {
    if ($unknown != 'ok' || $_SERVER['PHP_AUTH_USER'] == '' || $_SERVER['PHP_AUTH_PW'] == '') {
        if (u5OidcRequired()) u5OidcLoginPrompt($_SERVER['REQUEST_URI'] ?? '');
        include('config.php');
        if ($usesessioninsteadofbasicauth == 'no') {
            if(!isset($u5cmsrealm))$u5cmsrealm='LOGIN';
			header('WWW-Authenticate: Basic realm="'.$u5cmsrealm.'", charset="UTF-8"');
            header('HTTP/1.0 401 Unauthorized');
            echo '<script>history.go(-1)</script>';
        } else {
     		require('attempt.php');
			echo '<script>location.href="index.php?c=_login&u="+escape(location.href)</script>';
		}
        exit;
    }
}
}
if ($num > 0) {
include('config.php');
if(function_exists('INTRANETexec'))INTRANETexec();
}
