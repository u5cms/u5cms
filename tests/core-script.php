<?php
require_once dirname(__DIR__) . '/core-script.inc.php';

$path = dirname(__DIR__) . '/js/u5_scripts.js';
$url = 'js/u5_scripts.js?u5tools=' . substr(hash_file('sha256', $path), 0, 12);
foreach (array('js/u5_scripts.js', 'js/u5_scripts.js?u5v=121100', 'js/u5_scripts.js?u5tools=a4fcb4b9c630',
               'js/u5_scripts.js?u5tools=9a76694bc319') as $old) {
    foreach (array('"', "'", '') as $quote) {
        foreach (array('', './', '/') as $prefix) {
            $start = "<ScRiPt defer data-flag='x > y' SRC = " . $quote . $prefix;
            $end = $quote . " type='text/javascript'></ScRiPt>";
            $expected = $start . $url . $end;
            if (u5VersionCoreScript($start . $old . $end) !== $expected ||
                u5VersionCoreScript($expected) !== $expected) {
                throw new RuntimeException('Wrong core script revision for ' . $start . $old . $end);
            }
        }
    }
}
$unchanged = <<<'HTML'
<!-- <script src="js/u5_scripts.js"></script> -->
<script data-src="js/u5_scripts.js" src="https://example.org/js/u5_scripts.js"></script>
<script data-title=' src="js/u5_scripts.js" ' src="js/u5_scripts.js?custom=1"></script>
<script>const hint = '<script src="js/u5_scripts.js"><\/script>';</script>
<textarea><script src="js/u5_scripts.js"></script></textarea>
<a href="js/u5_scripts.js">Script</a>
<script-loader src="js/u5_scripts.js"></script-loader>
HTML;
$unchanged .= "\xFC{{{content}}}";
$element = '<script src="js/u5_scripts.js"></script>';
if (u5VersionCoreScript($unchanged . $element) !== $unchanged . '<script src="' . $url . '"></script>') {
    throw new RuntimeException('Unrelated markup changed or the script was missed');
}
echo "PASS core script revision and unchanged template markup\n";
