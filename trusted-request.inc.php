<?php
// A PHP include for an independent application under this installation.
// No HTTP interface, session creation, cookie updates or registration writes.
require_once __DIR__ . '/trusteddevice.inc.php';

function u5TrustedRequestIdentity() {
    if (!u5TrustedDeviceIsHttps() || empty($_SERVER['HTTP_HOST'])) return null;
    if (!is_string($_SERVER['SCRIPT_FILENAME'] ?? null) || $_SERVER['SCRIPT_FILENAME'] === '') return null;
    $entry = realpath($_SERVER['SCRIPT_FILENAME']);
    $root = __DIR__ . DIRECTORY_SEPARATOR;
    if (!$entry || !is_file($entry) || strpos($entry, $root) !== 0 || !is_file(__DIR__ . '/config.php')) return null;
    if (defined('U5ROOT_PATH') && realpath(U5ROOT_PATH) !== __DIR__) return null;
    $depth = ob_get_level();
    if (!ob_start()) return null;
    try {
        // Site configuration stays in local scope. Do not load the login hooks or
        // attach the application's database connection to the CMS compatibility layer.
        require __DIR__ . '/config.php';
        if (ob_get_level() !== $depth + 1 || ob_get_length() !== 0) return null;
        if (($u5trusteddeviceenabled ?? null) !== 'yes' || ($usesessioninsteadofbasicauth ?? null) !== 'yes'
            || ($u5oidc['enabled'] ?? false) === true || (function_exists('u5OidcEnabled') && u5OidcEnabled())
            || !is_array($u5trusteddeviceusers ?? null)) return null;
        if (!isset($host, $username, $password, $db, $mymail) || !is_string($password)) return null;
        foreach (array($host, $username, $db, $mymail) as $setting) {
            if (!is_string($setting) || trim($setting) === '') return null;
        }
        if (!empty($canonicalprotocolanddomain)) {
            $origin = parse_url($canonicalprotocolanddomain);
            $authority = ($origin['host'] ?? '') . (isset($origin['port']) ? ':' . $origin['port'] : '');
            if ($authority === '' || strcasecmp($authority, $_SERVER['HTTP_HOST']) !== 0) return null;
        }
        $installation = u5TrustedDeviceInstallationKey($mymail, $host, $username, $password, $db);
        $token = u5TrustedDeviceParseCookie($_COOKIE['__Host-u5td-' . $installation] ?? '');
        if ($token === false) return null;
        require_once __DIR__ . '/u5admin/u5idn.inc.php';
        $connection = @new mysqli($host, $username, $password, $db);
        if ($connection->connect_errno) return null;
        try {
            if (!$connection->set_charset('latin1')) return null;
            $find = $connection->prepare('SELECT * FROM u5trusteddevices WHERE installation_id=? AND selector=? LIMIT 2');
            if (!$find || !$find->bind_param('ss', $installation, $token['selector']) || !$find->execute()) return null;
            $rows = $find->get_result();
            if (!$rows || $rows->num_rows !== 1) return null;
            $lookup = static function ($name) use ($connection) {
                $query = $connection->prepare("SELECT email,pw FROM accounts WHERE TRIM(email)!='' AND TRIM(pw)!='' AND email=? LIMIT 2");
                if (!$query || !$query->bind_param('s', $name) || !$query->execute()) return null;
                $accounts = $query->get_result();
                if (!$accounts || $accounts->num_rows !== 1) return null;
                return $accounts->fetch_assoc();
            };
            $status = u5TrustedDeviceDecision($rows->fetch_assoc(), $token, $u5trusteddeviceusers, $lookup, $account);
            return $status === 'current' ? u5TrustedDeviceNormaliseUser($account['email']) : null;
        } finally {
            $connection->close();
        }
    } catch (Throwable $error) {
        return null;
    } finally {
        while (ob_get_level() > $depth) {
            if (!ob_end_clean()) break;
        }
    }
}
