<?php
// Include at the end of the private site configuration, after the database and mail settings.
if (empty($u5EvidenceBox['enabled']) || !empty($u5IsSamlFilter)) return;

$formSenderEvidenceRequired = 'saml-archive-v1';
$formSenderEvidenceSigningKey = $u5EvidenceBox['signing_key'] ?? null;
if (!is_string($formSenderEvidenceSigningKey) || strlen($formSenderEvidenceSigningKey) < 32) {
    throw new RuntimeException('The private evidence signing key is unavailable.');
}
$formEvidenceInternalRecipients = $u5EvidenceBox['form_recipients'] ?? array($mymail);
$formSenderEvidenceVerificationKeys = $u5EvidenceBox['verification_keys'] ?? array();
require_once dirname(__DIR__).'/form-evidence.inc.php';
u5EvidenceGuardEntry();

$formdataEncryption = array(
    'enabled' => true, 'proof' => true, 'forms' => '*', 'min_age_seconds' => 180,
    'site' => $u5EvidenceBox['origin'], 'database' => $db, 'root' => dirname(__DIR__),
    'key_dir' => $u5EvidenceBox['key_dir'] ?? $u5EvidenceBox['private'].'/keys'
);
// Capture trusted site settings whilst the private configuration is in scope.
// Request handlers may reuse global variables before the shutdown callback runs.
if (!defined('U5_EVIDENCE_ARCHIVE_SCHEDULED')) {
    define('U5_EVIDENCE_ARCHIVE_SCHEDULED', true);
    $GLOBALS['u5EvidenceWorkerSettings'] = [
        'box' => $u5EvidenceBox, 'database' => $db,
        'connection' => [$host, $username, $password, $db],
        'key_dir' => $formdataEncryption['key_dir'],
        'mail' => ['mymail'=>$mymail, 'usesmtp'=>$usesmtp ?? 'no', 'mysmtpoptions'=>$mysmtpoptions ?? null],
    ];
    if (PHP_SAPI !== 'cli' && !(basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'ff.php' && isset($_GET['archive']))) {
        require_once __DIR__.'/dispatch.php';
        register_shutdown_function('u5EvidenceArchiveOnRequest', $GLOBALS['u5EvidenceWorkerSettings']);
    }
}
