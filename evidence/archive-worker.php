<?php
declare(strict_types=1);

require_once __DIR__.'/archive-helper.php';
require_once __DIR__.'/mail-text.php';
final class BoxArchive
{
    private array $cfg;
    private mysqli $db;
    private $deliver;

    private string $host;

    public function __construct(array $cfg, mysqli $db, callable $deliver)
    {
        $this->host = boxArchiveHost($cfg);
        $this->cfg = $cfg;
        $this->db = $db;
        $this->deliver = $deliver;
        $db->query('SET NAMES binary');
    }

    private static function json($value): string
    {
        return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
    }

    private static function text(?string $value): string
    {
        $value = $value ?? '';
        return mb_check_encoding($value, 'UTF-8') ? $value : mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
    }

    private static function h(?string $value): string
    {
        return htmlspecialchars(self::text($value), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function raw(array $rows): array
    {
        return array_map(function ($row) {
            return array_map(fn($value) => $value === null ? null : base64_encode((string)$value), $row);
        }, $rows);
    }

    private function rows(string $sql): array
    {
        return $this->db->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    private function save(array $state): void
    {
        $p = $this->cfg['private'].'/state.json';
        $tmp = $p.'.new';
        if (file_put_contents($tmp, self::json($state), LOCK_EX) === false) throw new RuntimeException('Cannot save archive state');
        chmod($tmp, 0600);
        if (!rename($tmp, $p)) throw new RuntimeException('Cannot commit archive state');
    }

    private function snapshot(): array
    {
        // formdata can be MyISAM: a transaction alone would not give a snapshot.
        $this->db->query('LOCK TABLES formdata READ, form_evidence_mail READ, saml_response_archive READ, resources READ, resources_log READ');
        try {
            $forms = $this->rows('SELECT * FROM formdata ORDER BY id');
            $ids = []; $names = []; $tokens = []; $keys = [];
            foreach ($forms as $row) {
                $encryptedProof=fdp_archive_proof($row,$this->cfg);
                if($encryptedProof){
                    $ids[$encryptedProof['id']]=true;
                    $tokens[(string)$encryptedProof['archive_id']]=true;
                    $keys['evidence:'.$encryptedProof['id']]=true;
                    $names[]=$row['formname'];
                    continue;
                }
                $env = json_decode($row['sender_evidence_json'] ?? '', true);
                $record = is_array($env) ? ($env['record'] ?? null) : null;
                if (is_array($record) && preg_match('/^[a-f0-9]{32}$/D', (string)($record['id'] ?? ''))) {
                    $ids[$record['id']] = true;
                    $aid = (string)($record['identity']['archive_id'] ?? '');
                    if ($aid !== '' && ctype_digit($aid)) $tokens[$aid] = true;
                    $keys['evidence:'.$record['id']] = true;
                } elseif ((int)$row['status'] !== 6) {
                    $keys['legacy:'.$row['id']] = true;
                }
                $names[] = $row['formname'];
            }
            $q = fn($s) => "'".$this->db->real_escape_string((string)$s)."'";
            $journal = $ids ? $this->rows('SELECT * FROM form_evidence_mail WHERE evidence_id IN ('.implode(',', array_map($q, array_keys($ids))).') ORDER BY created_utc,attempt_id,event_state') : [];
            $saml = $tokens ? $this->rows('SELECT * FROM saml_response_archive WHERE id IN ('.implode(',', array_map($q, array_keys($tokens))).') ORDER BY id') : [];
            if (count($saml) !== count($tokens)) throw new RuntimeException('A linked SAML original is missing');
            $resources = []; $histories = []; $visited = [];
            while ($names) {
                $name = array_shift($names);
                if (isset($visited[$name])) continue;
                $visited[$name] = true;
                $found = $this->rows('SELECT * FROM resources WHERE name='.$q($name));
                $past = $this->rows('SELECT * FROM resources_log WHERE name='.$q($name));
                foreach (array_merge($found, $past) as $resource) {
                    foreach ($resource as $field => $value) {
                        if (!str_starts_with($field, 'content_') || !$value) continue;
                        preg_match_all('/\[\$+:([^\]\r\n]+)\]/', $value, $matches);
                        foreach ($matches[1] as $ref) if (!isset($visited[$ref])) $names[] = $ref;
                    }
                }
                $resources = array_merge($resources, $found);
                $histories = array_merge($histories, $past);
                if (count($visited) > 500) throw new RuntimeException('Form dependency graph exceeds configured scope');
            }
            $schema = [];
            foreach (['formdata','form_evidence_mail','saml_response_archive','resources','resources_log'] as $table) {
                $schema[$table] = $this->db->query('SHOW CREATE TABLE `'.$table.'`')->fetch_row()[1];
            }
            return compact('forms','journal','saml','resources','histories','keys','schema');
        } finally {
            $this->db->query('UNLOCK TABLES');
        }
    }

    private function verifyEnvelope(array $envelope): void
    {
        if (($envelope['format'] ?? '') !== 'u5-form-1') throw new RuntimeException('Unsupported evidence format');
        $input = "u5-form-1\0".json_encode($envelope['record'], JSON_THROW_ON_ERROR);
        $keys = array_merge([$this->cfg['evidence_key']], $this->cfg['verification_keys'] ?? []);
        foreach ($keys as $key) {
            if (is_string($key) && strlen($key) >= 32 && hash_equals(hash_hmac('sha256', $input, $key), (string)($envelope['mac'] ?? ''))) return;
        }
        throw new RuntimeException('A message evidence MAC is invalid for all configured verification keys');
    }

    private function files(array $snap, string $trigger): array
    {
        $entries = []; $readable = [];
        foreach (['forms','journal','saml','resources','histories'] as $table) {
            $entries['raw/'.$table.'.base64.json'] = self::json(['encoding'=>'Every non-null SQL value is Base64 of its original bytes; null stays null.','rows'=>self::raw($snap[$table])]);
        }
        $entries['raw/schema.json'] = self::json($snap['schema']);
        $uploads = [];
        foreach ($snap['forms'] as $row) {
            $id = (string)$row['id'];
            if(str_starts_with((string)$row['datacsv'],FDP_PREFIX)){
                $proof = fdp_archive_proof($row, $this->cfg);
                foreach ($proof['uploads'] ?? [] as $upload) $uploads[$upload] = true;
                $entries['messages/'.$id.'/encrypted-record.json']=self::json(fdp_archive_transport($row,$this->cfg));
                $entries['messages/'.$id.'/readable.html']=fdp_archive_viewer($row,$this->cfg,$snap);
                $readable[]='<li><a href="messages/'.rawurlencode($id).'/readable.html">Message '.self::h($id).'</a> — encrypted original retained; decrypt locally</li>';
                continue;
            }
            $env = $row['sender_evidence_json'] ?? '';
            $decoded = json_decode($env, true);
            $record = is_array($decoded) ? ($decoded['record'] ?? null) : null;
            $original = is_array($record) && isset($record['head_b64'], $record['data_b64']);
            $head = $original ? base64_decode($record['head_b64'], true) : $row['headcsv'];
            $data = $original ? base64_decode($record['data_b64'], true) : $row['datacsv'];
            if ($head === false || $data === false) throw new RuntimeException('Malformed original message encoding');
            $entries['messages/'.$id.'/head.original.bin'] = $head;
            $entries['messages/'.$id.'/data.original.bin'] = $data;
            if ($env !== '') $entries['messages/'.$id.'/evidence.original.json'] = $env;
            $evidenceStatus = 'UNRECORDED: no individual sender evidence exists for this historical record.';
            if ($original) {
                $this->verifyEnvelope($decoded);
                $evidenceStatus = 'HMAC checked at export using a separately retained server key. This is not a personal electronic signature.';
            } elseif ($env !== '') {
                throw new RuntimeException('Unsupported evidence envelope requires investigation');
            }
            $html = '<!doctype html><meta charset="utf-8"><title>Message '.self::h($id).'</title><h1>Message '.self::h($id).'</h1><p>'.self::h($evidenceStatus).'</p><p>Form: '.self::h($row['formname']).'; working status: '.self::h($row['status']).'; recorded time: '.self::h($row['humantime'] ?? '').'</p><h2>Original stored fields</h2><p>The following is a readable rendering. Consult the raw byte files for exact originals.</p><table border="1">';
            $heads = explode(';', $head); $values = explode(';', $data);
            foreach ($heads as $i => $name) {
                $value = $values[$i] ?? '';
                $html .= '<tr><th>'.self::h($name).'</th><td><pre>'.self::h($value).'</pre></td></tr>';
            }
            $entries['messages/'.$id.'/readable.html'] = $html.'</table><p>Working rows, notes and history are retained separately in raw/forms.base64.json.</p>';
            $readable[] = '<li><a href="messages/'.rawurlencode($id).'/readable.html">Message '.self::h($id).'</a> — '.self::h($row['formname']).' — '.($original ? 'original envelope retained' : 'historical, unrecorded sender evidence').'</li>';
            $scan = [$row['headcsv'], $row['datacsv'], $head, $data];
            foreach ($scan as $source) {
                $source = html_entity_decode(self::text($source), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                preg_match_all('~fileversions/useruploads/[A-Za-z0-9%_.!()\-/+@=,]+~', $source, $matches);
                foreach ($matches[0] as $relative) $uploads[rawurldecode($relative)] = true;
            }
        }
        $root = realpath($this->cfg['root']);
        $uploadRoot = realpath($root.'/fileversions/useruploads');
        foreach (array_keys($uploads) as $relative) {
            $path = realpath($root.'/'.$relative);
            if (!$uploadRoot || !$path || !str_starts_with($path, $uploadRoot.'/') || !is_file($path)) throw new RuntimeException('A referenced attachment is missing or outside useruploads');
            $bytes = file_get_contents($path);
            if ($bytes === false) throw new RuntimeException('Cannot read an attachment original');
            $entries['attachments/'.$relative] = $bytes;
        }
        foreach ($snap['saml'] as $row) {
            $b64 = $row['saml_response_b64'];
            if (!hash_equals((string)$row['saml_response_sha256'], hash('sha256', $b64))) throw new RuntimeException('SAML Base64 digest is invalid');
            $xml = base64_decode($b64, true);
            if ($xml === false) throw new RuntimeException('SAML original is not Base64');
            $entries['saml/'.$row['id'].'.response.base64.txt'] = $b64;
            $entries['saml/'.$row['id'].'.response.xml'] = $xml;
        }
        $entries['index.html'] = '<!doctype html><meta charset="utf-8"><title>Box cumulative archive</title><h1>Box cumulative archive</h1><p>Created '.gmdate('c').'. Trigger: '.self::h($trigger).'. Contains all retained messages and working histories at export time.</p><p>Start with README.txt. Historical records without envelopes have no retrospective sender evidence.</p><ul>'.implode('', $readable).'</ul>';
        $entries['README.txt'] = file_get_contents(__DIR__.'/README-archive.txt')."\nEncrypted messages: open messages/ID/readable.html locally in a browser and use the separately managed password. The viewer uses no network. It restores original form/evidence bytes and checks their retained checksums and SAML links. Original HMAC evidence, mail events and SAML verification still require their independently retained verification materials.\n";
        foreach(['crypto.php','crypto.mjs','runtime.php','archive-helper.php','archive-viewer.js'] as $code)$entries['verification/encryption/'.$code]=file_get_contents(__DIR__.'/'.$code);
        if(!empty($this->cfg['key_dir']) && is_file($this->cfg['key_dir'].'/keys.json'))$entries['verification/encryption/wrapped-keys.json']=file_get_contents($this->cfg['key_dir'].'/keys.json');
        // Retain the actual mail-event format/verification implementation, not its secret.
        foreach (['form-evidence.inc.php','mail/addresses.php'] as $code) {
            $path = $this->cfg['root'].'/'.$code;
            if (is_file($path)) $entries['verification/source/'.$code] = file_get_contents($path);
        }
        $entries['provenance.json'] = self::json(['origin'=>$this->host,'created_utc'=>gmdate('c'),'trigger'=>$trigger,'working_rows'=>count($snap['forms']),'linked_saml_originals'=>count($snap['saml']),'mail_events'=>count($snap['journal']),'attachment_files'=>count($uploads),'scope'=>'Cumulative retained database records, original envelopes, linked identity responses, mail journal, form context and referenced attachment originals. No login-to-message association has been invented.','limitations'=>'HMAC is a server-held shared secret; hashes and encryption alone do not establish origin or court admissibility. Independent assessment and the separately retained keys are required.']);
        $manifest = [];
        foreach ($entries as $name => $bytes) $manifest[$name] = ['bytes'=>strlen($bytes),'sha256'=>hash('sha256', $bytes)];
        $entries['manifest.sha256.json'] = self::json($manifest);
        return $entries;
    }

    private function archive(array $entries, string $path): string
    {
        $temp = $this->cfg['private'].'/building.zip';
        if (file_exists($temp)) throw new RuntimeException('An interrupted ZIP build requires inspection');
        $zip = new ZipArchive();
        if ($zip->open($temp, ZipArchive::CREATE | ZipArchive::EXCL) !== true) throw new RuntimeException('Cannot create encrypted archive');
        try {
            foreach ($entries as $name => $bytes) {
                if (!$zip->addFromString($name, $bytes) || !$zip->setEncryptionName($name, ZipArchive::EM_AES_256, $this->cfg['password'])) throw new RuntimeException('ZIP AES-256 encryption failed');
            }
            if (!$zip->close()) throw new RuntimeException('Cannot close encrypted archive');
            chmod($temp, 0600);
            $verify = new ZipArchive();
            if ($verify->open($temp, ZipArchive::CHECKCONS) !== true) throw new RuntimeException('Cannot reopen encrypted archive');
            $verify->setPassword($this->cfg['password']);
            foreach ($entries as $name => $bytes) {
                $stat = $verify->statName($name);
                if (($stat['encryption_method'] ?? null) !== ZipArchive::EM_AES_256 || $verify->getFromName($name) !== $bytes) throw new RuntimeException('ZIP encrypted round-trip failed');
            }
            $verify->close();
            $wrong = new ZipArchive(); $wrong->open($temp); $wrong->setPassword(bin2hex(random_bytes(32)));
            if (@$wrong->getFromName('README.txt') !== false) throw new RuntimeException('ZIP accepted a wrong password');
            $wrong->close();
            if (file_exists($path) || !rename($temp, $path)) throw new RuntimeException('Cannot retain encrypted ZIP');
            chmod($path, 0600);
            return hash_file('sha256', $path);
        } finally {
            if (is_file($temp)) unlink($temp); // private, incomplete build only
        }
    }

    public function run(bool $request = false): array
    {
        umask(0077);
        $lock = fopen($this->cfg['private'].'/worker.lock', 'c');
        if (!$lock) throw new RuntimeException('Cannot open the private archive lock.');
        if (!flock($lock, LOCK_EX | LOCK_NB)) return ['status'=>'already-running'];
        try {
            $p = $this->cfg['private'].'/state.json';
            $state = is_file($p) ? json_decode(file_get_contents($p), true, 512, JSON_THROW_ON_ERROR) : ['version'=>1,'seen'=>[],'jobs'=>[],'sequence'=>0];
            // Cheap request probe; a crash before saving leaves the previous checkpoint in place.
            // Read before the snapshot so a concurrent commit is seen on this or the next run.
            $probe = $this->db->query('SELECT (SELECT MAX(id) FROM formdata), (SELECT COUNT(*) FROM form_evidence_mail)')->fetch_row();
            if ($request && ($state['probe'] ?? null) === $probe && isset($state['last_issues'])
                && strtotime($state['checked_utc'] ?? '1970-01-01') > time() - 300) {
                return ['status'=>empty($state['last_issues']) ? 'up-to-date' : 'attention-required'];
            }
            $snap = $this->snapshot();
            $new = array_values(array_diff(array_keys($snap['keys']), array_keys($state['seen'])));
            // First installation takes one cumulative baseline, rather than replaying old arrivals.
            if (!$state['jobs'] && $new) $new = ['initial-baseline'];
            // A delivery event may be committed after the form has already been archived.
            // A new cumulative snapshot also covers any intervening journal updates.
            $journalDigest = hash('sha256', self::json(self::raw($snap['journal'])));
            if (!$new && $snap['journal'] && ($state['journal_sha256'] ?? null) !== $journalDigest) {
                $new[] = 'mail-journal:'.$journalDigest;
            }
            foreach ($new as $trigger) {
                $id = hash('sha256', $trigger);
                if (isset($state['jobs'][$id])) continue;
                $name = $this->host.'_cumulative_'.gmdate('Ymd-His').'_'.substr($id, 0, 8).'.zip';
                $path = $this->cfg['out'].'/'.$name;
                $entries = $this->files($snap, $trigger);
                $sha = $this->archive($entries, $path);
                $state['sequence']++;
                $state['jobs'][$id] = ['origin'=>$this->host,'file'=>$name,'sha256'=>$sha,'utc'=>gmdate('c'),'sequence'=>$state['sequence'],'trigger'=>$trigger,'recipients'=>array_fill_keys($this->cfg['recipients'],'pending')];
                if ($trigger === 'initial-baseline') foreach ($snap['keys'] as $key => $v) $state['seen'][$key] = $id;
                elseif (!str_starts_with($trigger, 'mail-journal:')) $state['seen'][$trigger] = $id;
                $state['journal_sha256'] = $journalDigest;
                $this->save($state);
            }
            $issues = [];
            foreach ($state['jobs'] as $id => &$job) {
                if (count(array_filter($job['recipients'], fn($s) => $s !== 'accepted')) === 0) continue;
                $path = $this->cfg['out'].'/'.$job['file'];
                if (!is_file($path) || !hash_equals($job['sha256'], hash_file('sha256', $path))) throw new RuntimeException('Retained ZIP is missing or changed');
                foreach ($job['recipients'] as $address => &$status) {
                    if ($status !== 'pending') {
                        if ($status !== 'accepted') $issues[] = $id.':delivery-unconfirmed';
                        continue;
                    }
                    if (filesize($path) > $this->cfg['max_mail_bytes']) { $status = 'blocked-size'; $issues[] = $id.':mail-size'; $this->save($state); continue; }
                    // Persist before transport: an interrupted send is never silently replayed.
                    $status = 'started'; $this->save($state);
                    try {
                        $ok = ($this->deliver)($address, $job, boxArchiveMail($job), $path);
                        $status = $ok ? 'accepted' : 'unconfirmed';
                    } catch (Throwable $error) { $status = 'unconfirmed'; }
                    if ($status !== 'accepted') $issues[] = $id.':delivery-unconfirmed';
                    $this->save($state);
                }
                unset($status);
            }
            unset($job);
            $state['probe'] = $probe; $state['checked_utc'] = gmdate('c'); $state['last_issues'] = array_values(array_unique($issues)); $this->save($state);
            return ['status'=>$issues ? 'attention-required' : 'ok','archives'=>count($state['jobs']),'new_archives'=>count($new),'issues'=>count($issues)];
        } finally { flock($lock, LOCK_UN); fclose($lock); }
    }
}

function boxArchiveHost(array $cfg): string
{
    $host = $cfg['origin'] ?? '';
    if (!is_string($host) || filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false || $host === '') {
        throw new RuntimeException('A valid archive origin hostname is required.');
    }
    return $host;
}

function boxArchiveSubject(string $host, array $job): string
{
    return $host.' cumulative archive — GEVER filing required — '.substr($job['utc'], 0, 10).' — '.substr($job['sha256'], 0, 12);
}

function boxArchiveConnect(array $cfg): mysqli
{
    return new mysqli(...$cfg['connection']);
}

function boxArchiveDeliver(array $cfg): callable
{
    return static function (string $to, array $job, string $body, string $path) use ($cfg): bool {
        $host = boxArchiveHost($cfg);
        $site = $cfg['mail'];
        require_once $cfg['root'].'/mail/delivery.php';
        $mail = u5mail_phpmailer($site['mysmtpoptions'] ?? null, $site['usesmtp'] ?? 'no', false);
        $mail->setFrom($site['mymail'], 'Box — Records and Evidence');
        $mail->addAddress($to);
        $mail->Subject = boxArchiveSubject($host, $job);
        $mail->Body = $body;
        $mail->addAttachment($path, $job['file']);
        return $mail->send();
    };
}
