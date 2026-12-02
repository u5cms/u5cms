<?php
require_once 'connect.inc.php';
require_once __DIR__.'/keepfilename-storage.inc.php';
require dirname(__DIR__).'/configallowedfileextensions.php';
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
$name = $_GET['name'];
$result = mysql_query("SELECT typ, deleted FROM resources WHERE name='".mysql_real_escape_string($name)."' AND deleted IN (0,2) ORDER BY deleted LIMIT 1");
$resource = $result ? mysql_fetch_assoc($result) : false;
if (!$resource || $resource['typ'] !== 'd') {
    http_response_code(404);
    exit('Open Keep filename from a document (type D).');
}
if ($resource['deleted'] == 2 && $archiveRqHIADRI != 'no') require 'accadminnoclose.inc.php';
$root = dirname(__DIR__);
$folder = $root.'/r/F';
$base = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/').'/r/F/';
function u5FilenameHtml($value) { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

$error = '';
$published = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && empty($_FILES)) {
        $error = 'The upload exceeds the server request limit or the request is empty.';
    } else {
        require 't2.php';
        try {
            $file = $_FILES['userfile'] ?? array();
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                throw new RuntimeException('Choose a file within the upload limit and try again.');
            }
            $target = u5PublicFilename($file['name'], $_POST['stem'] ?? '', $extokBACKend);
            $expected = isset($_POST['replace']) ? ($_POST['revision'] ?? '') : '';
            u5PublishNamedFile($root, $file['tmp_name'], $target, $expected);
            $published = $target;
            trxlog('publish r/F/'.rawurlencode($target).' from '.$name);
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    }
}
$files = array();
if (is_dir($folder) && !is_link($folder)) {
    foreach (scandir($folder) ?: array() as $entry) {
        if ($entry[0] === '.' || !preg_match('//u', $entry)) continue;
        $revision = u5PublicFileRevision($folder.'/'.$entry);
        if ($revision !== '') $files[$entry] = $revision;
    }
}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Keep filename – u5CMS</title><?php require 'backendcss.php'; ?>
<style>
body{max-width:46em;margin:1em 3em 1.5em 1em} h1{margin:0} h2{font-size:1.15em;margin-bottom:.3em}
.notice{border-left:4px solid #e89000;padding:.5em .75em;background:#fff5d7}
label{display:block;margin:.6em 0 .2em} input[type=text]{width:65%;max-width:28em}
#file-list{max-height:9em;overflow:auto;padding-left:1.5em} #result input,#result textarea{box-sizing:border-box;width:100%}
#selfclose{left:auto!important;right:0}.error{color:#9b1b18} .success{color:#075d20} [hidden]{display:none!important} code{overflow-wrap:anywhere}
</style></head><body>
<?php require 'selfclose.inc.php'; ?>
<h1>Keep filename</h1>
<div>Document <b><?=u5FilenameHtml($name)?></b></div>
<p class="notice"><strong>Public download.</strong> Anyone with the link can download this file, even when the document or page requires a login. All documents on this site share <code>r/F/</code>.</p>
<p><?php include 'iniget.inc.php'; ?>. The backend file-extension list applies.</p>
<?php if ($error !== '') { ?><p role="alert" class="error"><?=u5FilenameHtml($error)?></p><?php } ?>
<?php if ($published !== '') { ?><p role="status" class="success">Published <strong><?=u5FilenameHtml($published)?></strong>.</p><?php } ?>
<form method="post" enctype="multipart/form-data" accept-charset="UTF-8">
<label for="userfile">File to upload</label><input id="userfile" name="userfile" type="file" required>
<label for="stem">Save as</label><input id="stem" name="stem" type="text" aria-describedby="extension"> <span id="extension"></span>
<small>The original extension is kept.</small>
<div id="conflict" hidden><label><input type="checkbox" id="replace" name="replace" value="yes"> Replace the published file at this address. Existing links will serve the new file.</label></div>
<input type="hidden" id="revision" name="revision" value="">
<?php require 't1.php'; ?>
<p><button type="submit" id="publish">Publish file</button></p>
</form>
<section id="result" hidden><h2 id="linkheading">Public link</h2>
<label for="url">URL</label><input id="url" readonly><button type="button" data-copy="url">Copy URL</button>
<label for="code">u5CMS page source</label><textarea id="code" rows="2" readonly></textarea><button type="button" data-copy="code">Copy code</button>
<span id="copied" role="status"></span></section>
<?php if ($files) { ?><h2>Published files in r/F/</h2><ul id="file-list">
<?php foreach ($files as $entry => $revision) { ?><li><a href="<?=u5FilenameHtml($base.rawurlencode($entry))?>" data-file="<?=u5FilenameHtml($entry)?>" data-revision="<?=$revision?>"><?=u5FilenameHtml($entry)?></a></li><?php } ?></ul><?php } ?>
<script>
const byId = id => document.getElementById(id);
const source = byId('userfile'), stem = byId('stem'), replace = byId('replace');
const base = <?=json_encode($base, JSON_HEX_TAG)?>;
const files = new Map(Array.from(document.querySelectorAll('[data-file]'), a => [a.dataset.file, a.dataset.revision]));
let ext = '';
function showLink(name, heading) {
    byId('result').hidden = !name;
    if (!name) return;
    const path = base + encodeURIComponent(name);
    byId('linkheading').textContent = heading;
    byId('url').value = new URL(path, location.href).href;
    const a = document.createElement('a');
    a.setAttribute('href', path);
    a.textContent = name;
    byId('code').value = '[h:]' + a.outerHTML + '[:h]';
    byId('copied').textContent = '';
}
function update() {
    const file = source.files[0];
    const name = file ? (stem.value ? stem.value + ext : file.name) : '';
    const collision = files.has(name);
    byId('conflict').hidden = !collision;
    replace.checked = false;
    replace.required = collision;
    byId('revision').value = files.get(name) || '';
    showLink(name, 'Link preview');
}
source.addEventListener('change', () => {
    const name = source.files[0] ? source.files[0].name : '';
    const dot = name.lastIndexOf('.');
    ext = dot > 0 ? name.slice(dot) : '';
    stem.value = dot > 0 ? name.slice(0, dot) : name;
    byId('extension').textContent = ext;
    update();
});
stem.addEventListener('input', update);
document.querySelectorAll('[data-file]').forEach(a => a.addEventListener('click', e => {
    e.preventDefault(); showLink(a.dataset.file, 'Public link');
}));
document.querySelectorAll('[data-copy]').forEach(button => button.addEventListener('click', async () => {
    const field = byId(button.dataset.copy);
    try { await navigator.clipboard.writeText(field.value); byId('copied').textContent = 'Copied.'; }
    catch (_) { field.focus(); field.select(); byId('copied').textContent = 'Selected for copying.'; }
}));
const closeControl = byId('selfclose');
closeControl.setAttribute('role','button'); closeControl.setAttribute('aria-label','Close window');
closeControl.title = 'Close window'; closeControl.tabIndex = 0;
closeControl.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); window.close(); } });
document.addEventListener('keydown', e => { if (e.key === 'Escape') window.close(); });
showLink(<?=json_encode($published, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE)?>, 'Public link');
</script></body></html>
