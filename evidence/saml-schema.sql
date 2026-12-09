CREATE TABLE IF NOT EXISTS saml_response_archive (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    received_at DATETIME(6) NOT NULL,
    authsource VARCHAR(255) NOT NULL,
    sp_entity_id TEXT, idp_entity_id TEXT NOT NULL, response_id VARCHAR(255) NOT NULL,
    in_response_to TEXT, name_id TEXT, session_index TEXT,
    authn_instant DATETIME, authn_context TEXT, client_ip VARCHAR(45), user_agent TEXT,
    attributes_json LONGTEXT NOT NULL, saml_response_b64 LONGTEXT NOT NULL,
    saml_response_sha256 CHAR(64) CHARACTER SET ascii NOT NULL,
    KEY response_lookup (response_id(128), authsource(64))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin
