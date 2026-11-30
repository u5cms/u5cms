<?php
// Saved form controls and legacy POST data use the CMS encoding.
function u5FormValidateFields(array $post, array $invalidFields = array(), $evidenceMode = false) {
    /* Include stored required controls omitted from the request in the normal field feedback. */
    $fieldsToCheck = $post + $invalidFields;
    $fieldStates = array();
    $hasErrors = false;
    $foundliving = 0;
    foreach ($fieldsToCheck as $key => $value) {
        $mandatory = strpos($key, '_mandatory') !== false;
        $living = strpos($key, 'living') == 1;
        if ($living) $foundliving = 1;
        $invalid = isset($invalidFields[$key])
            || ($key === 'youremail_mandatory' && strpos($value, '@') < 1)
            || ($living && ord($key[0]) != trim($value))
            || ($mandatory && trim($value) === '');
        if ($invalid || $mandatory || ($key === 'youremail' && $evidenceMode)) {
            // Field names in the CMS use Windows-1252. JSON keeps names out of executable JS.
            $encodedName = htmlentities($key, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'Windows-1252');
            $name = html_entity_decode($encodedName, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $fieldStates[$name] = $invalid;
            if ($invalid) $hasErrors = true;
        }
    }
    if ($fieldStates) {
?>
<script>
(function (states) {
    var form = parent.document.forms.namedItem('u5form');
    if (!form) return;
    var firstInvalid = null;
    // Controls may themselves be named "elements".
    var controls = Object.getOwnPropertyDescriptor(parent.HTMLFormElement.prototype, 'elements').get.call(form);
    Array.prototype.forEach.call(controls, function (field) {
        if (!Object.prototype.hasOwnProperty.call(states, field.name)) return;
        var invalid = states[field.name];
        // Leave the site's optional contact control alone unless an earlier attempt marked it.
        if (field.name === 'youremail') {
            if (!invalid) {
                if (field.u5ContactStyle) {
                    field.style.borderColor = field.u5ContactStyle.border;
                    field.style.background = field.u5ContactStyle.background;
                    delete field.u5ContactStyle;
                }
                return;
            }
            if (!field.u5ContactStyle) field.u5ContactStyle = {border: field.style.borderColor, background: field.style.background};
        }
        field.style.borderColor = invalid ? 'red' : 'black';
        field.style.background = invalid ? 'yellow' : 'white';
        if (invalid && !firstInvalid && field.type !== 'hidden') {
            field.focus();
            if (parent.document.activeElement === field) firstInvalid = field;
        }
    });
    if (firstInvalid) {
        firstInvalid.scrollIntoView();
        parent.window.scrollBy(0, -100);
    }
})(<?php echo json_encode((object)$fieldStates, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS | JSON_INVALID_UTF8_SUBSTITUTE); ?>);
</script>
<?php
    }
    if ($invalidFields || $hasErrors) exit;
    return $foundliving;
}
