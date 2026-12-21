<?php
// Condense cycles so inherited permissions depend on external references,
// not on the order in which two mutually referring resources were last saved.
function u5ProvisionComponents($edges) {
    $order=array();$seen=array();$incoming=array();
    foreach ($edges as $node=>$parents) foreach ($parents as $parent) $incoming[$parent][]=$node;
    foreach (array_keys($edges) as $start) {
        if (isset($seen[$start])) continue;
        $stack=array(array($start,false));
        while ($stack) {
            list($node,$done)=array_pop($stack);
            if ($done) {$order[]=$node;continue;}
            if (isset($seen[$node])) continue;
            $seen[$node]=true;$stack[]=array($node,true);
            foreach ($edges[$node] as $parent) if (!isset($seen[$parent])) $stack[]=array($parent,false);
        }
    }
    $components=array();$membership=array();
    foreach (array_reverse($order) as $start) {
        if (isset($membership[$start])) continue;
        $id=count($components);$stack=array($start);$group=array();
        while ($stack) {
            $node=array_pop($stack);
            if (isset($membership[$node])) continue;
            $membership[$node]=$id;$group[]=$node;
            foreach ($incoming[$node] ?? array() as $child) $stack[]=$child;
        }
        $components[$id]=$group;
    }
    return array($components,$membership);
}

function u5ProvisionWasPrivate($root,$name) {
    $dir=u5ProvisionMediaDir($root,(string)$name);
    $guard=$dir.'/.u5-provision.php';
    if (is_file($guard)) return u5ProvisionRead($guard)['private'];
    return is_file($dir.'/.htpasswd') || (is_file($dir.'/.htaccess') && u5ProvisionIndexOptions($dir)===null);
}

// With a proof context, compute a lower bound for an in-flight edit.
// Pending sources still contribute restrictions. Only an unchanged public
// use can contribute a grant. Publication always uses the full policy.
function u5ProvisionPolicies($root,$selected,$reverse,$ambiguous,$partial,$posters,$proof=null) {
    $refs=array();$edges=array();
    // Resolve upstream media as well. An admin-only orphan has an empty DB
    // login list, so a child's permissions cannot be inferred from that row alone.
    $nodes=$selected;$queue=array_keys($selected);
    for ($i=0;$i<count($queue);$i++) {
        $name=$queue[$i];
        $candidates=!$partial && preg_match('/^[a-z0-9!]+$/iD',(string)$name)
            ? array_unique(array_merge($reverse[strtolower((string)$name)] ?? array(),$ambiguous)) : null;
        $refs[$name]=u5ProvisionUses((string)$name,$candidates);
        $edges[$name]=array();
        foreach ($refs[$name] as $row) {
            if (in_array($row['typ'],array('p','c','s'),true)) continue;
            $parent=$row['name'];$edges[$name][]=$parent;
            if (!isset($nodes[$parent])) {$nodes[$parent]=$row['typ'];$queue[]=$parent;}
        }
        if (isset($posters[$name])) {
            $video=$posters[$name];$edges[$name][]=$video;
            if (!isset($nodes[$video])) {$nodes[$video]='v';$queue[]=$video;}
        }
    }
    list($components,$membership)=u5ProvisionComponents($edges);
    $policies=array();
    foreach (array_reverse($components,true) as $id=>$group) {
        $uses=array();
        foreach ($group as $name) foreach ($refs[$name] as $row) {
            $parent=$row['name'];
            if (!in_array($row['typ'],array('p','c','s'),true) && isset($membership[$parent])) {
                if ($membership[$parent]===$id) continue;
                $inherited=$policies[$parent];
                $row['restricted']=!$inherited['public'];
                $row['logins']=$inherited['logins'];
                $row['hidden']=$inherited['hidden'] ?? $row['hidden'];
            } elseif ($proof!==null) {
                $changing=isset($proof['changing'][strtolower((string)$parent)]);
                if (!preg_match('/^[a-z0-9]+$/iD',(string)$parent)
                    || !in_array((int)$row['hidden'],array(0,-1),true)
                    || ($changing && !isset($proof['retained'][$parent][strtolower((string)$name)]))) {
                    $row['restricted']=true;
                }
            }
            $uses[]=$row;
        }
        $policy=u5ProvisionPolicy($uses);
        if (!$uses && $proof===null) {
            $policy['public']=true;
            foreach ($group as $name) if (u5ProvisionWasPrivate($root,$name)) $policy['public']=false;
            if (count($group)>1) $policy['used']=true;
        }
        foreach ($group as $name) if (isset($posters[$name])) {
            $video=$posters[$name];
            // A first reference directly to the poster can narrow its
            // audience even if the associated video stays public.
            if ($proof!==null && !$uses && isset($proof['direct'][$name])) $policy['used']=true;
            if ($membership[$video]!==$id) $policy=u5ProvisionPosterPolicy($policies[$video],$policy);
        }
        if ($proof!==null) foreach ($group as $name) {
            if (!preg_match('/^[a-z0-9!]+$/iD',(string)$name)
                || isset($proof['changing'][strtolower((string)$name)])
                || is_file(u5ProvisionMediaDir($root,(string)$name).'/.u5-provision.php')
                || u5ProvisionWasPrivate($root,$name)) $policy['public']=false;
        }
        foreach ($group as $name) $policies[$name]=$policy;
    }
    return array_intersect_key($policies,$selected);
}

// The poster may also be referenced in its own right. Neither relationship
// should expose it to an audience excluded by the other.
function u5ProvisionPosterPolicy($video,$poster) {
    if (!$poster['used']) return $video;
    if ($video['public']) return $poster;
    if ($poster['public']) return $video;
    $entries=function($logins) {
        $pairs=array();
        foreach (explode(';',$logins) as $pair) if (trim($pair)!=='') $pairs[trim($pair)]=true;
        return $pairs;
    };
    $permitted=array_intersect_key($entries($video['logins']),$entries($poster['logins']));
    $video['used']=true;
    $video['logins']=$permitted ? implode(";\r\n",array_keys($permitted)).";\r\n" : '';
    return $video;
}
