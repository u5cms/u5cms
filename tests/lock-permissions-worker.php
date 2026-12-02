<?php
/* CLI-only worker: all writes are confined to the disposable fixture. */
if (PHP_SAPI!=='cli') {http_response_code(404);exit;}
error_reporting(E_ALL);
set_error_handler(function($level,$message,$file,$line) {
    if (error_reporting() & $level) throw new ErrorException($message,0,$level,$file,$line);
    return false;
});
list(,$application,$root,$kind,$operation)=$argv;
try {
    if ($kind==='rename-storage') {
        if (is_file($application.'/u5admin/resource-rename-support.inc.php')) {
            require $application.'/u5admin/resource-rename-support.inc.php';
            $release=u5RenameStorageLock($root);
        } else {
            require $application.'/codeassets.inc.php';
            $release=u5CodeMigrationLock($root);
        }
    } elseif ($kind==='rename-gate') {
        require $application.'/resource-activity.inc.php';
        $release=u5ResourceActivityLock($root,array('old'=>'exampleold','new'=>'examplenew'));
    } elseif ($kind==='provision') {
        require $application.'/provision-work.inc.php';
        $handle=u5ProvisionLock($root.'/fileversions/provision.lock',LOCK_EX|LOCK_NB);
        if (!$handle) {echo "BUSY\n";exit;}
        $release=function() use($handle) {flock($handle,LOCK_UN);fclose($handle);};
    } elseif ($kind==='index-named') {
        require $application.'/index-work.inc.php';
        $release=u5IndexNamedLock($root);
        if (!$release) {echo "BUSY\n";exit;}
    } elseif ($kind==='index-full') {
        chdir($application);
        $_GET=array('u5indexcontinue'=>'1');
        ob_start();
        require $application.'/indexer.php';
        ob_end_clean();
        $slice=new U5IndexSlice($root.'/fileversions',false,false,false);
        if (!$slice->ready()) {echo "BUSY\n";exit;}
        $release=function() use($slice) {$slice->release();};
    } else throw new RuntimeException('Unknown fixture kind.');
    if ($operation==='hold') {echo "READY\n";fflush(STDOUT);fgets(STDIN);}
    elseif ($operation==='complete' && $kind==='index-full') {
        if ($slice->complete()!==true) throw new RuntimeException('The fixture index did not complete.');
    }
    $release();
    echo "OK\n";
} catch (Throwable $error) {
    if ($error instanceof U5ResourceBusyException) {echo "BUSY\n";exit;}
    fwrite(STDERR,get_class($error).': '.$error->getMessage()."\n");exit(1);
}
