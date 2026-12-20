<?php
require_once __DIR__.'/u5admin/rename-management.inc.php';
if (PHP_SAPI==='cli' && ($argv[1] ?? '')==='--rename-only') {
    $removed=u5RenameScheduledMaintenance(__DIR__);
    if ($removed<0) {fwrite(STDERR,"Rename maintenance deferred. Check the recovery overview.\n");exit(2);}
    echo 'Rename backups removed: '.$removed.PHP_EOL;
    exit(0);
}
register_shutdown_function('u5RenameScheduledMaintenance',__DIR__);
$cron='cron';
require('u5admin/mailsend.php');
?>