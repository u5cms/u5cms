<?php
// Server-side comparison for one independently authorised standard image text revision.
// No HTTP handler, image file access, writer, shared connection or general history reader.
require_once __DIR__ . '/trusted-request.inc.php';

function u5CheckImageTextRevision($authority, $actor, $expected, $authorise): bool {
    if (!is_string($authority) || $authority === '' || !is_string($actor) || $actor === ''
        || !is_array($expected) || !($authorise instanceof Closure)
        || !is_string($_SERVER['HTTP_HOST'] ?? null)
        || strcasecmp($authority, $_SERVER['HTTP_HOST']) !== 0) return false;

    $name = $expected['object_id'] ?? null;
    $lang = $expected['lang'] ?? null;
    $revision = $expected['revision'] ?? null;
    $content = $expected['content_hash'] ?? null;
    $source = $expected['source_hash'] ?? null;
    if (!is_string($name) || trim($name) === '' || strlen($name) > 255 || preg_match('/[[:cntrl:]]/', $name)
        || !is_string($lang) || !preg_match('/\A[a-z]{2}\z/', $lang)
        || !is_string($revision) || !preg_match('/\A[1-9][0-9]{0,9}\z/', $revision)
        || ($expected['saved_at'] ?? null) !== (int)$revision) return false;
    foreach ([$content, $source] as $digest) {
        if (!is_string($digest) || !preg_match('/\A[a-f0-9]{64}\z/', $digest)) return false;
    }

    $level = ob_get_level();
    if (!ob_start()) return false;
    try {
        // The application must recheck each right against its own current policy.
        // Pass only the caller's scope, never values retrieved from the database.
        $allowed = static function () use ($authorise, $authority, $actor, $name, $lang, $revision) {
            return $authorise('image-text-current', $authority, $actor, $name, $lang, $revision) === true
                && $authorise('image-text-history', $authority, $actor, $name, $lang, $revision) === true;
        };
        if (u5TrustedRequestIdentity() !== $actor || !$allowed()) return false;
        $connection = (static function () {
            require __DIR__ . '/config.php';
            return @new mysqli($host, $username, $password, $db);
        })();
        try {
            if ($connection->connect_errno || !$connection->set_charset('utf8mb4')) return false;
            $languages = 'lan1na,lan2na,lan3na,lan4na,lan5na';
            $map = $connection->query("SELECT $languages FROM languages LIMIT 2");
            if (!$map || $map->num_rows !== 1) return false;
            $codes = $map->fetch_row();
            $available = [];
            foreach ($codes as $code) {
                if ($code === null || trim($code) === '') continue;
                $normalised = strtolower(trim($code));
                if (isset($available[$normalised])) return false;
                $available[$normalised] = true;
            }
            $keys = array_keys($codes, $lang, true);
            if (count($keys) !== 1) return false;
            $slot = $keys[0] + 1;
            $columns = ['name', 'typ', 'operator', 'ip', 'lastmut', 'deleted',
                        'logins', 'ishomepage', 'hidden'];
            $fields = ['title', 'desc', 'key', 'content'];
            foreach ($fields as $field) $columns[] = $field . '_' . $slot;
            $select = [];
            foreach (['r', 'h'] as $alias) {
                foreach ($columns as $column) $select[] = "$alias.$column AS {$alias}_$column";
            }
            // One statement per observation, also on non-transactional installations.
            // The limit detects ambiguity instead of choosing a first matching row.
            $query = $connection->prepare('SELECT ' . implode(',', $select) . ', ' . $languages .
                ' FROM resources r LEFT JOIN resources_log h ON h.name=r.name AND h.lastmut=?
                  CROSS JOIN languages CROSS JOIN accounts a
                  WHERE r.name=? AND r.deleted=0 AND a.email=? AND a.accadmin=1 LIMIT 2');
            if (!$query || !$query->bind_param('sss', $revision, $name, $actor)) return false;
            for ($pass = 0; $pass < 2; ++$pass) {
                if ($pass && (!$allowed() || strcasecmp($authority, $_SERVER['HTTP_HOST']) !== 0
                    || u5TrustedRequestIdentity() !== $actor)) return false;
                if (!$query->execute()) return false;
                $result = $query->get_result();
                if (!$result || $result->num_rows !== 1) return false;
                $row = $result->fetch_assoc();
                if ($pass && $row !== $before) return false;
                $before = $row;
                foreach ($codes as $i => $code) {
                    if ($row['lan' . ($i + 1) . 'na'] !== $code) return false;
                }
                foreach ($columns as $column) {
                    if ($row['r_' . $column] !== $row['h_' . $column]) return false;
                }
                if ($row['r_name'] !== $name || $row['r_typ'] !== 'i'
                    || (string)$row['r_lastmut'] !== $revision || (string)$row['r_deleted'] !== '0') return false;
                $meta = [];
                foreach (['name', 'typ', 'operator', 'ip'] as $column) {
                    $value = $row['r_' . $column];
                    if (!is_string($value) || trim($value) === '') return false;
                    $meta[$column] = $value;
                }
                $text = [];
                foreach ($fields as $field) $text[$field] = $row['r_' . $field . '_' . $slot];
                if (!hash_equals($content, hash('sha256', serialize([$lang, $slot, $text])))
                    || !hash_equals($source, hash('sha256', serialize([$meta, (int)$revision, $lang, $slot, $text])))) return false;
            }
            return ob_get_level() === $level + 1 && ob_get_length() === 0;
        } finally {
            $connection->close();
        }
    } catch (Throwable $error) {
        return false;
    } finally {
        while (ob_get_level() > $level) {
            if (!ob_end_clean()) break;
        }
    }
}
