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

