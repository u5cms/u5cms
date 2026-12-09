<?php
// Split complete tags, keeping other attribute values and inline scripts opaque.
function u5StylesheetParts($text) {
    $parts=preg_split('~(<!--.*?-->|<(?:script|style)\b[^>]*>.*?</(?:script|style)\s*>|<link\b(?:[^"\'<>]++|"[^"]*+"|\'[^\']*+\')*+>)~is',$text,-1,PREG_SPLIT_DELIM_CAPTURE);
    if ($parts===false) throw new RuntimeException('Cannot parse stylesheet links.');
    return $parts;
}

function u5RepairStylesheetQueries($source) {
    $parts=u5StylesheetParts($source);
    foreach ($parts as $i=>$tag) {
        if ($i%2!==1 || stripos($tag,'<link')!==0) continue;
        // A previous migration inserted exactly two quotes separated by one space.
        $parts[$i]=preg_replace('~"[^"]*"(*SKIP)(*F)|\'[^\']*\'(*SKIP)(*F)|(\s+href\s*=\s*["\'][^"\'<>\s]*r/(?:cssbase|base)\.css)" "\?~i','$1?',$tag,1);
        if ($parts[$i]===null) throw new RuntimeException('Cannot repair the stylesheet href.');
    }
    return implode('',$parts);
}

function u5StylesheetExport($source,$stamp,$before,$after) {
    if (stripos($source,'<link')===false) return str_replace($before,$after,$source);
    $parts=u5StylesheetParts($source);
    foreach ($parts as $i=>$part) {
        if ($i%2!==1 || stripos($part,'<link')!==0) {
            $parts[$i]=str_replace($before,$after,$part);
            continue;
        }
        $parts[$i]=preg_replace_callback('~"[^"]*"(*SKIP)(*F)|\'[^\']*\'(*SKIP)(*F)|(\s+href\s*=\s*)(["\'])([^"\']*)\2~i',function($m) use($stamp) {
            $url=$m[3];
            if (preg_match('~^(?:[a-z][a-z0-9+.-]*:|//)~i',$url)) return $m[0];
            $parts=explode('#',$url,2);
            $fragment=isset($parts[1]) ? '#'.$parts[1] : '';
            $path=explode('?',$parts[0],2);
            if (!preg_match('~\.css$~iD',$path[0])) return $m[0];
            $query=$path[1] ?? '';
            // A bare timestamp is the legacy cache key. Leave authored parameters intact.
            if ($query==='' || preg_match('~^\d{10}$~D',$query)) $query=(string)$stamp;
            else $query=$stamp.'&amp;'.$query;
            return $m[1].$m[2].$path[0].'?'.$query.$fragment.$m[2];
        },$part,1);
        if ($parts[$i]===null) throw new RuntimeException('Cannot export the stylesheet href.');
    }
    return implode('',$parts);
}
