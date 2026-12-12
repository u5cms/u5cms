# u5CMS 12.10.46

SAML sites now apply their existing password recovery policy before the recovery handler and its hook. Local sites still use their existing request form and email templates. Ten failed link checks for one account and client IP in five minutes pause further checks for that pair until the window expires. A concurrent request can ask the visitor to try again. Keep fileversions private and writable. The bounded counter files contain no tokens or plain IP addresses. Separate servers require shared storage with working file locks to share these counters.

The full transaction log remains the default. The optional **View without password resets** excludes recovery events and numbers the displayed rows from one. It does not alter stored IDs or records. Invalid parameters are no longer copied into expiry messages.

Intranet search checks membership before displaying an index update notice, including when output buffering is off. No database migration is required. Upgrade the PHP files together, retaining local configuration and site data. Run the isolated recovery test with python3 tests/reset-recovery.py from a source checkout.
