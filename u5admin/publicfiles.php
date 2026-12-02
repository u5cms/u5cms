<?php
require_once 'connect.inc.php';
require_once __DIR__.'/keepfilename-storage.inc.php';
require dirname(__DIR__).'/configallowedfileextensions.php';
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
$root = dirname(__DIR__);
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
            trxlog('publish public file r/F/'.rawurlencode($target));
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    }
}
$files = u5PublicFiles($root);
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Public files – u5CMS</title><?php require 'backendcss.php'; ?>
<style>
body{max-width:58em;margin:1em 3em 1.5em 1em} h1{margin:0} h2{font-size:1.15em;margin-bottom:.3em}
.notice{border-left:4px solid #e89000;padding:.5em .75em;background:#fff5d7}
input[type=file]{max-width:100%}
label{display:block;margin:.6em 0 .2em} input[type=text]{box-sizing:border-box;width:70%;max-width:30em}
.file-scroll{max-height:18em;overflow:auto;margin:.6em 0} table{width:100%;border-collapse:collapse;text-align:left}
th,td{padding:.4em .55em;border-bottom:1px solid #ddd} th{background:#f2f2f2;position:sticky;top:0}
td:first-child{overflow-wrap:anywhere;min-width:8em} td:nth-child(2),td:nth-child(3){white-space:nowrap}
.file-select{border:0;padding:0;background:none;color:#005580;text-align:left;font:inherit;cursor:pointer;overflow-wrap:anywhere}
.file-select:hover,.file-select:focus{text-decoration:underline} #result input,#result textarea{box-sizing:border-box;width:100%}
#selfclose{left:auto!important;right:0}.error{color:#9b1b18} .success{color:#075d20} [hidden]{display:none!important} code{overflow-wrap:anywhere}
</style></head><body>
<?php require 'selfclose.inc.php'; ?>
<h1>Public files</h1>
<p class="notice"><strong>Public downloads.</strong> Anyone with the link can download these files, even when the page requires a login. All files are stored in the shared folder <code>r/F/</code> and are independent of u5CMS objects and language versions.</p>
<?php if ($error !== '') { ?><p role="alert" class="error"><?=u5FilenameHtml($error)?></p><?php } ?>
<?php if ($published !== '') { ?><p role="status" class="success">Published <strong><?=u5FilenameHtml($published)?></strong>.</p><?php } ?>
<h2>Files in r/F/ (<span id="file-count"><?=count($files)?></span>)</h2>
<?php if ($files) { ?>
<label for="file-filter">Filter by filename</label><input id="file-filter" type="search" autocomplete="off">
<div class="file-scroll"><table id="file-list"><thead><tr><th scope="col">Filename</th><th scope="col">Size</th><th scope="col">Modified (UTC)</th><th scope="col">Download</th></tr></thead><tbody>
<?php foreach ($files as $entry => $info) { ?><tr data-name="<?=u5FilenameHtml($entry)?>">
<td><button type="button" class="file-select" data-file="<?=u5FilenameHtml($entry)?>" data-revision="<?=$info['revision']?>"><?=u5FilenameHtml($entry)?></button></td>
<td><?=number_format($info['size'], 0, '.', ',')?> B</td><td><?=gmdate('Y-m-d H:i:s', $info['modified'])?></td>
<td><a href="<?=u5FilenameHtml($base.rawurlencode($entry))?>" download>Download</a></td></tr><?php } ?>
</tbody></table></div><p id="no-matches" hidden>No matching files.</p>
<small>Select a filename to copy its URL or u5CMS page source. Replacing a file updates every link to its address.</small>
<?php } else { ?><p>No public files have been uploaded yet.</p><?php } ?>
<section id="result" hidden><h2 id="linkheading">Public link</h2>
<label for="url">URL</label><input id="url" readonly><button type="button" data-copy="url">Copy URL</button>
<label for="code">u5CMS page source</label><textarea id="code" rows="2" readonly></textarea><button type="button" data-copy="code">Copy code</button>
<span id="copied" role="status"></span></section>
<h2>Upload – keep filename</h2>
<p><?php include 'iniget.inc.php'; ?>. The backend file-extension list applies.</p>
<form method="post" enctype="multipart/form-data" accept-charset="UTF-8">
<label for="userfile">File to upload</label><input id="userfile" name="userfile" type="file" required>
<label for="stem">Save as</label><input id="stem" name="stem" type="text" aria-describedby="extension"> <span id="extension"></span>
<small>The original extension is kept.</small>
<div id="conflict" hidden><label><input type="checkbox" id="replace" name="replace" value="yes"> Replace the published file at this address. Existing links will serve the new file.</label></div>
<input type="hidden" id="revision" name="revision" value="">
<?php require 't1.php'; ?>
<p><button type="submit" id="publish">Publish file</button></p>
</form>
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
document.querySelectorAll('[data-file]').forEach(a => a.addEventListener('click', () => showLink(a.dataset.file, 'Public link')));
document.querySelectorAll('[data-copy]').forEach(button => button.addEventListener('click', async () => {
    const field = byId(button.dataset.copy);
    try { await navigator.clipboard.writeText(field.value); byId('copied').textContent = 'Copied.'; }
    catch (_) { field.focus(); field.select(); byId('copied').textContent = 'Selected for copying.'; }
}));
const filter = byId('file-filter');
if (filter) filter.addEventListener('input', () => {
    const term = filter.value.toLocaleLowerCase();
    let visible = 0;
    document.querySelectorAll('#file-list tbody tr').forEach(row => {
        row.hidden = !row.dataset.name.toLocaleLowerCase().includes(term);
        if (!row.hidden) visible++;
    });
    byId('file-count').textContent = visible + ' / ' + files.size;
    byId('no-matches').hidden = visible !== 0;
});
document.querySelector('form').addEventListener('submit', () => {
    byId('publish').disabled = true;
    byId('publish').textContent = 'Publishing…';
});
const closeControl = byId('selfclose');
closeControl.setAttribute('role','button'); closeControl.setAttribute('aria-label','Close window');
closeControl.title = 'Close window'; closeControl.tabIndex = 0;
closeControl.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); window.close(); } });
document.addEventListener('keydown', e => { if (e.key === 'Escape') window.close(); });
showLink(<?=json_encode($published, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE)?>, 'Public link');
</script></body></html>
