<!DOCTYPE html>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=WINDOWS-1252" />
<title>saving...</title>
</head>
<body>
<?php
require_once('connect.inc.php');
require_once('render.inc.php');
require_once('loginformsave.inc.php');
require_once __DIR__.'/formdata-version.inc.php';
$u5FormDataSubmittedVersion = (string)($_POST['u5cms_formversion'] ?? '');
unset($_POST['u5cms_formversion']);
if (($requireturnstileonfrontendformsave ?? '') === 'yes' || ($requiregooglerecaptchaonfrontendformsave ?? '') === 'yes') {
    require('grc2.php');
}
unset($_POST['u5-turnstile-widget']);
if (!empty($formSenderEvidenceRequired) && $formSenderEvidenceRequired !== 'no') {
    require_once __DIR__.'/form-evidence.inc.php';
    u5EvidenceRequireMode(1);
}

/////////////////////////////////////////////////////////////////////////////////////////////////
if (tnuoc($_POST)<1) die('ERROR: POST missing, please consult https://yuba.ch/post<script>alert("ERROR: POST missing, please consult https://yuba.ch/post")</script>');

$sql_a="SELECT * FROM resources WHERE deleted!=1 AND name='".mysql_real_escape_string($_GET['n'])."'";
$result_a=mysql_query($sql_a);
if ($result_a==false) {
echo 'SQL_a-Query failed!...!<p><script>alert("'.htmlXspecialchars(mysql_error()).'")</script>';
}
$num_a = mysql_num_rows($result_a);
if ($disableformsourcenamecheck!='yes'&&$num_a==0) die('ERROR: Source form does not exist<script>alert("ERROR: Source form does not exist")</script>');

$row_a = mysql_fetch_array($result_a);

$storedFormName = $row_a['name'] ?? $_GET['n'];
$useSiteWriter = u5FormUsesSiteWriter($row_a);
if ((!empty($formSenderEvidenceRequired) && $formSenderEvidenceRequired !== 'no') && ($useSiteWriter || !is_array($row_a) || $storedFormName !== $_GET['n'])) {
    http_response_code(409);
    exit('This form has no supported evidence storage path.');
}
if ($useSiteWriter && $storedFormName !== $_GET['n']) {
    http_response_code(400);
    exit('Invalid form name.');
}

include('ob.php');
$pexcheck = $ob;

if($pexcheck==false) $pexcheck=render(def($row_a['content_1'],$row_a['content_2'],$row_a['content_3'],$row_a['content_4'],$row_a['content_5']));

if(strpos($pexcheck,'ifrmonofillshared')>0)$isauthuser='';
else $isauthuser="AND authuser='".mysql_real_escape_string(u5flatidnlower($_SERVER['PHP_AUTH_USER']))."'";
if(strpos($pexcheck,'ifrmonofill')>0&&strpos($pexcheck,'ifrmonofillshared')<1) {
$ismformfs='1';
if($allowmultiu5formloginsonfrontendpages!='yes')if($_GET['o']!=pwdhsh($_SERVER['PHP_AUTH_USER']))die('<script>alert("Login Error.\nDo not use multiple logins in multiple tabs or windows in the same browser.");parent.document.getElementById("body").style.opacity=0.1;</script>');
}
else $ismformfs='';

$pexerror=0;
foreach ($_POST as $key=>$value) {

if(strpos($key,'_MAX_')>1) require('maxcalc.php');

if (str_replace(trim($key),'',$pexcheck)==$pexcheck && $key!='ed2cu' && $key!='frstsvrwnspgldtmstp' && strpos('x'.trim($key),'userupload')<1) $pexerror++;
}
if ($pexerror>0 && $disableformfieldchecker!='yes') die('ERROR: Data cannot be saved. Possible reasons: There are forbidden characters in the form field name attributes (e.g. space) or the form is not hosted on the site (in the CMS) receiving the POST data. Try setting $disableformfieldchecker=\'yes\'; in your u5CMS\'s config.php.<script>alert("ERROR: Data cannot be saved. Possible reasons: There are forbidden characters in the form field name attributes (e.g. space) or the form is not hosted on the site (in the CMS) receiving the POST data. Try setting $disableformfieldchecker=\'yes\'; in your u5CMS\'s config.php.")</script>');

/////////////////////////////////////////////////////////////////////////////////////////////////

$evidenceMode = !empty($formSenderEvidenceRequired) && $formSenderEvidenceRequired !== 'no';
$invalidFields = array();
if ($evidenceMode) {
    if ($ismformfs === '1') {
        http_response_code(409);
        exit('This form requires version checks and cannot use append-only sender evidence.');
    }
    try {
        $u5EvidenceOwner = u5EvidencePrepare($_POST, $pexcheck);
        $u5Identity = u5EvidenceIdentity($_SERVER['PHP_AUTH_USER'] ?? '', $_POST);
        if (isset($_POST['authuser'])) $_POST['authuser'] = $_SERVER['PHP_AUTH_USER'];
        if (isset($_POST['hash'])) $_POST['hash'] = $u5Identity['xml_sha256'];
    } catch (U5EvidenceFieldErrors $error) {
        $invalidFields = $error->fields;
    } catch (Throwable $error) {
        http_response_code(403);
        exit('Sender evidence unavailable.<script>alert("Form not saved. Please sign in again or contact support.");</script>');
    }
}
/* Include stored required controls omitted from the request in the normal field feedback. */
$fieldsToCheck = $_POST + $invalidFields;
$fieldStates = array();
$hasFieldErrors = false;
$foundliving = 0;
foreach ($fieldsToCheck as $key => $value) {
    $mandatory = strpos($key, '_mandatory') !== false;
    $living = strpos($key, 'living') == 1;
    if ($living) $foundliving = 1;
    $invalid = isset($invalidFields[$key])
        || ($key === 'youremail_mandatory' && strpos($value, '@') < 1)
        || ($living && ord($key[0]) != trim($value))
        || ($mandatory && trim($value) === '');
    if ($invalid || $mandatory || ($key === 'youremail' && $evidenceMode)) {
        // Field names in the CMS use Windows-1252. JSON keeps names out of executable JS.
        $encodedName = htmlentities($key, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'Windows-1252');
        $name = html_entity_decode($encodedName, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $fieldStates[$name] = $invalid;
        if ($invalid) $hasFieldErrors = true;
    }
}
if ($fieldStates) {
    ?>
<script>
(function (states) {
    var form = parent.document.forms.namedItem('u5form');
    if (!form) return;
    var firstInvalid = null;
    Array.prototype.forEach.call(form.elements, function (field) {
        if (!Object.prototype.hasOwnProperty.call(states, field.name)) return;
        var invalid = states[field.name];
        // Leave the site's optional contact control alone unless an earlier attempt marked it.
        if (field.name === 'youremail') {
            if (!invalid) {
                if (field.u5ContactStyle) {
                    field.style.borderColor = field.u5ContactStyle.border;
                    field.style.background = field.u5ContactStyle.background;
                    delete field.u5ContactStyle;
                }
                return;
            }
            if (!field.u5ContactStyle) field.u5ContactStyle = {border: field.style.borderColor, background: field.style.background};
        }
        field.style.borderColor = invalid ? 'red' : 'black';
        field.style.background = invalid ? 'yellow' : 'white';
        if (invalid && !firstInvalid && !field.disabled && field.type !== 'hidden') firstInvalid = field;
    });
    if (firstInvalid) {
        firstInvalid.focus();
        firstInvalid.scrollIntoView();
        parent.window.scrollBy(0, -100);
    }
})(<?php echo json_encode((object)$fieldStates, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS | JSON_INVALID_UTF8_SUBSTITUTE); ?>);
</script>
<?php
}
if ($invalidFields || $hasFieldErrors) die(0);

$email1='';
$email2='';
$head='';
$data='';
$thanks='';

$nt2me=explode(',',$_POST['nt2me']);
$nt2me=array_map('trim',$nt2me);

$nt2cu=explode(',',$_POST['nt2cu']);
$nt2cu=array_map('trim',$nt2cu);

$zendsubject=$_POST['thankssubject'];
if (trim($zendsubject)=='') $zendsubject='Quittung/Receipt/Acquit: '.$_SERVER['HTTP_HOST'];
$zendmessage=$_POST['thankstext']."\r\n\r\n";

foreach ($_POST as $key=>$value) {

if ($key!='ouremail' && $key!='thanks' && $key!='thankssubject' &&  $key!='thankstext'  &&  $key!='thanksgreetings' && strpos($key,'living')!=1) {

if (!in_array($key,$nt2me)) {
if($key=='firstsaverwins')$key='frstsvrwnspgldtmstp';
$head.='·'.str_replace(';',',.',$key).';';
$data.='·'.str_replace(';',',.',$value).';';
}

if ($_POST['qv2bo']!='off') if (!in_array($key,$nt2cu)) $zendmessage.=str_replace('_mandatory','*',$key).': '.str_replace(str_replace(basename($scripturi),'',$scripturi).'fileversions/useruploads/',str_replace(basename($scripturi),'',$scripturi).'ffff.php?f=',$value)."\r\n";
}


if($key=='thanks') $thanks=$value;
}

/////////////////////////////////////////////////////////////
$isliving=0;
if (str_replace(trim('living_mandatory'),'',$pexcheck)!=$pexcheck) $isliving=1;
if ($foundliving==0 && $isliving==1) die('ERROR!<script>alert("ERROR!");</script>');
/////////////////////////////////////////////////////////////

if (!empty($formSenderEvidenceRequired) && $formSenderEvidenceRequired !== 'no') {
    try {
        u5EvidenceSubmit($storedFormName, $u5EvidenceOwner, $u5Identity, $head, $data, $zendmessage);
    } catch (Throwable $error) {
        http_response_code(503);
        exit('Submission unavailable.<script>alert("Form not saved. Please contact support.");</script>');
    }
} else {
if ($_POST['ed2cu']=='on'||$ismformfs==1) {
require_once __DIR__.'/formdata-write-lock.inc.php';
$u5FormDataWriteLock=u5FormDataRequireWriteLock();
if ($_POST['id_mandatory']>0) $isid="AND datacsv LIKE '_". mysql_real_escape_string($_POST['id_mandatory']).";%'";
else $isid='';
$sql_b="SELECT * FROM formdata WHERE $mfwhereclause AND formname='".mysql_real_escape_string($_GET['n'])."' $isauthuser $isid ORDER BY id DESC LIMIT 0,1";
$u5FormDataVersionQuery=$sql_b;
$result_b=mysql_query($sql_b);
if ($result_b==false) echo 'SQL_b-Query failed!...!<p>';
$num_b = mysql_num_rows($result_b);
$row_b = mysql_fetch_array($result_b);

$foundthisformerauthuser=$row_b['authuser'];
$foundthisformerlastmut=$row_b['lastmut'];
$u5FormDataCurrentVersion=u5FormDataVersion($row_b);
require('saveversionconflict.inc.php');
}

if (!u5FormRunSiteWriter($storedFormName, $useSiteWriter)) {
$sql_a="INSERT INTO formdata
(
formname,headcsv,datacsv,time,ip,authuser,humantime,lastmut
) VALUES
(
'".mysql_real_escape_string($_GET['n'])."',
'".mysql_real_escape_string($head)."',
'".mysql_real_escape_string($data)."',
'".time()."',
'".mysql_real_escape_string($_SERVER['REMOTE_ADDR'])."',
'".mysql_real_escape_string(u5flatidnlower($_SERVER['PHP_AUTH_USER']))."',
'".mysql_real_escape_string(date('Y.m.d H:i:s'))."',
'".mysql_real_escape_string(time())."'
)";

//////////

if ($_POST['ed2cu']=='on'||$ismformfs==1) {

if ($num_b>0&&$_POST['ed2cu']=='on') {

$sql_c="SELECT id FROM formdata ORDER BY id DESC LIMIT 0,1";
$result_c=mysql_query($sql_c);
if ($result_c==false) die('SQL_c-Query failed!...!<p><script>alert("'.htmlXspecialchars(mysql_error()).'")</script>');
$row_c = mysql_fetch_array($result_c);
$newid=$row_c['id']+1;

$sql_c="UPDATE formdata SET id=$newid, status=6 WHERE formname='".mysql_real_escape_string($_GET['n'])."' AND id='".mysql_real_escape_string($row_b['id'])."' $isid";

if($head!=''||$data!='') {
$result_c=mysql_query($sql_c);
if ($result_c==false) die('SQL_c-Query failed!...!<p><script>alert("'.htmlXspecialchars(mysql_error()).'")</script>');
}

$sql_a="INSERT INTO formdata
(
id,formname,headcsv,datacsv,time,ip,authuser,humantime,status,notes,lastmut
) VALUES
(
'".mysql_real_escape_string($row_b['id'])."',
'".mysql_real_escape_string($_GET['n'])."',
'".mysql_real_escape_string($head)."',
'".mysql_real_escape_string($data)."',
'".time()."',
'".mysql_real_escape_string($_SERVER['REMOTE_ADDR'].' ('.mysql_real_escape_string($newid).') '.$_SERVER['PHP_AUTH_USER'].' '.date('Y.m.d H:i:s'))."',
'".mysql_real_escape_string(u5flatidnlower($_SERVER['PHP_AUTH_USER']))."',
'".mysql_real_escape_string(date('Y.m.d H:i:s'))."',
'".mysql_real_escape_string($row_b['status'])."',
'".mysql_real_escape_string($row_b['notes'])."',
'".mysql_real_escape_string(time())."'
)";
} //if num_b
} // if ed2cu

//////////

if($head!=''||$data!='') {
$result_a=mysql_query($sql_a);
if ($result_a==false) die('SQL_a-Query failed!...!<p><script>parent.u5form.submit();</script>');
}
} // Default form storage
if (isset($_POST['firstsaverwins'], $u5FormDataVersionQuery)) {
    $u5VersionResult=mysql_query($u5FormDataVersionQuery);
    if ($u5VersionResult===false) die('Form version could not be read.');
    $u5FormDataVersionAfterSave=u5FormDataVersion(mysql_fetch_array($u5VersionResult));
}
if (isset($u5FormDataWriteLock)) u5FormDataWriteUnlock($u5FormDataWriteLock);

$zendmessage.="\r\n\r\n".$_POST['thanksgreetings'];

include('config.php');
if ($_POST['in2my']!='off'){
$hzendsubject=$zendsubject;
$hzendmessage=$zendmessage;
//mail($mymail,'Formdata concerning '.$_GET['n'] ,'You have received formdata concerning '.$_GET['n'].'. Please consult '.str_replace(basename($scripturi),'',$scripturi).'u5admin/formdata.php');
$zendfrom=$mymail;
$zendname=$mymail;
$zendto=$mymail;
$zendsubject='Formdata concerning '.$_GET['n'];
$zendmessage='You have received formdata concerning '.$_GET['n'].'. Please consult '.str_replace(basename($scripturi),'',$scripturi).'u5admin/formdata.php';
include('zendmail.php');
$zendsubject=$hzendsubject;
$zendmessage=$hzendmessage;
}

if (strpos(trim($_POST['ouremail']),'@')>=1) $email1=trim($_POST['ouremail']);
if (strpos(trim($_POST['youremail']),'@')>=1) $email2=trim($_POST['youremail']);
if (strpos(trim($_POST['youremail_mandatory']),'@')>=1) $email2=trim($_POST['youremail_mandatory']);

$zendfrom=$email1;
$zendname=$email1;
$zendto=$email2;
if ($_POST['em2cu']!='off') if ($email1!='' && $email2!='') include('zendmail.php');

$zendfrom=$email1;
$zendname=$email1;
$zendto=$email1;
if ($_POST['em2me']!='off') if ($email1!='' && $email2!='') include('zendmail.php');

} // Standard submission
?>
<script type="text/javascript">
function firstsaverwins() {
if(parent)if(parent.u5form)if(parent.u5form.firstsaverwins)parent.u5form.firstsaverwins.value='<?php echo time()?>';
if(parent)if(parent.u5form)if(parent.u5form.u5cms_formversion)parent.u5form.u5cms_formversion.value='<?php echo $u5FormDataVersionAfterSave ?? ''?>';
}
if('<?php echo htmlspecialchars($thanks) ?>'.indexOf('(')<1){
ziel='index.php?c=<?php echo htmlspecialchars($thanks) ?>&l=<?php echo $_GET['l']?>&f=<?php echo $_GET['n']?>';
parent.u5form.action=ziel;
parent.u5form.target='_self';
firstsaverwins();
parent.u5form.submit();
}
<?php if(preg_match('/^\s*([A-Za-z_$][A-Za-z0-9_$]*(?:\.[A-Za-z_$][A-Za-z0-9_$]*)*)\s*\(\s*\)\s*$/',$thanks,$m)) echo 'else {firstsaverwins();if(parent&&typeof parent.'.$m[1].'==="function")parent.'.$m[1].'();};'?>;
<?php file_put_contents('fileversions/lastsave.txt',time()); ?>
</script>
</body>
</html>
