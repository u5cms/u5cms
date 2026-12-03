<?php
require_once 'connect.inc.php';
require_once __DIR__.'/keepfilename-storage.inc.php';
require dirname(__DIR__).'/configallowedfileextensions.php';
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
$root = dirname(__DIR__);
$base = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/').'/r/F/';
function u5FilenameHtml($value) { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

$open = filter_input(INPUT_GET, 'open');
if ($open !== null) {
    try {
        $path = u5ExistingPublicFile($root, $open);
    } catch (RuntimeException $error) {
        http_response_code(404);
        exit('File not found.');
    }
    $stream = fopen($path, 'rb');
    if (!$stream) { http_response_code(404); exit('File not found.'); }
    $sample = fread($stream, 65536);
    rewind($stream);
    $mime = function_exists('finfo_open') ? (new finfo(FILEINFO_MIME_TYPE))->buffer($sample) : '';
    $types = array('pdf'=>'application/pdf', 'png'=>'image/png', 'jpg'=>'image/jpeg', 'jpeg'=>'image/jpeg',
        'gif'=>'image/gif', 'webp'=>'image/webp', 'avif'=>'image/avif', 'bmp'=>'image/bmp',
        'mp3'=>'audio/mpeg', 'mp4'=>'video/mp4', 'webm'=>'video/webm', 'ogg'=>'audio/ogg');
    $ext = strtolower(pathinfo($open, PATHINFO_EXTENSION));
    if ($ext === 'txt' || ($mime !== '' && ($types[$ext] ?? null) === $mime)) {
        header('Content-Type: '.($ext === 'txt' ? 'text/plain' : $mime));
        header("Content-Disposition: inline; filename*=UTF-8''".rawurlencode($open));
        header('Content-Security-Policy: sandbox; default-src \'none\'');
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: '.fstat($stream)['size']);
        fpassthru($stream);
        exit;
    }
    fclose($stream);
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?=u5FilenameHtml($open)?></title><?php require 'backendcss.php'; ?></head>
    <body><h1 style="overflow-wrap:anywhere"><?=u5FilenameHtml($open)?></h1>
    <p>Download this file to open it in its application.</p>
    <a href="<?=u5FilenameHtml($base.rawurlencode($open))?>" download>Download file</a>
    <?php require 'selfclose.inc.php'; ?></body></html><?php
    exit;
}

$error = $published = $deleted = '';
$fastDelete = ($_COOKIE['u5cmsfastdelete'] ?? '') == '1' && ($fastdeleteforbidden ?? '') !== 'yes';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && empty($_FILES)) {
        $error = 'The upload exceeds the server request limit or the request is empty.';
    } else {
        require 't2.php';
        try {
            if (($_POST['action'] ?? '') === 'delete') {
                $entry = $_POST['entry'] ?? '';
                if (($_POST['confirm'] ?? '') !== 'delete' || (!$fastDelete && ($_POST['confirm_name'] ?? '') !== $entry)) {
                    throw new RuntimeException('Enter the exact filename to confirm deletion.');
                }
                u5DeletePublicFile($root, $entry, $_POST['revision'] ?? '');
                $deleted = $entry;
            } else {
                $file = $_FILES['userfile'] ?? array();
                if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                    throw new RuntimeException('Choose a file within the upload limit and try again.');
                }
                $target = u5PublicFilename($file['name'], $_POST['stem'] ?? '', $extokBACKend);
                $expected = isset($_POST['replace']) ? ($_POST['revision'] ?? '') : '';
                u5PublishNamedFile($root, $file['tmp_name'], $target, $expected);
                $published = $target;
            }
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    }
}
$files = u5PublicFiles($root);
$history = u5PublicFileHistory($files);
function u5PublicEventLabel($event) {
    $labels = array('upload' => 'Uploaded', 'replace' => 'Replaced', 'publish' => 'Published');
    $actor = mb_convert_encoding($event['actor'] ?? '', 'UTF-8', 'Windows-1252');
    return $labels[$event['action']].' '.gmdate('Y-m-d H:i:s', $event['time']).' UTC'.($actor === '' ? ' (user unknown)' : ' · '.$actor);
}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Public files – u5CMS</title><?php require 'backendcss.php'; ?>
<style>
body{max-width:55em;margin:8px;color:#111} h1{margin:0 30px .2em 0} h2{margin:.65em 0 .3em}
p{margin:.45em 0} section{border-top:1px solid #aaa;margin-top:1em}
input,textarea,dialog{box-sizing:border-box;max-width:100%}
.upload-row,.tools,.actions{display:flex;flex-wrap:wrap;align-items:baseline;gap:.3em .8em}
.upload-row{margin:.45em 0}.upload-row>label{min-width:4em}
#stem{width:18em}.ext{white-space:nowrap;max-width:100%;display:inline-flex;align-items:center}
.ext input{min-width:0}small,.meta{color:#555}
.tools{justify-content:space-between;align-items:center;margin:.6em 0}
table{border-collapse:collapse;width:100%;text-align:left}td,th{padding:.42em .3em;border-bottom:1px solid #ccc}
th{background:#eee}td{vertical-align:middle} td:first-child{width:54%;overflow-wrap:anywhere}
.meta{display:block;font-size:.8em;margin-top:.1em}
.actions{gap:.15em;align-items:center}.actions a,.actions .text-button{display:inline-flex;min-width:1.65em;min-height:1.65em;align-items:center;justify-content:center;font-size:1.15em;line-height:1;text-decoration:none}.actions a:focus-visible,.actions button:focus-visible{outline:2px solid currentColor}.actions a:hover,.actions button:hover{background:#eee}.actions a,.text-button{white-space:nowrap}
.text-button{font:inherit;background:none;padding:0;border:0;color:LinkText;text-decoration:underline;cursor:pointer}
.error{color:#921e12}.success{color:#186423}
dialog{width:31em;border:1px solid #888;padding:1em;overflow-wrap:anywhere}dialog h2{margin:0 0 .4em}
dialog label{display:block;margin-top:.6em}dialog input:not([type=hidden]),dialog textarea{width:100%}
dialog menu{display:flex;gap:.7em;padding:0;margin:.8em 0 0}dialog::backdrop{background:#0004}
[hidden]{display:none!important}
@media(max-width:34em){table,tbody,tr,td{display:block}thead{display:none}td,td:first-child{width:auto;border:0;padding:.15em 0}tr{border-top:1px solid #bbb;padding:.45em 0}.tools{align-items:baseline}}
</style></head><body>
<?php require 'selfclose.inc.php'; ?>
<h1>Public files</h1>
<p>Anyone with the link can download a file in <code>r/F/</code>.</p>
<?php if ($error !== '') { ?><p role="alert" class="error"><?=u5FilenameHtml($error)?></p><?php } ?>
<?php if ($published !== '') { ?><p role="status" class="success">Published <strong><?=u5FilenameHtml($published)?></strong>.
<button type="button" class="text-button" data-links="<?=u5FilenameHtml($published)?>">Links</button></p><?php } ?>
<?php if ($deleted !== '') { ?><p role="status" class="success">Deleted <strong><?=u5FilenameHtml($deleted)?></strong>.</p><?php } ?>
<section aria-labelledby="upload-heading"><h2 id="upload-heading">Upload</h2>
<form id="upload" method="post" enctype="multipart/form-data" accept-charset="UTF-8">
<div class="upload-row"><label for="userfile">File</label><input id="userfile" name="userfile" type="file" required></div>
<div class="upload-row" id="rename" hidden><label for="stem">Save as</label>
<span class="ext"><input id="stem" name="stem" type="text" aria-describedby="extension"><span id="extension"></span></span>
<button type="button" id="preview-link" class="text-button">Link preview</button></div>
<p id="conflict" hidden><label><input type="checkbox" id="replace" name="replace" value="yes"> Replace this file at its existing public address.</label></p>
<input type="hidden" id="revision" name="revision" value="">
<?php require 't1.php'; ?>
<div class="upload-row"><button type="submit" id="publish">Publish file</button><small><?php include 'iniget.inc.php'; ?>.</small></div>
</form></section>
<section aria-labelledby="inventory"><div class="tools"><h2 id="inventory">Files (<span id="file-count"><?=count($files)?></span>)</h2>
<?php if ($files) { ?><label>Filter <input id="file-filter" type="search" autocomplete="off"></label><?php } ?></div>
<?php if ($files) { ?>
<table id="file-list"><thead><tr><th scope="col">Filename</th><th scope="col">Actions</th></tr></thead><tbody>
<?php foreach ($files as $entry => $info) { $name = u5FilenameHtml($entry); $encoded = rawurlencode($entry);
    $record = $history[$entry] ?? array();
    $current = $record['current'] ?? null; ?>
<tr data-name="<?=$name?>" data-revision="<?=$info['revision']?>"><td><strong><?=$name?></strong>
<span class="meta"><?=number_format($info['size'], 0, '.', ',')?> B · <?php if ($current) { ?><?=u5FilenameHtml(u5PublicEventLabel($current))?><?php } else { ?>Modified <?=gmdate('Y-m-d H:i:s', $info['modified'])?> UTC · uploader unknown<?php } ?></span>
<?php if ($current && $current['action'] === 'replace') { ?><span class="meta"><?=isset($record['first']) ? u5FilenameHtml(u5PublicEventLabel($record['first'])) : 'Original uploader unknown'?></span><?php } ?></td>
<td><div class="actions"><a href="?open=<?=$encoded?>" target="_blank" rel="noopener" aria-label="Open file" title="Open file">↗</a>
<a href="localize.php?publicfile=<?=$encoded?>" data-localize target="_blank" rel="opener" title="localize (where linked in)" aria-label="Localize <?=$name?>">L</a>
<button type="button" class="text-button" data-links="<?=$name?>" aria-label="Links" title="Copy link or page source">🔗︎</button>
<a href="<?=u5FilenameHtml($base.$encoded)?>" download aria-label="Download" title="Download">↓</a>
<button type="button" class="text-button" data-delete aria-label="Delete" title="Delete">×</button></div></td></tr>
<?php } ?></tbody></table><p id="no-matches" hidden>No matching files.</p>
<?php } else { ?><p>No public files have been uploaded yet.</p><?php } ?></section>
<dialog id="links" aria-labelledby="linkheading"><h2 id="linkheading">Public link</h2><strong id="linkname"></strong>
<label for="url">URL</label><input id="url" readonly><button type="button" data-copy="url">Copy URL</button>
<label for="code">u5CMS page source</label><textarea id="code" rows="2" readonly></textarea><button type="button" data-copy="code">Copy code</button>
<span id="copied" role="status"></span><form method="dialog"><menu><button>Close</button></menu></form></dialog>
<dialog id="deletion" aria-labelledby="delete-heading"><h2 id="delete-heading">Delete public file</h2>
<form method="post" accept-charset="UTF-8"><p>Delete <strong id="delete-name"></strong>? Existing links to this file will stop working.</p>
<input type="hidden" name="action" value="delete"><input type="hidden" name="entry"><input type="hidden" name="revision">
<?php if (!$fastDelete) { ?><label for="confirm-name">Enter the filename to confirm</label><input id="confirm-name" name="confirm_name" required autocomplete="off"><?php } ?>
<?php require 't1.php'; ?>
<menu><button type="button" id="cancel-delete" autofocus>Cancel</button><button type="submit" name="confirm" value="delete">Delete file</button></menu>
</form></dialog>
<script>
const byId = id => document.getElementById(id);
const source = byId('userfile'), stem = byId('stem'), replace = byId('replace');
const base = <?=json_encode($base, JSON_HEX_TAG)?>;
const rows = Array.from(document.querySelectorAll('tr[data-name]'));
const files = new Map(rows.map(row => [row.dataset.name, row.dataset.revision]));
let ext = '';
function targetName() { return source.files[0] ? (stem.value ? stem.value + ext : source.files[0].name) : ''; }
function showLinks(name, preview) {
    if (!name) return;
    const path = base + encodeURIComponent(name);
    const a = document.createElement('a');
    a.setAttribute('href', path);
    a.textContent = name;
    byId('linkname').textContent = name;
    byId('linkheading').textContent = preview ? 'Link preview' : 'Public link';
    byId('url').value = new URL(path, location.href).href;
    byId('code').value = '[h:]' + a.outerHTML + '[:h]';
    byId('copied').textContent = '';
    byId('links').showModal();
}
function update() {
    const name = targetName();
    byId('rename').hidden = !name;
    byId('conflict').hidden = !files.has(name);
    replace.checked = false;
    replace.required = files.has(name);
    byId('revision').value = files.get(name) || '';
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
byId('preview-link').onclick = () => showLinks(targetName(), true);
document.addEventListener('click', event => {
    const button = event.target.closest('button,a');
    if (!button) return;
    if (button.hasAttribute('data-links')) showLinks(button.dataset.links, false);
    if (button.hasAttribute('data-delete')) {
        const row = button.closest('tr');
        const dialog = byId('deletion'), fields = dialog.querySelector('form').elements;
        fields.entry.value = byId('delete-name').textContent = row.dataset.name;
        fields.revision.value = row.dataset.revision;
        if (fields.confirm_name) fields.confirm_name.value = '';
        dialog.showModal();
    }

});
byId('cancel-delete').onclick = () => byId('deletion').close();
document.querySelectorAll('[data-copy]').forEach(button => button.addEventListener('click', async () => {
    const field = byId(button.dataset.copy);
    try { await navigator.clipboard.writeText(field.value); byId('copied').textContent = 'Copied.'; }
    catch (_) { field.focus(); field.select(); byId('copied').textContent = 'Selected for copying.'; }
}));
const filter = byId('file-filter');
if (filter) filter.addEventListener('input', () => {
    const term = filter.value.toLocaleLowerCase();
    let visible = 0;
    for (const row of rows) {
        row.hidden = !row.dataset.name.toLocaleLowerCase().includes(term);
        if (!row.hidden) visible++;
    }
    byId('file-count').textContent = term ? visible + ' / ' + files.size : files.size;
    byId('no-matches').hidden = visible !== 0;
});
byId('upload').addEventListener('submit', () => {
    byId('publish').disabled = true;
    byId('publish').textContent = 'Publishing…';
});
const closeControl = byId('selfclose');
closeControl.setAttribute('role','button'); closeControl.setAttribute('aria-label','Close window');
closeControl.title = 'Close window'; closeControl.tabIndex = 0;
closeControl.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); window.close(); } });
document.addEventListener('keydown', event => {
    if (event.key !== 'Escape' || event.defaultPrevented || document.querySelector('dialog[open]')) return;
    if (event.target === filter && filter.value) {
        event.preventDefault();
        filter.value = '';
        filter.dispatchEvent(new Event('input'));
    } else if (window === window.top && !event.target.matches('input, textarea, select')) {
        window.close();
    }
});
</script></body></html>
