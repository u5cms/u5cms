<?php require_once('connect.inc.php');
require_once __DIR__.'/resource-mutation.inc.php';require_once('t2.php'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=WINDOWS-1252" />
<?php require('backendcss.php'); ?></head>
<body id="body" bgcolor="#339900" text="#FFFFFF" leftmargin="0" topmargin="0" marginwidth="0" marginheight="0">
<?php
require_once __DIR__.'/resource-save.inc.php';
$u5EditorSnapshot=u5SaveSnapshot($_POST['name']);
require('archivecheck.inc.php');
$deleted=$u5EditorSnapshot['deleted'];

$row_a=$u5EditorSnapshot;
$u5SaveRevision=u5SaveNextRevision($row_a);
$u5SavePolicyConflict=$_POST['coco']<$row_a['lastmut'] && (($checksaveversionconflictinbackend!='none'&&$checksaveversionconflictinbackend!='foreign')||($checksaveversionconflictinbackend=='foreign'&&trim(u5flatidnlower($row_a['operator']))!=trim(u5flatidnlower($_SERVER['PHP_AUTH_USER']))));
$changes=array(
    'content_1'=>trim($_POST['content_1']),
    'title_1'=>trim($_POST['title_1']),
    'desc_1'=>trim($_POST['desc_1']),
    'content_2'=>trim($_POST['content_2']),
    'title_2'=>trim($_POST['title_2']),
    'desc_2'=>trim($_POST['desc_2']),
    'content_3'=>trim($_POST['content_3']),
    'title_3'=>trim($_POST['title_3']),
    'desc_3'=>trim($_POST['desc_3']),
    'content_4'=>trim($_POST['content_4']),
    'title_4'=>trim($_POST['title_4']),
    'desc_4'=>trim($_POST['desc_4']),
    'content_5'=>trim($_POST['content_5']),
    'title_5'=>trim($_POST['title_5']),
    'desc_5'=>trim($_POST['desc_5']),
    'hidden'=>0,
    'operator'=>u5flatidnlower($_SERVER['PHP_AUTH_USER']),
    'ip'=>$_SERVER['REMOTE_ADDR'],
    'deleted'=>$deleted,
    'typ'=>$_GET['typ'],
    'ishomepage'=>0
);
// Caption editors omit search keys and access rules; only explicit fields may change them.
foreach (array('key_1','key_2','key_3','key_4','key_5','logins') as $field) {
    if (array_key_exists($field,$_POST)) {
        if (!is_string($_POST[$field])) throw new RuntimeException('Invalid metadata field.');
        $changes[$field]=trim($_POST[$field]);
    }
}
$conflict='';
if ($u5SavePolicyConflict || !u5SaveResource($row_a,$changes,$u5SaveRevision)) {
$conflict='(!)';
$row_a=u5SaveSnapshot($_POST['name']);
$u5SaveRevision=(int)$row_a['lastmut'];
?>
<div style="display:none" id="e"><?php echo str_replace('<','',str_replace('>','',$row_a['operator'])) ?></div>
<script>
msgconflict='CONFLICT(!)\n\nYour data has been saved only in the section «text versions» but it is not functional.\n\nReason: '+document.getElementById('e').innerHTML+' has saved this data in a new version during your editing session (at <?php echo date('Y-m-d H:i:s',$row_a['lastmut'])?>).\n\nPlease find your changes in the section «text versions» and merge it manually into '+document.getElementById('e').innerHTML+'\'s work.';
if(window.name=='ametai'){
}
</script>
<?php 
}


// Retain unposted columns, including SQL NULL and original character bytes, in history.
$history=$changes;
$history['operator']=$_SERVER['PHP_AUTH_USER'].$conflict;
$history['lastmut']=$conflict==='' ? $u5SaveRevision : time();
$columns=array();$values=array();
foreach (u5SaveFields() as $field) {
    $column=u5RenameStorageIdentifier($field);
    $columns[]=$column;
    $values[]=array_key_exists($field,$history) ? "'".mysql_real_escape_string((string)$history[$field])."'" : $column;
}
$sql_a='INSERT INTO resources_log ('.implode(',',$columns).') SELECT '.implode(',',$values).
       " FROM resources WHERE name='".mysql_real_escape_string($_POST['name'])."' AND deleted=".(int)$deleted.' LIMIT 1';
if (!mysql_query($sql_a) || mysql_affected_rows()!==1) die('Could not record the metadata text version.');

trxlog('metadata'.$conflict.' '.$_POST['name']);
?> 

<?php 
if ($conflict!='') echo "
<script>
setTimeout(\"foundconflict()\",1);
function foundconflict() {
alert(msgconflict);
window.open('textversions.php?c=".$_POST['name']."','_blank','toolbar=0,location=0,status=1,screenX=1000,screenY=0,top=0,left=1000,menubar=0,scrollbars=1,resizable=1,width=640,height=500');
location.href='".$_GET['uri']."?name=".mysql_real_escape_string($_POST['name'])."&typ=".$_GET['typ']."';
if(window.name=='ametai'){parent.document.getElementById('sacabu').style.display='none';parent.location.href=parent.location.href};
}
</script>";

else {
?>


<script>
if(opener)if(opener.parent)if(opener.parent.save)opener.parent.save.location.href='done.php?n=updated <?php echo $_POST['name']?>';
if(parent)if(parent.parent)if(parent.parent.opener)if(parent.parent.opener.parent)if(parent.parent.opener.parent.save)parent.parent.opener.parent.save.location.href='done.php?n=updated <?php echo $_POST['name']?>';
if(window.name=='ametai'){
parent.document.getElementById('sacabu').style.display='none';
location.href='metai.php?typ=a&name=<?php echo $_POST['name']?>';
}
else self.close();
</script>
<?php } ?>
<div style="margin:-2px 0 0 2px;white-space: nowrap;" onmouseover="this.title=this.innerHTML" onclick="alert(this.innerHTML)"><?php echo $conflict ?>saved <?php echo $_POST['name']?></div>
</body>
</html>
