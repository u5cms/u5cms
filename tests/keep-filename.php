<?php
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/u5admin/keepfilename-storage.inc.php';
require dirname(__DIR__).'/configallowedfileextensions.php';

foreach (array(
    array('Client 4.3.APK', '', 'Client 4.3.APK'),
    array('original.pdf', 'Résumé (final) & annex', 'Résumé (final) & annex.pdf'),
    array('source.tar.gz', '', 'source.tar.gz'),
    array('source.PDF', '_public', '_public.PDF')
) as [$source, $stem, $expected]) {
    if (u5PublicFilename($source, $stem, $extokBACKend) !== $expected) {
        throw new RuntimeException('Unexpected publication name: '.$expected);
    }
}
foreach (array(
    array('source.unlisted', ''), array('guide.pdf', '../guide'),
    array('guide.pdf', 'first\\second'), array('guide.pdf', '.hidden'),
    array('guide.pdf', str_repeat('a', 252))
) as [$source, $stem]) {
    try {
        u5PublicFilename($source, $stem, $extokBACKend);
    } catch (RuntimeException $expected) {
        continue;
    }
    throw new RuntimeException('Invalid name accepted.');
}
echo "Named document filename checks passed.\n";
