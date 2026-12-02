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
$root = sys_get_temp_dir().'/u5-public-files-'.bin2hex(random_bytes(8));
mkdir($root.'/r/F', 0777, true);
mkdir($root.'/fileversions');
try {
    file_put_contents($root.'/r/F/File 10.pdf', 'ten');
    file_put_contents($root.'/r/F/File 2.pdf', 'two');
    file_put_contents($root.'/r/F/.htaccess', 'internal');
    mkdir($root.'/r/F/subdirectory');
    symlink($root.'/r/F/File 2.pdf', $root.'/r/F/link.pdf');
    $files = u5PublicFiles($root);
    if (array_keys($files) !== array('File 2.pdf', 'File 10.pdf') || $files['File 2.pdf']['size'] !== 3
        || $files['File 2.pdf']['modified'] !== filemtime($root.'/r/F/File 2.pdf')
        || $files['File 2.pdf']['revision'] === '') throw new RuntimeException('Public file inventory is incomplete or includes internal entries.');
    if (u5PublicFiles($root.'/missing') !== array()) throw new RuntimeException('Missing folder must have an empty inventory.');
    $name = 'File 2.pdf';
    foreach (array('../File 2.pdf', '.htaccess', 'link.pdf', 'subdirectory') as $other) {
        try { u5ExistingPublicFile($root, $other); }
        catch (RuntimeException $expected) { continue; }
        throw new RuntimeException('Unexpected public file selection.');
    }
    try { u5DeletePublicFile($root, $name, 'outdated'); }
    catch (RuntimeException $expected) {}
    if (!is_file($root.'/r/F/'.$name)) throw new RuntimeException('Stale deletion removed a file.');
    u5DeletePublicFile($root, $name, $files[$name]['revision']);
    if (isset(u5PublicFiles($root)[$name])) throw new RuntimeException('Confirmed deletion left a public entry.');
} finally {
    unlink($root.'/r/F/link.pdf');
    rmdir($root.'/r/F/subdirectory');
    foreach (array('File 2.pdf', 'File 10.pdf', '.htaccess') as $file) if (is_file($root.'/r/F/'.$file)) unlink($root.'/r/F/'.$file);
    if (file_exists($root.'/fileversions/keep-filename.lock')) unlink($root.'/fileversions/keep-filename.lock');
    rmdir($root.'/fileversions');
    rmdir($root.'/r/F'); rmdir($root.'/r'); rmdir($root);
}
echo "Named filename and public file inventory checks passed.\n";
