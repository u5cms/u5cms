<?php
/* Storage shared by Rename, the recovery overview and scheduled maintenance.
 * Never execute a saved plan. Migration checkpoints are not Rename backups. */
const U5_RENAME_FOLDER = 'fileversions/_rename.management';
const U5_RENAME_KEEP = 30 * 86400;

function u5RenameFolder($root, $create = false) {
    $path = $root.'/'.U5_RENAME_FOLDER;
    if (is_link($root.'/fileversions') || is_link($path)) {
        throw new RuntimeException('Check the Rename storage path. Linked directories are not supported.');
    }
    if ($create && !is_dir($path) && !@mkdir($path, 0700) && !is_dir($path)) {
        throw new RuntimeException('Cannot create '.U5_RENAME_FOLDER.'. Check fileversions permissions.');
    }
    if (is_link($path) || (file_exists($path) && !is_dir($path))) {
        throw new RuntimeException('Invalid Rename storage directory.');
    }
    return $path;
}

function u5RenameRowPath($root, $relative) {
    if (!is_string($relative) || !preg_match('~^fileversions/(?:_rename\.management/rows-|codeassets-[0-9]+\.[0-9]+\.[0-9]+-rows-)[a-f0-9]{16}$~D', $relative)) return false;
    return !is_link($root.'/fileversions') && !is_link($root.'/'.U5_RENAME_FOLDER) && !is_link($root.'/'.$relative);
}

function u5RenamePlanBase($root, $kind, $old, $new) {
    $name = '/'.$kind.'-'.sha1($old."\0".$new);
    $legacy = $root.'/fileversions'.$name;
    $current = u5RenameFolder($root).$name;
    foreach (array($current, $legacy) as $base) {
        if (is_link($base.'.pending.php') || is_link($base.'.done.php')) throw new RuntimeException('Linked Rename plan. Check the recovery overview.');
    }
    if (!is_file($legacy.'.pending.php')) return $current;
    if (is_file($current.'.pending.php')) throw new RuntimeException('Two pending Rename plans require review.');
    return $legacy;
}

function u5RenameReceipt($root, $base) {
    $current = $base.'.done.php';
    $legacy = $root.'/fileversions/'.basename($current);
    return is_file($current) ? $current : $legacy;
}

function u5RenamePendingPaths($root, $kind) {
    $paths = array();
    foreach (array($root.'/fileversions', u5RenameFolder($root)) as $dir) {
        if (!is_dir($dir)) continue;
        $files = @scandir($dir);
        if ($files === false) return false;
        foreach ($files as $file) {
            if (str_starts_with($file, $kind.'-') && str_ends_with($file, '.pending.php')) {
                if (is_link($dir.'/'.$file) || !is_file($dir.'/'.$file)) throw new RuntimeException('Invalid pending Rename file.');
                $paths[] = $dir.'/'.$file;
            }
        }
    }
    return $paths;
}

function u5RenameBackupFiles($zip, $root) {
    $dir = u5RenameFolder($root);
    if (!is_dir($dir)) return;
    $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($entries as $file) {
        if ($file->isLink() || !$file->isFile()) throw new RuntimeException('Check the Rename backup tree before retrying.');
        $zip->addFile($file->getPathname());
    }
}

// Reject truncated files, trailing data, aliases to another inode and unfamiliar encodings.
function u5RenameReadRecord($path) {
    $stat = @lstat($path);
    if (!$stat || !is_file($path) || is_link($path) || $stat['nlink'] !== 1 || $stat['size'] > 32*1024*1024) {
        throw new RuntimeException('Cannot verify a Rename record.');
    }
    $raw = @file_get_contents($path);
    if (is_string($raw)) {
        foreach (array("<?php exit; __halt_compiler();\n", "<?php exit; ?>\n") as $guard) {
            if (!str_starts_with($raw, $guard)) continue;
            $body = substr($raw, strlen($guard));
            $data = @unserialize($body, array('allowed_classes'=>false, 'max_depth'=>32));
            if (is_array($data) && serialize($data) === $body) return $data;
        }
    }
    throw new RuntimeException('Unrecognised Rename record.');
}

function u5RenameVerifyRows($root, $journal) {
    $dir = $journal['directory'];
    $full = $root.'/'.$dir;
    if (!u5RenameRowPath($root, $dir) || ($journal['format'] ?? '') !== 'chunked-v1'
        || empty($journal['chunks']) || !is_array($journal['chunks']) || !is_int($journal['count'] ?? null)
        || $journal['count'] < 1) return false;
    $manifest = u5RenameReadRecord($full.'/manifest.php');
    if (($manifest['version'] ?? null) !== '12.11.0' || ($manifest['journal'] ?? null) !== $journal) return false;
    $files = array('manifest.php');
    foreach ($journal['chunks'] as $i => $chunk) {
        $name = sprintf('%06d.php', count($files)-1);
        if ($i !== count($files)-1 || ($chunk['path'] ?? '') !== $dir.'/'.$name
            || !is_int($chunk['bytes'] ?? null) || $chunk['bytes'] < 1) return false;
        $path = $full.'/'.$name;
        $st = @lstat($path);
        if (!$st || $st['nlink'] !== 1 || !is_file($path) || is_link($path)
            || !is_string($chunk['sha256'] ?? null) || !hash_equals($chunk['sha256'], (string)@hash_file('sha256', $path))) return false;
        $files[] = $name;
    }
    $actual = @scandir($full);
    if ($actual === false || array_diff($actual, array('.', '..'), $files)) return false;
    return $files;
}

// A completion is identified by the guarded data, not by a directory timestamp.
// Count a pair's latest pointer and immutable receipt as one operation.
function u5RenameInventory($root, $now) {
    $base = $root.'/fileversions';
    $folder = u5RenameFolder($root);
    $groups = $rows = $warnings = $references = $pending = $external = array();
    $blocked = false;
    foreach (array($base, $folder) as $parent) {
        if ($parent === $folder && !is_dir($parent)) continue;
        $names = @scandir($parent);
        if ($names === false) throw new RuntimeException('Cannot inventory the Rename directory.');
        foreach ($names as $name) {
            if ($name === '.' || $name === '..') continue;
            $path = $parent.'/'.$name;
            $relative = substr($path, strlen($root)+1);
            if (u5RenameRowPath($root, $relative) && is_dir($path)) {
                $rows[$relative] = $path;
                continue;
            }
            if ($parent === $base && preg_match('/^codeassets-.*\.(?:pending|done)\.php$/D', $name)) {
                // Migration receipts may still own legacy row stores. Read as bytes only.
                if (is_link($path) || !is_file($path) || @filesize($path) > 16*1024*1024
                    || ($body = @file_get_contents($path)) === false) {
                    $warnings[] = $relative;
                    $blocked = true;
                } else {
                    preg_match_all('/(?:codeassets-[0-9.]+-)?rows-[a-f0-9]{16}/', $body, $matches);
                    foreach ($matches[0] as $match) $external[$match] = true;
                }
                continue;
            }
            if (!preg_match('/^(resource|codeasset)-rename-([0-9a-f]{40})(?:-([0-9a-f]{16}))?\.(pending|done)\.php$/D', $name, $m)) {
                if (($parent === $folder && $name !== 'maintenance.php') || preg_match('/^(?:(?:resource|codeasset)-rename-.*\.(?:pending|done)\.php|codeassets-.*-rows-.*)$/D', $name)) {
                    $warnings[] = $relative;
                    $blocked = true;
                }
                continue;
            }
            try {
                $plan = u5RenameReadRecord($path);
                $journal = $plan['updates'] ?? null;
                $dir = $journal['directory'] ?? null;
                $pair = $m[1].'-'.$m[2];
                $open = $m[4] === 'pending';
                $typed = $m[1] === 'codeasset';
                $namesInPlan = $typed ? ($plan['rename'] ?? array()) : $plan;
                $old = $namesInPlan['old'] ?? null;
                $new = $namesInPlan['new'] ?? null;
                $token = $typed ? ($plan['renameToken'] ?? null) : ($plan['files']['token'] ?? null);
                if ($open) $pending[$pair] = true;
                if (!is_array($journal) || !u5RenameRowPath($root, $dir) || !is_string($old) || !is_string($new)
                    || $old === $new || $m[2] !== sha1($old."\0".$new)
                    || !in_array($plan['version'] ?? '', $typed ? array('12.11.0') : array('12.9.5.2','12.12.1'), true)
                    || (!$open && (!is_string($token) || !preg_match('/^[0-9a-f]{16}$/D', $token)
                        || ($m[3] !== '' && $m[3] !== $token)
                        || !is_int($plan['completed'] ?? null) || !is_int($plan['created'] ?? null)
                        || $plan['created'] < 1 || $plan['completed'] < $plan['created'] || $plan['completed'] > $now))) {
                    throw new RuntimeException('Unclear plan.');
                }
                $key = $pair.'-'.($open ? 'pending' : $token);
                $references[$dir][$key] = true;
                $hash = hash_file('sha256', $path);
                if (!isset($groups[$key])) {
                    $groups[$key] = array('pair'=>$pair, 'open'=>$open, 'dir'=>$dir, 'paths'=>array(),
                        'hash'=>$hash, 'time'=>$open ? (int)($plan['created'] ?? 0) : $plan['completed'],
                        'immutable'=>false, 'bytes'=>0);
                }
                if ($groups[$key]['hash'] !== $hash || ($open && $groups[$key]['paths'])) throw new RuntimeException('Conflicting records.');
                $groups[$key]['paths'][] = $path;
                $groups[$key]['bytes'] += filesize($path);
                if ($m[3] !== '') $groups[$key]['immutable'] = true;
                unset($plan, $journal, $namesInPlan);
            } catch (Throwable $error) {
                $warnings[] = $relative;
                $blocked = true;
            }
        }
    }
    foreach ($rows as $dir=>$path) {
        if (isset($external[basename($dir)]) && !isset($references[$dir])) continue;
        if (!isset($references[$dir])) {
            $groups['orphan-'.$dir] = array('dir'=>$dir,'paths'=>array(),'time'=>(int)@filemtime($path),
                'open'=>false,'bytes'=>0,'immutable'=>false);
        }
    }
    $measured = array();
    foreach ($groups as &$item) {
        $dir = $item['dir'];
        $item['status'] = 'Review';
        if (!isset($rows[$dir])) continue;
        if (!isset($measured[$dir])) {
            $contents = @scandir($rows[$dir]);
            if ($contents === false) continue;
            foreach (array_diff($contents, array('.','..')) as $file) {
                $stat = @lstat($rows[$dir].'/'.$file);
                if ($stat && ($stat['mode'] & 0170000) === 0100000) $item['bytes'] += $stat['size'];
            }
            $measured[$dir] = true;
        }
        if (!$item['paths']) { $item['status'] = 'Unassigned'; continue; }
        if ($item['open']) { $item['status'] = 'Pending'; continue; }
        if (!$item['immutable'] || count($references[$dir]) !== 1 || isset($pending[$item['pair']])
            || isset($external[basename($dir)])) continue;
        $item['status'] = $now-$item['time'] >= U5_RENAME_KEEP ? 'Due' : 'Completed';
    }
    unset($item);
    return array('groups'=>$groups,'warnings'=>$warnings,'blocked'=>$blocked);
}


// Stage all members under the same protected parent before unlinking any.
// An interrupted staging directory is visible for review and never swept recursively.
function u5RenameRetire($root, $item) {
    $source = $root.'/'.$item['dir'];
    foreach ($item['paths'] as $path) {
        if (is_link($path) || !is_file($path) || @hash_file('sha256', $path) !== $item['hash']) return false;
    }
    $plan = u5RenameReadRecord($item['paths'][0]);
    $files = u5RenameVerifyRows($root, $plan['updates']);
    if (!$files || !is_writable($source) || !is_writable(dirname($source))) return false;
    $stage = u5RenameFolder($root, true).'/retiring-'.bin2hex(random_bytes(8));
    if (!@mkdir($stage, 0700)) return false;
    $moved = array();
    foreach (array_merge($item['paths'], array($source)) as $path) {
        $target = $stage.'/'.basename($path);
        if (is_link($path) || file_exists($target) || !@rename($path, $target)) {
            foreach (array_reverse($moved, true) as $from=>$to) {
                if (!file_exists($from) && !is_link($from)) @rename($to, $from);
            }
            @rmdir($stage);
            return false;
        }
        $moved[$path] = $target;
    }
    foreach ($files as $name) if (!@unlink($moved[$source].'/'.$name)) return false;
    if (!@rmdir($moved[$source])) return false;
    foreach ($item['paths'] as $path) if (!@unlink($moved[$path])) return false;
    return @rmdir($stage);
}

function u5RenameMaintenance($root, $now = null) {
    $now = $now ?? time();
    $state = $root.'/fileversions';
    $folder = u5RenameFolder($root);
    $stamp = $folder.'/maintenance.php';
    $last = @filemtime($stamp);
    if ($last && $last <= $now && $now-$last < 3600) return 0;
    if (!is_dir($folder) && !glob($state.'/resource-rename-*.done.php')) return 0;
    // Use the existing inodes without re-entering an active operation. Backups
    // hold the second lock. Never update the live progress or generation here.
    $locks = array();
    try {
        foreach (array('resource-rename.lock.php','codeassets-12.11.0.lock.php') as $file) {
            $path = $state.'/'.$file;
            if (is_link($path) || (file_exists($path) && !is_file($path))) return -1;
            $handle = @fopen($path, 'c+');
            if (!$handle) return -1;
            $locks[] = $handle;
            if (!flock($handle, LOCK_EX|LOCK_NB)) return -1;
        }
        clearstatcache();
        $inventory = u5RenameInventory($root, $now);
        if ($inventory['blocked']) return -1;
        $removed = 0;
        $failed = false;
        foreach ($inventory['groups'] as $item) {
            if ($item['status'] !== 'Due') continue;
            try {
                if (!u5RenameRetire($root, $item)) { $failed = true; continue; }
                $removed++;
            } catch (Throwable $e) { $failed = true; }
        }
        if ($failed) return -1;
        u5RenameFolder($root, true);
        if (!is_link($stamp) && !file_exists($stamp)) {
            $handle = @fopen($stamp, 'x');
            if ($handle) { fwrite($handle, "<?php exit; ?>\n"); fclose($handle); }
        }
        if (!is_link($stamp) && is_file($stamp) && @file_get_contents($stamp) === "<?php exit; ?>\n") @touch($stamp, $now);
        return $removed;
    } finally {
        foreach (array_reverse($locks) as $handle) fclose($handle);
    }
}

function u5RenameScheduledMaintenance($root) {
    try { return u5RenameMaintenance($root); }
    catch (Throwable $error) {
        error_log('u5CMS: check the Rename recovery overview.');
        return -1;
    }
}

function u5RenameBackupOverview($root) {
    $now = time();
    try { $inventory = u5RenameInventory($root, $now); }
    catch (Throwable $error) { echo '<p>Cannot inspect Rename backups. Check storage access.</p>'; return; }
    echo '<h2>Rename backups</h2><p>'.count($inventory['groups']).' entries, '.
        array_sum(array_column($inventory['groups'], 'bytes')).' bytes. Completed backups are kept for 30 days. Pending and unassigned data are retained.</p>';
    if ($inventory['blocked']) echo '<p>Automatic removal is paused. Check the following entries.</p>';
    foreach ($inventory['warnings'] as $warning) echo '<p>'.htmlXspecialchars($warning).'</p>';
    if (!$inventory['groups']) return;
    echo '<table><thead><tr><th scope="col">Storage</th><th scope="col">Status</th><th scope="col">Age (days)</th><th scope="col">Bytes</th></tr></thead><tbody>';
    foreach ($inventory['groups'] as $item) {
        $status = $item['status'];
        if ($status === 'Due') {
            try {
                $data = u5RenameReadRecord($item['paths'][0]);
                if (!u5RenameVerifyRows($root, $data['updates'])) $status = 'Review';
            } catch (Throwable $error) { $status = 'Review'; }
        }
        $age = $item['time'] > 0 && $item['time'] <= $now ? intdiv($now-$item['time'], 86400) : 'Unknown';
        echo '<tr><td>'.htmlXspecialchars($item['dir']).'</td><td>'.$status.'</td><td>'.$age.'</td><td>'.$item['bytes'].'</td></tr>';
    }
    echo '</tbody></table><p>Age starts at completion, creation for pending plans, or the last directory change for unassigned data. Shared bytes are counted once. Review unassigned storage with the matching database and file backup.</p>';
}
