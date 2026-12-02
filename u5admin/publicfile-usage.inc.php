<?php
// The backend SQL connection returns resource text in Windows-1252.
function u5PublicFileUsage($filename) {
    $columns = array();
    foreach (array('content', 'title', 'desc', 'key') as $field) {
        for ($language = 1; $language <= 5; $language++) $columns[] = $field.'_'.$language;
    }
    $candidates = array_map(static function ($column) { return "$column LIKE '%r/F/%'"; }, $columns);
    $query = 'SELECT typ, name, deleted, '.implode(', ', $columns)
        ." FROM resources WHERE deleted != 1 AND name != '-' AND (".implode(' OR ', $candidates).') ORDER BY typ, name';
    $result = mysql_unbuffered_query($query);
    if (!$result) throw new RuntimeException('Unable to search the repository.');

    // Match literal and percent-encoded bytes without treating URL punctuation in the name as syntax.
    $pattern = '';
    foreach (str_split($filename) as $byte) {
        $pattern .= '(?:'.preg_quote($byte, '~').'|%(?i:'.bin2hex($byte).'))';
    }
    $pattern = '~(?<![a-zA-Z0-9_.%-])r/F/'.$pattern.'(?=$|[\\s"\'<>?#)\\]\\x60])~';
    $matches = array();
    while ($row = mysql_fetch_assoc($result)) {
        foreach ($columns as $column) {
            if (strpos((string)$row[$column], 'r/F/') === false) continue;
            $text = mb_convert_encoding($row[$column], 'UTF-8', 'Windows-1252');
            if (preg_match($pattern, html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) {
                $matches[] = array('typ' => $row['typ'], 'name' => $row['name'], 'deleted' => $row['deleted']);
                break;
            }
        }
    }
    mysql_free_result($result);
    return $matches;
}
