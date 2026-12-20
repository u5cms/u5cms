<?php
// Disposable files only. Use the real writer, locks, guarded plans and backup ZIP.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__).'/u5admin/resource-rename.inc.php';
require_once dirname(__DIR__).'/src/Zipper.php';

function retentionCheck($ok, $label) {
    static $n = 0;
    if (!$ok) throw new RuntimeException('Failed: '.$label);
    echo (++$n).' '.$label.PHP_EOL;
}
function retentionRemove($path) {
    if (!is_dir($path) || is_link($path)) { unlink($path); return; }
    foreach (array_diff(scandir($path), array('.', '..')) as $name) retentionRemove($path.'/'.$name);
    rmdir($path);
}
function retentionPlan($root, $completed, $legacy = false) {
    $prefix = function_exists('u5RenameStorageStartChanges') ? 'u5RenameStorage' : 'u5CodeMigration';
    $changes = ($prefix.'StartChanges')();
    $changes['rename'] = true;
    ($prefix.'QueueChange')($root, $changes, array('table'=>'resources','before'=>array('name'=>'alpha'),'after'=>array('name'=>'bravo')));
    $journal = ($prefix.'FinishChanges')($root, $changes);
    $dir = $journal['directory'];
    retentionCheck((bool)preg_match('~^fileversions/_rename\.management/rows-[0-9a-f]{16}$~D',$dir),'version-free managed storage');
    $base = u5RenameBase($root,'alpha','bravo');
    $encode = $prefix.'EncodeJournal';
    if ($legacy) {
        $base = $root.'/fileversions/'.basename($base);
        $dest = 'fileversions/codeassets-12.11.1-rows-'.bin2hex(random_bytes(8));
        rename($root.'/'.$dir,$root.'/'.$dest);
        $dir = $journal['directory'] = $dest;
        unset($journal['rename']);
        $journal['chunks'][0]['path'] = $dir.'/000000.php';
        file_put_contents($root.'/'.$dir.'/manifest.php',$encode(array('version'=>'12.11.0','journal'=>$journal)));
    }
    $token = bin2hex(random_bytes(8));
    $plan = array('version'=>$prefix==='u5CodeMigration' ? '12.12.1' : '12.9.5.2',
        'old'=>'alpha','new'=>'bravo','files'=>array('token'=>$token),'created'=>$completed-60,
        'completed'=>$completed,'updates'=>$journal);
    $content = $encode($plan);
    $receipt = $base.'-'.$token.'.done.php';
    file_put_contents($receipt,$content);
    file_put_contents($base.'.done.php',$content);
    return array($base, $receipt, $root.'/'.$dir, $content);
}

$parent = sys_get_temp_dir().'/u5-retention-'.bin2hex(random_bytes(8));
mkdir($parent,0700);
$now = time();
$boundary = $now-30*86400;
try {
    foreach (array(false,true) as $legacy) {
        $root = $parent.'/'.($legacy ? 'legacy' : 'managed');
        mkdir($root.'/fileversions',0700,true);
        [$base,$receipt,$dir,$raw] = retentionPlan($root,$boundary,$legacy);
        $stamp = $root.'/'.U5_RENAME_FOLDER.'/maintenance.php';
        $unrelated = $root.'/fileversions/20260101-original.pdf';
        file_put_contents($unrelated,'unchanged');
        touch($dir,1);
        retentionCheck(u5RenameMaintenance($root,$now-1)===0 && is_file($receipt),'kept one second before expiry regardless of directory age');
        unlink($stamp);
        $guard = u5ResourceActivityLock($root,array('old'=>'alpha','new'=>'bravo'));
        retentionCheck(u5RenameMaintenance($root,$now)===-1 && is_file($receipt),'live Rename wins');
        $guard();
        $guard = u5ResourceCodeAssetLock($root);
        retentionCheck(u5RenameMaintenance($root,$now)===-1 && is_file($receipt),'backup wins');
        $guard();
        file_put_contents($base.'.pending.php',$raw);
        retentionCheck(u5RenameBase($root,'alpha','bravo')===$base && in_array($base.'.pending.php',u5RenamePendingPaths($root,'resource-rename'),true),'recovery finds existing checkpoint');
        retentionCheck(u5RenameMaintenance($root,$now)===0 && is_dir($dir),'pending wins even after both receipts were written');
        unlink($base.'.pending.php');unlink($stamp);
        $foreign = $root.'/fileversions/resource-rename-invalid.pending.php';
        file_put_contents($foreign,'unreadable plan');
        retentionCheck(u5RenameMaintenance($root,$now)===-1 && is_dir($dir),'unreadable references defer deletion');
        unlink($foreign);
        $file = $dir.'/000000.php';
        $original = file_get_contents($file);
        file_put_contents($file,$original.'changed');
        retentionCheck(u5RenameMaintenance($root,$now)===-1 && is_file($receipt),'changed block is retained');
        file_put_contents($file,$original);
        symlink($unrelated,$dir.'/extra');
        retentionCheck(u5RenameMaintenance($root,$now)===-1 && is_link($dir.'/extra'),'unexpected entries stop removal');
        unlink($dir.'/extra');
        $orphan = $root.'/'.U5_RENAME_FOLDER.'/rows-aaaaaaaaaaaaaaaa';
        mkdir($orphan);touch($orphan,1);
        $view = u5RenameInventory($root,$now);
        retentionCheck(in_array('Unassigned',array_column($view['groups'],'status'),true),'unassigned data visible for review');
        if (!$legacy) {
            $zip = new U5cms\Zipper($root.'/check.zip');
            $zip->setStripPath($root);
            u5RenameBackupFiles($zip,$root);
            $zip->write();
            $read = new ZipArchive();
            retentionCheck($read->open($root.'/check.zip')===true && $read->getFromName(substr($file,strlen($root)+1))===$original
                && $read->getFromName(substr($receipt,strlen($root)+1))===$raw,'recovery ZIP contains the row and matching plan');
            $read->close();
        }
        retentionCheck(u5RenameMaintenance($root,$now)===1 && !file_exists($dir) && !file_exists($receipt)
            && !file_exists($base.'.done.php'),'entire operation expires at 30 full days');
        retentionCheck(u5RenameMaintenance($root,$now+86400)===0 && is_dir($orphan) && file_get_contents($unrelated)==='unchanged','repeat leaves unrelated data intact');
    }
    $root = $parent.'/repeat';
    mkdir($root.'/fileversions',0700,true);
    [$base,$oldReceipt,$oldDir] = retentionPlan($root,$boundary);
    [, $recent,$newDir] = retentionPlan($root,$now-5);
    retentionCheck(u5RenameMaintenance($root,$now)===1 && !file_exists($oldDir) && !is_file($oldReceipt)
        && is_file($recent) && is_dir($newDir) && is_file($base.'.done.php'),'name reuse preserves the later operation');
    $root = $parent.'/cron';
    mkdir($root.'/u5admin',0700,true);
    mkdir($root.'/fileversions');
    [$base,$receipt,$dir] = retentionPlan($root,$boundary-1);
    foreach (array('mailingcron.php','u5admin/rename-management.inc.php') as $file) copy(dirname(__DIR__).'/'.$file,$root.'/'.$file);
    $run = proc_open(array(PHP_BINARY,$root.'/mailingcron.php','--rename-only'),array(1=>array('pipe','w')),$pipes);
    $message = stream_get_contents($pipes[1]);fclose($pipes[1]);
    retentionCheck(proc_close($run)===0 && str_contains($message,'removed: 1') && !file_exists($receipt) && !is_dir($dir),'maintenance-only CLI works without the mail subsystem');
} finally { retentionRemove($parent); }
