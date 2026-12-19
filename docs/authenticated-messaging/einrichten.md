# Set up an evidence box and verify a filed archive

[Handbook](../README.md) · [Standard form and receipt](setup.md#5-create-the-message-form) · [Examine the evidence](evidence.md)

## Summary

On a dedicated installation, a personal sign-in and an ordinary u5CMS form produce an authenticated submission. u5CMS 12.10.40 supplies the database migration, SAML archive filter, sender-evidence module, field encryption, cumulative archive worker and offline reader. Each site supplies its identity-provider registration, private configuration, secrets, approved destinations and scheduler. Allow at least one complete test from a fresh sign-in to retrieval from the receiving records system before opening the service.

**For** the administrator of a dedicated box and the records officer accepting its output. **Version** 12.10.40 or later. Earlier releases require site integrations for the SAML writer, field encryption and cumulative archive.

## Prepare a new installation or upgrade an existing box

1. Install the complete release and open the administration interface to run the normal database update. The shipped [migration](../../evidence/migrate.php) supplies the evidence column, mail journal and SAML archive table. It preserves existing cases. The evidence feature is off until configured.
2. On an upgrade, retain the database, uploads, original SAML responses, historical signing keys, field key bundle, ZIP password, private worker state and previously retained archives together. Keep the **original site identifier** for existing encrypted rows. Point the new worker at the existing state and output directories to prevent a duplicate baseline. Stop the old scheduled jobs when handing over to the bundled worker. Remove the previous encryption UI include from the native Form data modification if one was installed. The bundled backend now loads the reader itself.
3. Configure the existing SimpleSAMLphp service provider with the new site's HTTPS entity ID, callback, trusted identity-provider metadata, assurance policy and email attribute. Set the private u5CMS authsource and configuration directory as described in [SAML](../saml.md). Turn mock login off. Access through a preceding gateway still requires a personal SAML sign-in for sender evidence.
4. Where that SP already archives original HTTP-POST responses in the [compatible schema](setup.md#2-provide-the-protected-saml-archive), keep the existing filter. For a new SP, make the bundled [samlarchive module](../../evidence/samlarchive/src/Auth/Process/ArchiveResponse.php) available as `modules/samlarchive` in SimpleSAMLphp 2.x (for example, a deployment symlink to the release's `evidence/samlarchive`). Enable `samlarchive` in the SP's `module.enable` configuration. Add the following entry at an unused priority inside this SP's `authproc` chain. Point `cmsConfigFile` at the same site configuration as u5CMS. The bundled filter checks its enable switch and authsource on each login. The trusted SP must invoke the filter whilst the validated response and its original POST are available. A CMS request after the redirect cannot recover the original response.

   ```php
   50 => [
       'class' => 'samlarchive:ArchiveResponse',
       'cmsConfigFile' => '/srv/example/box/config.php',
   ],
   ```

5. After activating the box in the next section, sign in with a test identity. For that session's response ID, issuer and authsource, expect exactly one row and both checks to return 1. Record the XML digest for comparison at submission.

   ```sql
   SELECT id, SHA2(saml_response_b64, 256) = saml_response_sha256 AS archive_hash_ok,
          FROM_BASE64(saml_response_b64) IS NOT NULL AS decodable,
          SHA2(FROM_BASE64(saml_response_b64), 256) AS xml_sha256
   FROM saml_response_archive
   WHERE BINARY response_id = 'RESPONSE-ID' AND BINARY idp_entity_id = 'ISSUER'
     AND BINARY authsource = 'AUTHSOURCE';
   ```

## Activate the box in config.php

Use the full `$u5EvidenceBox` example in [config.php.sample](../../config.php.sample), including the final `require`. Place it after the database and mail settings. Supply a fixed origin hostname. Set `private` to a private directory writable by the web and cron service account, and `key_dir` to a separate private directory for that box. Both must be outside the document root. For a new site create the directories with mode 0700 under the service account. Preserve ownership and permissions on an upgrade.

Provide a dedicated random HMAC signing secret to both the web and CLI processes (for example, 32 random bytes encoded as hexadecimal). Set `verification_keys` to the historical signing keys when rotating. Put a separately generated strong ZIP password in the private file named by `password_file`. Write the password itself on one line as UTF-8 without a byte order mark, quotes or a variable assignment. The worker strips trailing line endings. On a typical single-account Plesk subscription, the service account owns the file with mode 0600. Both processes must be able to read it. Retain recovery copies under separate custody. Configure the approved form destinations and the archive recipients independently. Inspect the existing mail transport with test recipients before enabling live addresses.

Create the [native message form and confirmation page](setup.md#5-create-the-message-form). Version the declaration text for each language. For a full personal email copy, use `em2cu=copy` and the documented copy fields. A contact address entered by the sender can differ from the authenticated identity.

| Delivery | Setting and evidence |
| --- | --- |
| Operator | `in2my=on` to `$mymail`, journal role `admin`. |
| Form owner | `em2me=on` to an approved `ouremail`, role `owner`. Enable at least one internal route. |
| Personal copy | `em2cu=copy` to the confirmed contact address, role `receipt`. |
| Records archive | `archive_recipients` in private configuration. Each destination has a separate status in the archive worker's private journal. |

## Set up field encryption and the scheduled tasks

Open **Form data** with higher administrative rights. Initialise a new field key bundle once, or restore the original bundle for existing cases. Back up both `keys.json` and `public.pem`. The decryption password alone cannot reconstruct a lost private key. Encryption uses the site's OpenSSL executable, PHP OpenSSL and mysqli. The archive also needs ZipArchive with AES-256 support and permission to take database read locks for a consistent snapshot.

In **Plesk → Scheduled Tasks**, use the site's PHP CLI under the same subscription account as the site. The following examples use the absolute installation path. Schedule the first command every minute and the second every five minutes.

```sh
php /srv/example/box/evidence/cron.php encrypt
php /srv/example/box/evidence/cron.php archive
```

On a test row at least 180 seconds old, first use `--check-encryption` in place of `encrypt` to perform a read-only comparison. After encryption, use Form data to decrypt and compare the original fields. A successful cron run records a heartbeat. While it is less than five minutes old, page requests leave collection to cron. If there is no heartbeat, or the next run is overdue, the next dynamic CMS request checks for pending archives after the response. The request and cron share the same lock, retained files and per-recipient delivery state. Static file downloads do not run PHP.

By default the encrypted ZIP is retained in `fileversions/box-archives/` beneath the CMS root. The release includes an Apache access rule for this directory. Check that a harmless test file cannot be retrieved directly, including through an nginx static-file route. Where the server does not enforce this rule, set `out` to an existing private directory outside the document root. The retained file has the name `<origin>_cumulative_<YYYYMMDD-HHMMSS>_<id8>.zip`. The [archive worker](../../evidence/archive-worker.php) combines the configured origin hostname, the UTC creation time and the first eight hexadecimal characters of the trigger's SHA-256 digest. For each archive, compare the retained file name and SHA-256 with `state.json` in the private state directory. The first run with retained submissions produces one cumulative baseline. Run again with unchanged data and check that no second copy is sent.

### Protected delivery

The worker sends a plain-text HTTPS link without an attachment. Keep the origin set to the canonical hostname of the root installation. The link uses `ff.php?archive=<file>` and never includes authorisation data. The request must pass the local fileversions identity check and match an entry for this origin in the private archive journal. The handler checks the retained file digest before serving bytes. Keep the password and decryption keys separate.

Before enabling delivery, verify the existing fileversions account list in both allowed and denied sessions. Confirm the effective web server policy also denies direct static access. A separate web-server-only restriction is not automatically inherited by PHP. If the permitted audiences differ, stop deployment and reconcile the policy first. Check that the PHP account can read the state and archives. Keep previous recipient markers and reconcile downstream rejection reports individually against queue IDs. Never retry a whole batch because a single address failed.

To customise the subject and body set `archive_template` in the private evidence configuration to the UTF-8 template contents and `ops_contact` to the confirmed support contact. Put the subject on line one, leave one empty line, then put `{{DOWNLOAD_URL}}` alone, followed by an empty line. Include all of `{{BOX}}`, `{{DATE}}`, `{{CREATED_AT_TZ}}`, `{{FILENAME}}`, `{{SHA256}}` and `{{OPS_CONTACT}}`. Date and timestamp come from the journal entry in UTC. Validate the rendered text and receiving mailbox before handing over. Omit the template for the standard English version. An invalid template or operations contact also uses the English default, with a diagnostic in the server error log. This fallback does not bypass archive identity, retained-file integrity or access checks.

## Trace a submission to the receiving system and back

1. From a fresh test login submit a unique invented sentence. Match the submission ID, archive ID and XML SHA-256 with the archived login. Before field encryption the evidence view should report `verified`. Afterwards use the authorised reader.
2. Verify the original with the [byte-level examination procedure](evidence.md#copy-and-run-check-of-one-envelope). Decode the verified `head_b64` and `data_b64`. Compare the sentence, form and account.
3. For each expected form-mail role, correlate the submission and attempt IDs. Verify the [event HMAC](reference.md#notification-roles) and compare the received messages with those references. For a full personal copy, compare the subject and the body after the transport reference prefix.

   ```sql
   SELECT role_name, attempt_id, event_state, created_utc FROM form_evidence_mail
   WHERE evidence_id = '0123456789abcdef0123456789abcdef'
   ORDER BY role_name, attempt_id, created_utc, event_state = 'started' DESC;
   ```

4. Hash the actual ZIP. For each archive recipient correlate the mail transport's queue or message ID, address, timestamp and remote SMTP response. Record the receiving mailbox's copy separately. Open the link using a permitted account and compare the downloaded ZIP digest with the retained ZIP digest. A link alone is insufficient for filing.
5. File the received ZIP and covering message in the designated records system (GEVER). Record its dossier and document references. **Download the ZIP again from that dossier** and compare its SHA-256 with the original transfer digest.
6. Extract the retrieved AES archive into an empty protected directory. Open the submission's offline reader, unlock the field key if required, and compare original fields, linked SAML XML, mail events and attachments with the expected inventory. Verify the package members from its root:

```sh
python3 - <<'CHECK'
import hashlib
import json
from pathlib import Path

manifest = Path("manifest.sha256.json")
entries = json.loads(manifest.read_text(encoding="utf-8"))
actual = {p.as_posix() for p in Path(".").rglob("*") if p.is_file()}
if actual != set(entries) | {manifest.name}:
    raise SystemExit("File inventory differs from the manifest")
for name, expected in entries.items():
    path = Path(name)
    if path.stat().st_size != expected["bytes"]:
        raise SystemExit(f"Incorrect length: {name}")
    digest = hashlib.sha256()
    with path.open("rb") as stream:
        for block in iter(lambda: stream.read(1024 * 1024), b""):
            digest.update(block)
    if digest.hexdigest() != expected["sha256"]:
        raise SystemExit(f"Incorrect SHA-256: {name}")
print(f"{len(entries)} files verified")
CHECK
```

## Investigate a missing archive

An empty archive directory means there is no retained ZIP at that location. Check the scheduled command, PHP binary, password-file readability, private state directory, output permissions and the worker's actual error. After a submission, compare the independently maintained form-mail journal and archive journal. A successful form email does not establish archive creation or delivery. For `started`, `unconfirmed` or `blocked-size`, reconcile each recipient before sending a link to the **same retained file**. Resetting the entire state can replay earlier deliveries.

Record the release, test references, transport outcome for each destination, package digest, dossier reference and recovery result. Also exercise an expired session, an inconsistent archived identity and an incorrect decryption password on test data. A legacy row without an original sender envelope remains identifiable as such. See [operational checks](operations.md#check-before-going-live).
