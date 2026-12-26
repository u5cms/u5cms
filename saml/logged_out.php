<?php

error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED ^ E_USER_DEPRECATED);

require_once __DIR__ . '/error.inc.php';
U5SamlFailure::begin();
try {
    require '../config.php';
    putenv('SIMPLESAMLPHP_CONFIG_DIR=' . $u5samlsspconfigdir);
    require '../simplesaml/_include.php';

    $id = $_REQUEST['LogoutState'] ?? null;
    if (!is_string($id) || $id === '') {
        U5SamlFailure::home();
    }
    $state = \SimpleSAML\Auth\State::loadState($id, 'MyLogoutState');
    $status = $state['saml:sp:LogoutStatus'] ?? [];
    if (($status['Code'] ?? '') !== 'urn:oasis:names:tc:SAML:2.0:status:Success' || isset($status['SubCode'])) {
        U5SamlFailure::home();
    }
    echo 'You have been logged out.';
} catch (\Throwable $error) {
    U5SamlFailure::failed($error);
}
