<?php
// This file can also be installed in the private service provider configuration.
// A bridge request may load both copies in one PHP process.
if (!class_exists('U5SamlFailure', false)) {
    final class U5SamlFailure
    {
        /** SimpleSAMLphp calls this after logging the error and setting its status. */
        public static function show(\SimpleSAML\Configuration $config, array $data): void
        {
            self::home();
        }

        /** Keep diagnostics from the bridge private, including bootstrap failures. */
        public static function begin(): void
        {
            ini_set('display_errors', '0');
            ob_start();
        }

        public static function failed(\Throwable $error): void
        {
            error_log('u5CMS SAML request failed (' . get_class($error) . ')');
            self::home();
        }

        public static function home(): void
        {
            // Use the local mount only. Never use the return URL, Host, RelayState
            // or exception data. Limit the path to ordinary directory segments.
            $script = $_SERVER['SCRIPT_NAME'] ?? '';
            $home = '/';
            if (preg_match('~^(/(?:[A-Za-z0-9_-][A-Za-z0-9_.-]*/)*?)(?:saml|simplesaml)/~D', $script, $m)) {
                $home = $m[1];
            }

            while (ob_get_level() > 0 && @ob_end_clean()) {
                // Discard partial output, including any buffered exception text.
            }
            if (!headers_sent()) {
                header_remove('Refresh');
                header_remove('Content-Length');
                header('Cache-Control: no-store');
                header('Referrer-Policy: no-referrer');
                header('Location: ' . $home, true, 303);
            }
            exit;
        }
    }
}
