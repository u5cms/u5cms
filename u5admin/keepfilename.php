<?php
// Retain old bookmarks while public files are managed independently of D objects.
require_once 'connect.inc.php';
header('Location: publicfiles.php', true, 303);
exit;
