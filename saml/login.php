<?php
require_once __DIR__.'/../request.inc.php';
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED ^ E_USER_DEPRECATED);
ignore_user_abort(true);set_time_limit(36000);

require_once __DIR__ . '/error.inc.php';
U5SamlFailure::begin();

if (isset($_GET['u'])) {
    $u = $_GET['u'];
    if (!is_string($u)) U5SamlFailure::home();
    if (class_exists('Normalizer')) $u = Normalizer::normalize($u, Normalizer::FORM_KC);
    $target = trim($u);
    if (strlen($target) > 2000) U5SamlFailure::home();
    for ($i=0;$i<3;$i++){ $d=rawurldecode($target); if ($d===$target) break; $target=$d; }
    if ($target==='' ||
        preg_match('/\p{C}/u',$target) ||
        preg_match('/\\\\/',$target) ||
        preg_match('#/(?:\.\.?)(?:/|$)#',$target) ||
        preg_match('#^//#',$target)) {
        U5SamlFailure::home();
    }
    $p = parse_url($target);
    if ($p===false) U5SamlFailure::home();
    if (!empty($p['scheme']) && !in_array(strtolower($p['scheme']),['http','https'],true)) {
        U5SamlFailure::home();
    }
    if (!empty($p['user']) || !empty($p['pass'])) {
        U5SamlFailure::home();
    }
    if (!empty($p['host'])) {
        $reqHost = strtolower($_SERVER['HTTP_HOST'] ?? '');
        $reqHost = preg_replace('/:\d+$/','',$reqHost);
        $cmpA = function($h){ $h=strtolower($h); $idn=function_exists('idn_to_ascii')?idn_to_ascii($h,IDNA_NONTRANSITIONAL_TO_ASCII,INTL_IDNA_VARIANT_UTS46):$h; return $idn?:$h; };
        if (strcasecmp($cmpA($p['host']), $cmpA($reqHost))!==0) {
            U5SamlFailure::home();
        }
        $reqPort = (int)($_SERVER['SERVER_PORT'] ?? 80);
        if (!empty($p['port']) && (int)$p['port']!==$reqPort) {
            U5SamlFailure::home();
        }
    }
}

$debug = (isset($_COOKIE['u5debug']) && $_COOKIE['u5debug']) == 'yes' ? true : false;
$debug = (isset($_GET['u5debug'])) ? true : false;
try {
    require('../config.php');
    $httpsisinuse=false;
    $u5HttpsResult=eval($evaluateifhttpsisinuse);
    if ($u5HttpsResult!==null) $httpsisinuse=(bool)$u5HttpsResult;
    $httpsisinuse=(bool)$httpsisinuse;


    /*
    ********************** SAML INTEGRATION ***************************3
    */
    if ($u5samlmockauth != 'yes') {
        // As the SimpleSAMLphp component can be put anywhere, the path
        // to it is taken from the configuration.
        putenv('SIMPLESAMLPHP_CONFIG_DIR=' . $u5samlsspconfigdir);
        require ('../simplesaml/_include.php');

        // Initialize SimpleSAMLphp, the only parameter is the key of the SP
        // resource as set in the authnsources.php in the SimpleSAMLphp
        // configuration.
        $simpleSaml = new \SimpleSAML\Auth\Simple($u5samlsspauthsourcekey);

        // Require authenthication, redirects to IdP if not yet authenticated
        $simpleSaml->requireAuth();

        // We are authenticated, now fetch attributes from response and fill in
        $attributes = $simpleSaml->getAttributes();

        /*
         * The attributes coming from the SAML response are store in a nested array,
         * the keys are the URN from the schema:
         * Array
         * (
         *     'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/emailaddress' => Array
         *     (
         *         array
         *         (
         *             [0] => 'max.mustermann@test.com'
         *         )
         *     )
         * )
         */
        $samlattribs = array();
        foreach($attributes as $xkey => $xval){
            if (!is_array($xval) || (isset($xval[0]) && !is_scalar($xval[0]))) {
                continue;
            }
            $iz = strrpos($xkey, "/") + 1;
            $key = substr($xkey, $iz, 9999);
            // An explicitly empty attribute clears its previous cookie.
            $samlattribs[$key] = $xval[0] ?? '';
        }
    } else {
        $samlattribs = array(
            'adminEmployeeNumber' => '1234567',
            'adminOrganizationName' => 'Mock',
            'emailaddress' => $u5samlmockauthusername,
        );
    }
    if (!is_string($samlattribs['emailaddress'] ?? null) || trim($samlattribs['emailaddress']) === '') {
        throw new \UnexpectedValueException('Missing SAML identity');
    }
    // Validate all cookie names before issuing any part of the CMS identity.
    foreach ($samlattribs as $attrib => $value) {
        if (strpbrk((string) $attrib, "=,; \0\t\r\n\v\f") !== false) {
            throw new \UnexpectedValueException('Invalid SAML attribute name');
        }
    }
} catch (\Throwable $error) {
    U5SamlFailure::failed($error);
}

// Save email attribute as username and also store all attributes in
// cookie for later use anywhere in the CMS
setcookie('u5samlusername', strtolower(trim($samlattribs['emailaddress'])), 0, '/', '', $httpsisinuse, true);
setcookie('u5samlnonce', sha1($samlsalt.$u5samlnonce.strtolower(trim($samlattribs['emailaddress']))), 0, '/', '', $httpsisinuse, true);
foreach ($samlattribs as $attrib => $value) {
    setcookie('u5saml' . $attrib, $value, 0, '/', '', $httpsisinuse, true);
}

// Optional automatic intranet enrolment after successful authentication.
if ($u5samlautointranetenrollment == 'yes') {
$urlhash=sha1(date('Ymd').$password.$sessioncookiehashsalt.base64_encode($samlattribs['emailaddress']));
echo'<html><body><center><iframe width="100%" height="777" frameborder="0" src="autointranetenroll.php?k='.$urlhash.'&e='.rawurlencode(base64_encode($samlattribs['emailaddress'])).'"></iframe></center></body></html>';
}

if ($debug) {
    // Print out processed attributes as saved in cookie
    echo "<h3>Attributes saved for the application:</h3>";
    echo "<table>";
    foreach($samlattribs as $key => $value){
        echo "<tr><td>" . $key . "</td><td>" . $value . "</td></tr>";
    }
    echo "</table>";

    // Print our original response attributes with their URNs/structure
    echo "<h3>Attributes (original array from AuthnResponse) :</h3>";
    echo "<pre>";
    print_r($attributes);
    echo "</pre>";
    // Exit here to be able to inspect the printed out information
    exit;
}

// Finally redirect back to the CMS
if ($u5samlautointranetenrollment == 'yes') echo '<script>
function loginsave() {
location.href="../loginsave.php?u='.rawurlencode(($_GET['u'] ?? '')).'"
}
setTimeout("loginsave()",5*60*1000);
</script>';

else echo '<script>location.href="../loginsave.php?u='.rawurlencode(($_GET['u'] ?? '')).'"</script>';
?>
