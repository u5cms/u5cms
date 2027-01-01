<?php

// Legacy templates keep their original cache key across application updates.
// Only the rendered URL should change. Reverting the script restores its key.
function u5VersionCoreScript($template)
{
    if (strpos($template, 'js/u5_scripts.js') === false) {
        return $template;
    }

    $file = __DIR__ . '/js/u5_scripts.js';
    if (!is_readable($file)) {
        return $template;
    }
    $revision = hash_file('sha256', $file);
    if ($revision === false) {
        return $template;
    }

    // Preserve the original bytes, including legacy encodings and template markers.
    // Skip comments and raw text. Match a real src, never data-src or a quoted example.
    $elements = <<<'REGEX'
~<!--.*?-->|<(script|style|textarea|title)(?=[\s/>])((?:[^>"']++|"[^"]*"|'[^']*')*)>.*?</\1\s*>|<(?:[a-z][\w:-]*)(?:[^>"']++|"[^"]*"|'[^']*')*>~is
REGEX;
    $source = <<<'REGEX'
~(?:"[^"]*"|'[^']*')(*SKIP)(*F)|(\s(?i:src)\s*=\s*)(["']?)((?:\./|/)?js/u5_scripts\.js)(?:\?(?:u5tools|u5v)=[a-fA-F0-9]+)?\2(?=\s|$)~
REGEX;
    return preg_replace_callback($elements, static function ($tag) use ($source, $revision) {
        if (strcasecmp($tag[1] ?? '', 'script') !== 0) {
            return $tag[0];
        }
        $attributes = preg_replace_callback($source, static function ($src) use ($revision) {
            return $src[1] . $src[2] . $src[3] . '?u5tools=' . substr($revision, 0, 12) . $src[2];
        }, $tag[2], 1);
        if ($attributes === null) {
            return $tag[0];
        }
        return substr_replace($tag[0], $attributes, strlen('<script'), strlen($tag[2]));
    }, $template) ?? $template;
}
