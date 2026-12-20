<?php
require_once('connect.inc.php');
require_once('resource-rename.inc.php');
$old=is_string($_GET['n'] ?? null) ? $_GET['n'] : '';
$new=is_string($_GET['nn'] ?? null) ? $_GET['nn'] : '';
$pending=false;$complete=false;$recoveries=array();$recoveryErrors=array();
$active=u5ResourceRenameStatus(dirname(__DIR__));
try {
    if ($old==='' && $new==='') {
        $root=dirname(__DIR__);
        if (!is_dir($root.'/fileversions') || !is_readable($root.'/fileversions')) {
            throw new RuntimeException('Cannot read the fileversions directory to list recovery plans.');
        }
        foreach (array('resource-rename','codeasset-rename') as $kind) {
            $paths=u5RenamePendingPaths($root,$kind);
            if ($paths===false) {
                $recoveryErrors[]='Cannot list '.$kind.' checkpoints in fileversions.';
                continue;
            }
            foreach ($paths as $path) {
                try {
                    if ($kind==='codeasset-rename') {
                        if (!function_exists('u5CodeRenameRecoveryInfo')) throw new RuntimeException('This plan requires a CMS version with typed code resources.');
                        $recoveries[]=u5CodeRenameRecoveryInfo($root,$path,u5CodeMigrationReadJournal($path));
                        continue;
                    }
                    $saved=u5RenameStorageReadGuarded($path);
                    u5RenameName($saved['old'] ?? '',true);
                    u5RenameName($saved['new'] ?? '',true);
                    if (($saved['version'] ?? '')!=='12.9.5.2' || u5RenameBase($root,$saved['old'],$saved['new']).'.pending.php'!==$path
                        || !isset($saved['options']['links'])) throw new RuntimeException('Invalid resource rename checkpoint.');
                    $recoveries[]=array('old'=>$saved['old'],'new'=>$saved['new'],'links'=>(bool)$saved['options']['links']);
                } catch (Throwable $error) {
                    $recoveryErrors[]=basename($path).': '.$error->getMessage();
                }
            }
        }
    } else {
    u5RenameName($old,true);u5RenameName($new,true);
    $base=u5RenameBase(dirname(__DIR__),$old,$new);
    $pending=is_file($base.'.pending.php') || is_file(u5RenamePlanBase(dirname(__DIR__),'codeasset-rename',$old,$new).'.pending.php');
    $complete=!$pending && is_file(u5RenameReceipt(dirname(__DIR__),$base));
    }
} catch (Throwable $error) {http_response_code(400);$recoveryErrors[]=$error->getMessage();}
?><!doctype html><html lang="en"><head>
<meta http-equiv="Content-Type" content="text/html; charset=Windows-1252" />
<title>Resource rename status</title>
<?php require('backendcss.php'); ?></head><body>
<?php if ($active) { ?>
<h1>Rename in progress</h1>
<p><?php echo htmlXspecialchars(u5ResourceRenameMessage($active)); ?></p>
<script>setTimeout(function(){location.reload();},2000);</script>
<?php } ?>
<?php foreach ($recoveryErrors as $message) { ?><p><?php echo htmlXspecialchars($message); ?></p><?php } ?>
<?php if ($old==='' && $new==='') { ?>
<h1>Unfinished resource renames</h1>
<?php if (!$recoveries && !$recoveryErrors) { ?><p>No unfinished resource rename is recorded.</p>
<?php } elseif ($recoveries) { ?>
<p>These are recovery plans, not locks. Ordinary saves remain available when no Rename is running. Resume an interrupted operation after resolving its reported error. Retry checks your current permissions and keeps the original Rename policy.</p>
<?php foreach ($recoveries as $saved) { ?>
<h2><?php echo htmlXspecialchars($saved['old']).' to '.htmlXspecialchars($saved['new']); ?></h2>
<form method="post" action="rename2.php?name=<?php echo rawurlencode($saved['old']); ?>">
<input type="hidden" name="name" value="<?php echo htmlXspecialchars($saved['new']); ?>" />
<?php if ($saved['links']===null) { ?>
<fieldset><legend>This older plan did not record the original link setting. Select the setting used for this rename.</legend>
<label><input type="radio" name="ulinks" value="yes" required /> Update links</label>
<label><input type="radio" name="ulinks" value="no" required /> Keep links</label></fieldset>
<?php } else { ?>
<input type="hidden" name="ulinks" value="<?php echo $saved['links'] ? 'yes' : 'no'; ?>" />
<?php } ?>
<?php require('t1.php'); ?><button type="submit">Retry rename</button>
</form>
<?php } }
if (!$active) u5RenameBackupOverview(dirname(__DIR__)); ?>
<?php } else { ?>
<p><?php echo htmlXspecialchars($old).' to '.htmlXspecialchars($new); ?></p>
<?php if ($pending) { ?>
<p><?php echo $active ? 'A Rename is running; the saved plan is not yet complete.' : 'This Rename is interrupted. No active Rename owns the gate. Ordinary saves are available. Use Retry rename in the recovery overview to resume the saved operation.'; ?></p>
<p><a href="renaming.php">Open recovery overview</a></p>
<?php } elseif ($complete) { ?>
<p>The rename has completed, including files, references and history.</p>
<?php } else { ?>
<p>No resource rename completion checkpoint is available. Check the result in the original rename window.</p>
<?php } } ?></body></html>
