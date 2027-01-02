<?php
// Read-only check for the shared HTML template. Never render or execute the text.
require_once __DIR__ . '/trusted-request.inc.php';
require_once __DIR__ . '/codeassets.inc.php';

function u5CheckTemplateRevision($authority, $actor, $expected, $authorise): bool {
    if (!is_string($authority) || $authority === '' || !is_string($actor) || $actor === ''
        || !is_array($expected) || !($authorise instanceof Closure)
        || !is_string($_SERVER['HTTP_HOST'] ?? null)
        || strcasecmp($authority, $_SERVER['HTTP_HOST']) !== 0) return false;

    $name = 'htmltemplate!html';
    $lang = $expected['lang'] ?? null;
    $revision = $expected['revision'] ?? null;
    $content = $expected['content_hash'] ?? null;
    $source = $expected['source_hash'] ?? null;
    if (($expected['object_id'] ?? null) !== $name
        || !is_string($lang) || !preg_match('/\A[a-z]{2}\z/', $lang)
        || !is_string($revision) || !preg_match('/\A[1-9][0-9]{0,9}\z/', $revision)
        || ($expected['saved_at'] ?? null) !== (int)$revision) return false;
    foreach ([$content, $source] as $digest) {
        if (!is_string($digest) || !preg_match('/\A[a-f0-9]{64}\z/', $digest)) return false;
    }

    $level = ob_get_level();
    if (!ob_start()) return false;
    try {
        if (u5TrustedRequestIdentity() !== $actor) return false;
        $allowed = static function () use ($authorise, $authority, $actor, $name, $lang, $revision) {
            return $authorise('template.current', $authority, $actor, $name, $lang, $revision) === true
                && $authorise('template.history', $authority, $actor, $name, $lang, $revision) === true;
        };
        if (!$allowed()) return false;
        $connection = (static function () {
            require __DIR__ . '/config.php';
            return @new mysqli($host, $username, $password, $db);
        })();
        try {
            if ($connection->connect_errno || !$connection->set_charset('utf8mb4')) return false;
            $columns = ['name', 'typ', 'operator', 'ip', 'lastmut', 'deleted', 'logins',
                        'ishomepage', 'hidden', 'title_1', 'desc_1', 'key_1', 'content_1'];
            $select = ['lan1na', 'lan2na', 'lan3na', 'lan4na', 'lan5na'];
            foreach (['r', 'h'] as $alias) {
                foreach ($columns as $column) $select[] = "$alias.$column AS {$alias}_$column";
            }
            // Count every copy of this name, even with a different type or archive
            // state, and every history row for this revision before checking scope.
            $query = $connection->prepare('SELECT ' . implode(',', $select) .
                ' FROM resources r JOIN resources_log h ON h.name=r.name AND h.lastmut=?
                  CROSS JOIN languages CROSS JOIN accounts a
                  WHERE r.name=? AND a.email=? AND a.accadmin=1 LIMIT 2');
            if (!$query || !$query->bind_param('sss', $revision, $name, $actor)) return false;
            for ($pass = 0; $pass < 2; ++$pass) {
                if ($pass && (!$allowed() || !is_string($_SERVER['HTTP_HOST'] ?? null)
                    || strcasecmp($authority, $_SERVER['HTTP_HOST']) !== 0
                    || u5TrustedRequestIdentity() !== $actor)) return false;
                // A migration or rename can make a different template authoritative.
                if (u5CodeTemplateName() !== $name || u5CodeTemplatePath() !== __DIR__ . '/r/htmltemplate.html') return false;
                if (!$query->execute()) return false;
                $result = $query->get_result();
                if (!$result || $result->num_rows !== 1) return false;
                $row = $result->fetch_assoc();
                if ($pass && $row !== $before) return false;
                $before = $row;
                if ($row['lan1na'] !== $lang || $row['r_name'] !== $name || $row['r_typ'] !== 'c'
                    || (string)$row['r_lastmut'] !== $revision || (string)$row['r_deleted'] !== '2') return false;
                $available = [];
                for ($i = 1; $i <= 5; ++$i) {
                    $code = strtolower(trim($row['lan' . $i . 'na'] ?? ''));
                    if ($code === '') continue;
                    if (isset($available[$code])) return false;
                    $available[$code] = true;
                }
                foreach ($columns as $column) {
                    if ($row['r_' . $column] !== $row['h_' . $column]) return false;
                }
                $meta = [];
                foreach (['name', 'typ', 'operator', 'ip'] as $column) {
                    $value = $row['r_' . $column];
                    if (!is_string($value) || trim($value) === '') return false;
                    $meta[$column] = $value;
                }
                $text = [];
                foreach (['title', 'desc', 'key', 'content'] as $field) $text[$field] = $row['r_' . $field . '_1'];
                if (!hash_equals($content, hash('sha256', serialize([$lang, 1, $text])))
                    || !hash_equals($source, hash('sha256', serialize([$meta, (int)$revision, $lang, 1, $text])))) return false;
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
