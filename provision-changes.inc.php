<?php
require_once __DIR__.'/provision.inc.php';

// A video's poster can be a directory with no resource row. Include it
// when identifying direct edits as well as when following the video.
function u5ProvisionTargetMedia() {
    $media=u5ProvisionMedia();
    foreach ($media as $name=>$type) {
        if ($type==='v' && !isset($media['v'.$name])) $media['v'.$name]='i';
    }
    return $media;
}

function u5ProvisionExpandTargets($root,$targets,$media) {
    $cache=u5ProvisionDir($root).'/references.php';
    $map=null;
    if (is_file($cache) && !glob(u5ProvisionDir($root).'/job-*.php')) {
        try {$map=u5ProvisionRead($cache);} catch (RuntimeException $error) {$map=null;}
    }
    $seen=array_fill_keys($targets,true);
    $queue=array_keys($seen);
    for ($i=0;$i<count($queue);$i++) {
        $name=$queue[$i];
        $out=$map[$name] ?? null;
        if ($map===null) {
            $row=u5ProvisionFetchSources(array($name));
            $out=$row[$name] ?? null;
        }
        $more=$out ? u5ProvisionCandidates(array($out),$media) : array();
        if (($media[$name] ?? '')==='v') $more[]='v'.$name;
        foreach ($more as $next) if (!isset($seen[$next])) {$seen[$next]=true;$queue[]=$next;}
    }
    return array_keys($seen);
}

// Register the writer first. Two editors withdrawing different references
// must never each rely on the page that the other is about to restrict.
// Only omit a *new* denial. Never remove a rule, grant access or skip the
// subsequent publication pass. A forced restriction always takes priority.
function u5ProvisionMediaGuards($root,$targets,$media,$direct,$retained=array()) {
    if (!$targets) return $targets;
    $state=u5ProvisionDir($root);
    $changing=$pending=$reverse=$ambiguous=array();
    $jobs=glob($state.'/job-*.php');
    if (!$jobs) return $targets;
    try {
        foreach ($jobs as $path) {
            $job=u5ProvisionRead($path);
            if (!isset($job['sources']) || $job['full']) return $targets;
            foreach ($job['sources'] as $source) {
                $pending[]=(string)$source;
                $changing[strtolower((string)$source)]=true;
            }
        }
    } catch (RuntimeException $error) {return $targets;}
    // Use the existing reference index to narrow the authoritative SQL
    // check. Include pending sources even if the catalogue predates an edit.
    $indexed=false;
    if (is_file($state.'/references.php')) {
        try {
            $map=u5ProvisionRead($state.'/references.php');
            foreach ($map as $source=>$summary) {
                if ($summary['fallback']) $ambiguous[]=(string)$source;
                foreach ($summary['names'] as $token) $reverse[$token][]=(string)$source;
            }
            $indexed=true;
        } catch (RuntimeException $error) {return $targets;}
    }
    // Only rely on a retained reference in the absence of another writer.
    if (count($jobs)!==1) $retained=array();
    $selected=$posters=array();
    foreach ($media as $name=>$type) if ($type==='v') $posters['v'.$name]=$name;
    foreach ($targets as $target) {
        $name=(string)$target;
        $dir=u5ProvisionMediaDir($root,$name);
        if (isset($media[$name]) && is_dir($dir) && !is_file($dir.'/.u5-provision.php')
            && !u5ProvisionWasPrivate($root,$name)) $selected[$name]=$media[$name];
    }
    if (!$selected) return $targets;
    // Use the publisher's dependency graph, including cycles and poster
    // intersections. Only a surviving grant can prove continuous access.
    $proof=array('changing'=>$changing,'retained'=>$retained,'direct'=>array_fill_keys($direct,true));
    $policies=u5ProvisionPolicies($root,$selected,$reverse,array_merge($ambiguous,$pending),!$indexed,$posters,$proof);
    $guards=array();
    foreach ($targets as $target) {
        if (empty($policies[$target]['public'])) $guards[]=$target;
    }
    return $guards;
}


// Called after the editor has validated the request, before the source write.
function u5ProvisionPrepare($root,$name,$changes=null,$copyFrom=null,$createDir=false) {
    $before=u5ProvisionFetchSources(array($name));
    $old=$before[$name] ?? null;
    $summaries=$old ? array($old) : array();
    $publicAdditionsOnly=false;
    if ($changes!==null) {
        $new=u5ProvisionSummary($changes);
        if ($old && $old===$new && !$new['fallback']) return;
        $proposedNames=$new['names'];
        // On an ordinary page edit, a reference present on both sides keeps
        // the same access contribution. Keep ambiguous and legacy lookups conservative.
        if ($old && $new['type']==='p' && $copyFrom===null && !$createDir
            && !$old['fallback'] && !$new['fallback'] && empty($old['multiple'])
            && $old['type']===$new['type'] && $old['policy']===$new['policy']
            && $old['legacy']===$new['legacy'] && (int)($changes['deleted'] ?? 0)!==1) {
            $summaries[0]['names']=array_diff($old['names'],$new['names']);
            $new['names']=array_diff($new['names'],$old['names']);
            // A normal public page that only adds unambiguous references
            // cannot withdraw any existing public contribution. The worker
            // must still publish the new references and inherited permissions.
            // Treat ambiguous/legacy spellings and policy changes separately.
            $publicAdditionsOnly=empty($summaries[0]['names'])
                && trim((string)$changes['logins'])===''
                && in_array((int)$changes['hidden'],array(0,-1),true)
                && substr($name,0,1)!=='!';
        }
        $summaries[]=$new;
    }
    if ($copyFrom!==null) {
        $copied=u5ProvisionFetchSources(array($copyFrom),$name===$copyFrom && !$old);
        $summaries=array_merge($summaries,array_values($copied));
    }
    $media=u5ProvisionTargetMedia();
    $targets=u5ProvisionCandidates($summaries,$media);
    if ($createDir || isset($media[$name]) || $copyFrom===$name) $targets[]=$name;
    if ($copyFrom!==null && (($media[$copyFrom] ?? '')==='v' || ($copied[$copyFrom]['type'] ?? '')==='v')) $targets[]='v'.$name;
    $direct=$targets;
    $targets=u5ProvisionExpandTargets($root,$targets,$media);
    // Reconcile all targets, but do not put normal public media behind a
    // denial marker for a grant-only page edit. Keep the conservative check
    // and dependency expansion for legacy resource names (SQL wildcards).
    $guards=$publicAdditionsOnly
        ? u5ProvisionExpandTargets($root,u5ProvisionCandidates(array(),$media),$media)
        : $targets;
    u5ProvisionTicket($root,array($name),$targets);
    if (!$createDir && $copyFrom===null && in_array($old['type'] ?? '',array('p','c','s'),true)
        && ($changes===null || (($changes['typ'] ?? '')===$old['type']
            && in_array((string)($changes['hidden'] ?? ''),array('0','-1','1'),true)))) {
        $retained=array();
        if ($changes!==null && empty($old['multiple']) && (int)($changes['deleted'] ?? 0)===0
            && trim((string)$changes['logins'])==='' && in_array((int)$changes['hidden'],array(0,-1),true)
            && preg_match('/^[a-z0-9]+$/iD',$name)) {
            $retained[$name]=array_fill_keys(array_intersect($old['names'],$proposedNames),true);
        }
        $guards=u5ProvisionMediaGuards($root,$guards,$media,$direct,$retained);
    }
    $targets=$guards;
    foreach ($targets as $target) u5ProvisionGuard($root,(string)$target,$createDir && ($target===$name || $target==='v'.$name));
}

function u5ProvisionUpload($root,$name) {
    $dir=u5ProvisionMediaDir($root,$name);
    if (is_dir($dir) && glob($dir.'/*') && is_file(u5ProvisionDir($root).'/references.php')) return;
    u5ProvisionPrepare($root,$name,null,null,true);
}

function u5ProvisionIdentityChange($root,$accountsChanged,$grantOnly=false) {
    $media=u5ProvisionTargetMedia();
    $result=u5ProvisionQuery("SELECT name FROM resources WHERE deleted!=1 AND typ IN ('p','c','s') AND name LIKE '!%'");
    $sources=array();
    while ($row=mysql_fetch_assoc($result)) $sources[]=$row['name'];
    $intranet=u5ProvisionFetchSources($sources);
    $targets=u5ProvisionCandidates($intranet,$media);
    foreach ($media as $name=>$type) {
        $dir=u5ProvisionMediaDir($root,(string)$name);
        // Media inherit access through actual references. Their names do not grant membership.
        if ($accountsChanged && is_file($dir.'/.htpasswd')) $targets[]=(string)$name;
    }
    // Deleting a resource may leave its files and their published credentials on disk.
    if ($accountsChanged) foreach (glob($root.'/r/*/.htpasswd') ?: array() as $passwordFile) {
        $name=basename(dirname($passwordFile));
        if (!isset($media[$name]) && u5ProvisionName($name)) $targets[]=$name;
    }
    $targets=u5ProvisionExpandTargets($root,$targets,$media);
    u5ProvisionTicket($root,$sources,$targets,false,true,$grantOnly);
    if ($grantOnly) return;
    $targets=u5ProvisionMediaGuards($root,$targets,$media,array());
    foreach ($targets as $target) u5ProvisionGuard($root,(string)$target);
    if ($accountsChanged) {
        $dir=$root.'/fileversions';
        $lock=u5ProvisionLock(u5ProvisionDir($root).'/versions.lock',LOCK_EX);
        try {
            u5ProvisionPut($dir.'/.u5-provision.php',u5ProvisionEncode(array('private'=>true)));
            u5ProvisionPut($dir.'/.htaccess',"Deny from all\n");
            u5ProvisionPut($dir.'/.htpasswd','');
        } finally {fclose($lock);}
    }
}

function u5ProvisionUnavailable() {
    http_response_code(503);
    header('Cache-Control: private, no-store');
    header('Retry-After: 1');
    exit('Updating access to this resource. Please try again.');
}

function u5ProvisionRename($root,$plan,$old,$new,$each=null,$checkpoint=null) {
    if ($each===null) $each=function_exists('u5RenameStorageEachChange') ? 'u5RenameStorageEachChange' : 'u5CodeMigrationEachChange';
    $sources=array();
    foreach (array($old,$new) as $name) if ($name!=='') $sources[$name]=true;
    $summaries=array();
    $retained=array();
    $plain=($plan['typ'] ?? '')==='p' && preg_match('/^[a-z0-9]+$/iD',$old) && preg_match('/^[a-z0-9]+$/iD',$new);
    $each($root,$plan['updates'],function($change) use (&$sources,&$summaries,&$plain,&$retained) {
        if ($change['table']!=='resources') return;
        foreach (array('before','after') as $side) {
            $row=$change[$side];$sources[$row['name']]=true;
            $summaries[]=$tokens[$side]=u5ProvisionTokens($row);
            if ($plain && $row['deleted']!=1 && ($row['typ']!=='p' || (int)$row['hidden']===2)) $plain=false;
        }
        $before=$change['before'];$after=$change['after'];
        if (!$plain || !empty($change['delete']) || $before['deleted']!=0 || $after['deleted']!=0
            || trim((string)$after['logins'])!=='' || !in_array((int)$after['hidden'],array(0,-1),true)
            || !preg_match('/^[a-z0-9]+$/iD',$after['name']) || $tokens['before']['fallback'] || $tokens['after']['fallback']) return;
        $retained[$before['name']]=array_fill_keys(array_intersect($tokens['before']['names'],$tokens['after']['names']),true);
    });
    $media=u5ProvisionTargetMedia();
    $targets=u5ProvisionCandidates($summaries,$media);
    if (isset($media[$old]) || isset($media[$new])) {$targets[]=$old;$targets[]=$new;}
    if ($plan['companionFiles']!==null) {$targets[]='v'.$old;$targets[]='v'.$new;$sources['v'.$old]=true;$sources['v'.$new]=true;}
    $direct=$targets;
    $targets=u5ProvisionExpandTargets($root,$targets,$media);
    foreach (array('files','companionFiles') as $key) {
        if (!empty($plan[$key]['archive'])) $targets[]=$plan[$key]['archive'];
    }
    u5ProvisionTicket($root,array_keys($sources),$targets,false,false,false,$checkpoint===null ? null :
        (dirname($checkpoint)===$root.'/fileversions/_rename.management' ? '_rename.management/' : '').basename($checkpoint));
    if ($plain) $targets=u5ProvisionMediaGuards($root,$targets,$media,$direct,$retained);
    foreach ($targets as $name) u5ProvisionGuard($root,(string)$name);
}

function u5ProvisionPagePending($root,$name,$retry=true) {
    if (!u5ProvisionPending($root)) return false;
    foreach (glob(u5ProvisionDir($root).'/job-*.php') ?: array() as $path) {
        if (!is_file($path)) continue;
        try {$job=u5ProvisionRead($path);}
        catch (Throwable $error) {if (!is_file($path)) continue;throw $error;}
        if (!empty($job['grantOnly'])) continue;
        $affected=$job['identity'] || in_array($name,$job['sources'],true);
        if ($name==='!') foreach ($job['sources'] as $source) if (substr((string)$source,0,1)==='!') $affected=true;
        if (!$affected) continue;
        if (!$retry) return true;
        try {u5ProvisionRun($root,false,true);}
        catch (Throwable $error) {error_log('u5CMS intranet update: '.$error->getMessage());}
        return u5ProvisionPagePending($root,$name,false);
    }
    return false;
}

// During a pending change, intersect the published page credentials with live
// membership. Readers do not run a site-wide repair or wait for an editor.
function u5ProvisionPendingLogins($root,$name,$search=false) {
    if (substr($name,0,1)!=='!' || !u5ProvisionPagePending($root,$name,false)) return null;
    $where=$search
        ? "typ='p' AND deleted!=1 AND name LIKE '!%' AND logins!='' LIMIT 1"
        : "name=".u5ProvisionQuote($name)." AND deleted!=1 LIMIT 2";
    $pages=u5ProvisionQuery('SELECT typ,logins FROM resources WHERE '.$where);
    $page=mysql_fetch_assoc($pages);
    if (!$page || mysql_num_rows($pages)!==1 || !in_array($page['typ'],array('p','c','s'),true)) {
        // Missing, ambiguous or media rows must complete their own publication.
        if (u5ProvisionPagePending($root,$name)) u5ProvisionUnavailable();
        return null;
    }
    $state=mysql_fetch_assoc(u5ProvisionQuery('SELECT members,salt FROM intranetmembers CROSS JOIN intranetsalt LIMIT 1'));
    if (!$state || (int)$state['salt']<1000) {
        if (u5ProvisionPagePending($root,$name)) u5ProvisionUnavailable();
        return null;
    }
    $published=array_fill_keys(array_map('trim',explode("\n",(string)$page['logins'])),true);
    $effective=array();
    foreach (u5ProvisionMemberEntries($state['members'],$state['salt'],u5ProvisionAdmins()) as $entry) {
        if (isset($published[$entry])) $effective[]=$entry;
    }
    // An empty string means the page is protected and has no member grants.
    // Existing account, domain and configured external login checks still apply.
    return implode("\r\n",$effective);
}

function u5ProvisionFinish($root) {
    foreach ($GLOBALS['u5ProvisionOwners'] ?? array() as $owner) fclose($owner);
    $GLOBALS['u5ProvisionOwners']=array();
    return u5ProvisionRun($root,false,true);
}

// zr.php performs installation migrations and removes the initial temporary
// account once a named account has been used. Record the work before either write.
function u5ProvisionBackendStartup($root) {
    if (is_file($root.'/r/runonce.php')) u5ProvisionTicket($root,array(),array(),true,true);
    if (strtolower((string)($_SERVER['PHP_AUTH_USER'] ?? ''))==='temp') return;
    $result=u5ProvisionQuery("SELECT 1 FROM accounts WHERE email='Temp' AND EXISTS (SELECT 1 FROM accounts WHERE email!='Temp' AND lastused>0 AND email LIKE '%@%') LIMIT 1");
    if (mysql_num_rows($result)) u5ProvisionIdentityChange($root,true);
}
