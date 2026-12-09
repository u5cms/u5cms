<?php
function u5EvidenceMigrateSchema()
{
    $column = mysql_query("SHOW COLUMNS FROM formdata WHERE Field = 'sender_evidence_json'");
    if ($column === false) throw new RuntimeException('Cannot inspect the form evidence column.');
    if (!mysql_num_rows($column) && !mysql_query('ALTER TABLE formdata ADD COLUMN sender_evidence_json MEDIUMTEXT NULL')) {
        $column = mysql_query("SHOW COLUMNS FROM formdata WHERE Field = 'sender_evidence_json'");
        if (!$column || !mysql_num_rows($column)) throw new RuntimeException('Cannot add the form evidence column.');
    }
    foreach (array('mail-schema.sql', 'saml-schema.sql') as $file) {
        $sql = file_get_contents(__DIR__.'/'.$file);
        if ($sql === false || !mysql_query($sql)) throw new RuntimeException('Cannot prepare the evidence storage schema.');
    }
    foreach (array(
        'SELECT sender_evidence_json FROM formdata LIMIT 0',
        'SELECT evidence_id, attempt_id, role_name, event_state, created_utc, mac FROM form_evidence_mail LIMIT 0',
        'SELECT id, received_at, authsource, sp_entity_id, idp_entity_id, response_id, in_response_to, name_id, session_index, authn_instant, authn_context, client_ip, user_agent, attributes_json, saml_response_b64, saml_response_sha256 FROM saml_response_archive LIMIT 0'
    ) as $query) {
        if (!mysql_query($query)) throw new RuntimeException('An existing evidence table has an incompatible layout.');
    }
}
