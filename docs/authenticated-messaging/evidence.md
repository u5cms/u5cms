# Authenticated messaging: evidence for courts and audits

[Documentation home](../README.md) · [Authenticated messaging](../authenticated-messaging.md) · [Setup](setup.md) · [Operations](operations.md) · [Reference](reference.md)

[Eine Evidence-Box einrichten und bis zur Ablage prüfen (Deutsch)](einrichten.md)

## Summary

An authenticated submission can provide useful evidence because a later examiner can inspect **the original message, the authenticated login associated with it, and the history of its preservation**. u5CMS binds the stored message snapshot to a specific archived SAML response and protects that combination with HMAC-SHA-256. This makes an unexplained change detectable when a valid original, the required keys and the surrounding records remain available.

The strength comes from that whole chain. The software does not issue a certificate that a submission is “court-proof”, create a qualified electronic signature, or decide a court's assessment. This chapter explains what an operator can demonstrate, how to reproduce the technical checks, and where additional records are needed.

**For** service owners, records officers, auditors and technical examiners. **Scope** the standard `saml-archive-v1` mode and `u5-form-1` envelope described in the [reference](reference.md). Deployment-specific archive writers and older local formats need their own documented checks.

For installations with field encryption, follow [Examine a submission after form-data encryption](encrypted-form-data.md) to recover and verify the original from a transferred package.

## The chain an examiner should be able to follow

```mermaid
flowchart TD
    A["Validated identity-provider login"] --> B["Original SAML response retained"]
    B --> C["Message snapshot linked to that login"]
    C --> D["Envelope and delivery events protected"]
    D --> E["Complete case preserved and transferred"]
    E --> F["Independent retrieval and examination"]
```

Each arrow needs evidence. A signed login assertion authenticates an account; it does not contain the later message. The CMS supplies the link between that login and the submission. Records controls then preserve the link after staff handle the case or the application changes.

| Question in a dispute or audit | Material to examine | What it can establish |
| --- | --- | --- |
| Which account submitted this message? | Original archived SAML response, its integration records and the envelope's identity fields | Association with the authenticated account, subject to the identity provider's assurance and the trusted integration. |
| What was submitted? | Verified envelope, then decoded `head_b64` and `data_b64` | The original CMS field representation protected by the envelope. |
| Was the message changed afterwards? | Original snapshot compared with working data and staff versions | Whether the working record differs, and which recorded versions explain the difference. |
| When was it recorded? | Envelope `utc`, server clock records and corroborating logs | A server-recorded time. It is not an independently certified timestamp. |
| Where was it sent? | Protected destinations, verified mail events, transport records and receiving mailbox | Intended route and recorded hand-off; actual receipt requires separate confirmation. |
| Has the case remained complete? | Transfer manifest, access history, backups, original files and retrieval results | Continuity and completeness to the extent those controls and records demonstrate it. |

An email attribute is not itself proof of a civil identity. A service requiring identity-checked people must select and enforce the appropriate identity-provider process and assurance level. The standard module checks the account email and response association; it does **not** enforce a particular national identity check, assurance attribute, age, capacity, job role or authority to represent another person.

## Hash, HMAC and signatures have different jobs

| Mechanism | Meaning in this feature | Limit |
| --- | --- | --- |
| SHA-256 digest | A digital fingerprint of particular bytes. The archive checks the retained Base64 string; the envelope also records the decoded XML's digest. | Anyone can recalculate a plain hash after changing a file. A hash needs a trustworthy retained comparison value. It identifies neither a person nor a time. |
| HMAC-SHA-256 | A check calculated with a secret controlled by the service. It covers the original record and its identity/archive reference. Mail events have separate HMACs. | Anyone with the same secret can create another valid HMAC. This is a service-controlled integrity mechanism, not the sender's signature. |
| Identity-provider SAML signature | Authentication material validated by the trusted SAML integration during login. | It concerns the signed SAML material, not a later form message. The CMS archive reader does not repeat cryptographic SAML signature validation. |
| Qualified electronic signature and timestamp | A separate regulated signing service where the applicable process requires it. | The form evidence feature does not create one. An ordinary server UTC value is not a qualified timestamp. |

The HMAC input for an envelope is the exact byte sequence:

```text
"u5-form-1" + one NUL byte + PHP json_encode(record, JSON_THROW_ON_ERROR)
```

The result is a lower-case hexadecimal HMAC-SHA-256 using the retained secret. JSON field order, escaping and data types matter. Use the matching release's verifier; reformatting or reimplementing the JSON serialisation can produce a different result. Base64 preserves the original CMS header/data bytes; it is **not encryption**.

The two SAML digests also deliberately differ:

```text
archive.saml_response_sha256 = SHA256(exact retained Base64 string)
record.identity.xml_sha256  = SHA256(bytes obtained by strict Base64 decoding)
```

Do not replace the original XML with a pretty-printed version or reconstruct it from a list of attributes. Keep both the archived representation and the original response bytes recoverable. See the [archive contract](setup.md#2-provide-the-protected-saml-archive).

## Why this can carry evidential weight

The examiner has several connected objects to test: a retained authentication response, an original message snapshot, a cryptographic link between the two, recorded delivery attempts and the organisation's preservation history. A claim about the message can therefore be checked against retained originals, rather than relying solely on a staff member's recollection or a current editable database view.

The examiner must also assess the system that produced those objects. A database administrator who can change an envelope but cannot use the HMAC key cannot simply calculate a replacement valid envelope. A person controlling the application **and** its key can do so. Separation of duties, restricted key use, protected logs and independently retained transfers make that distinction assessable. They are operational requirements, not protections automatically supplied by a JSON column.

Keep at least these limits explicit:

- A valid HMAC detects an inconsistent record; it does not prove that no authorised key holder ever replaced it.
- Individual envelopes and journal events are not a chained, externally anchored ledger. Deleting a whole record or a whole event can leave the surviving HMACs valid. Reconcile completeness against independent inventories, retained transfers and transport records.
- A `verified` table summary checks the envelope and its form/account association. It does **not** say that the current editable message still equals the original snapshot.
- The original contains the CMS's submitted field representation, not a recording of every browser interaction or the raw HTTP request. Account association does not establish that no third party used an unattended session or compromised device.
- A receipt, even one retained by the sender, is corroborating material. A mail message or an encrypted ZIP alone does not make its contents immutable or prove a legal signature.

Where a stronger independent time or integrity anchor is required, use the organisation's approved records/signing/timestamp service and retain its validation material. Such integration is additional to the standard module.

## Personal declarations and a functional signature equivalent

A service may use authenticated submission as the channel for a person's declaration of intent where its applicable rules permit this. Design the process around the actual declaration: identify the person through the required identity process, show the relevant information, require an explicit action, retain the submitted content and preserve the applicable information/version.

Calling this a **functional signature equivalent** describes the functions the approved process performs: attribution to an authenticated person, expression of intent and preservation of the declared content. It does not turn the HMAC into that person's cryptographic signature or confer general legal equivalence to a handwritten signature.

For a service restricted to personal submissions, state clearly that the person must use their own account and submit for themselves. A login does not prove a representative's mandate. Nor does the module establish legal capacity or eliminate statutory formalities.

Use the existing CMS form and required fields. A native collapsible notice can contain the longer explanation, with the acceptance field referring to its exact heading. Keep the declaration visible and understandable before submission. Retain the language and the exact notice/acceptance text applicable to each release of the form. **The standard envelope does not automatically archive the rendered page, every included CMS text or the notice version.** A hidden version field alone is client-supplied data; it is not proof of what the server displayed. Record the authoritative form version and its deployment period through the controlled records process, or document a separately validated server-side capture.

From 12.10.22, the explicit [native copy mode](setup.md#optional-native-form-copy-121022-or-later) additionally protects the server-assembled receipt subject and body in the original envelope. Putting the complete information text in `thankstext` retains that plain-text version with the submission. This does not capture the whole rendered page or establish which parts the person actually read. Required native controls are checked against the stored form; a required select value must be one of its enabled options.

### Swiss federal example: distinguish authority from mechanism

The legal basis depends on the particular service and procedure. In Switzerland, Article 14 paragraph 2bis of the Code of Obligations associates handwritten-signature equivalence with a qualified electronic signature combined with a qualified timestamp, subject to the stated reservations. This HMAC mechanism does not meet that description.[^signature]

For electronic submissions within the scope of the federal administrative procedure rules, Article 6 of VeÜ-VwV provides a route for dispensing with a qualified signature when the person and transmission integrity are otherwise suitably assured; document-specific signature requirements remain relevant. The responsible authority must establish that its actual channel satisfies the applicable conditions. A technical feature name or an internal instruction alone does not establish this.[^procedure]

Federal records obligations address complete, reliable documentation and traceability. Articles 6, 7 and 13 of the GEVER Ordinance are relevant to recording business activity, dossier formation and logging. The module can supply records for that process; it neither constitutes GEVER nor sets a statutory retention period.[^records]

Record the service owner's decision, applicable provisions, accepted identity assurance, permitted actions and retention/transfer rules in the service's controlled documentation. Keep deployment-specific legal and operating instructions out of this generic public handbook.

## A complete case for later examination

A normal **xls**/CSV export is useful for handling messages, but contains working data and evidence summaries. It is not the complete evidential record. Arrange a protected export of the following materials through authorised operations staff:

| Retain | Purpose |
| --- | --- |
| Original `sender_evidence_json` envelope and relevant row association | Verify the protected submission and its form/account association. Preserve original bytes, encoding and types. |
| Working record and required version history | Explain later corrections, processing and delete-versions without rewriting the original. |
| Referenced original SAML archive row | Recover the exact response, source identifiers, archived attributes and both digest checks. |
| Identity-provider verification context | Retain the integration/release, trust metadata, relevant certificates, validation records and assurance mapping needed to explain the original authentication. A present-day validation attempt alone cannot reconstruct all historical conditions. |
| HMAC key history, managed separately | Permit controlled verification of older envelopes/events. Never include secrets in ordinary case emails or publish them with the case. |
| Mail events and relevant transport/receipt records | Reconcile expected destinations, attempt IDs, states and observed receipt. |
| Original attachments and separately verified hashes | Verify the actual file bytes. The core envelope protects attachment references, not the attached bytes. |
| Notice, acceptance text and form version/language | Explain the personal declaration and information presented under the controlled process. |
| Transfer manifest and custody/access records | Identify what was transferred, by whom, when and into which controlled dossier; demonstrate later retrieval. |

Use a manifest listing file paths, byte lengths, SHA-256 values, submission/archive references, extraction time and responsible operator. Preserve it in the approved records system with the case. A newly generated manifest must be tied to a trustworthy transfer or retained original; its hashes alone do not authenticate themselves. Keep a readable view alongside originals, clearly identified as a rendering.

Choose retention from the applicable records schedule and legal holds. Review readability, key availability, cryptographic suitability and restore procedures over that period. Do not assume today's certificate, secret, ZIP password, algorithm or application will remain available indefinitely. Preserve original evidence when migrating; document and validate each migration.

## Reproduce an examination

Work on a protected, authorised copy in an isolated environment. Record the source, extraction method, software version and hashes before examining it. Never test by changing a live case.

1. **Inventory the case.** Match the submission ID to the envelope, row, archive, attachments and mail events. Check the transfer manifest and identify missing material before interpreting results.
2. **Verify the envelope.** Use `u5EvidenceRead()` from the matching release with the protected active/historical keys. An unknown key or failed verification is an unresolved result, not permission to create a new seal.
3. **Check row association separately.** Compare the verified record's form/account with the correctly decoded original row, using the release's normalisation rules. Retain the original export as well as the comparison result.
4. **Recover the submitted fields.** Strictly decode the verified `head_b64` and `data_b64`. Compare the bytes with the working data using the same encoding/serialisation. Record differences instead of substituting the current view for the original.
5. **Check authentication.** Resolve the retained archive reference, check the Base64 and XML digests, response ID, issuer, authsource and email associations. Have the identity integration's examiner assess the original SAML signature and historical trust/validation material. The CMS's XML/digest checks alone are not that signature assessment.
6. **Check files and delivery.** Recalculate attachment hashes against the protected manifest. For each destination, verify event HMACs and reconcile the attempt with transport records and observed receipt. Do not interpret `accepted` as inbox delivery or reading.
7. **Document the conclusion.** State exactly which checks succeeded, which originals were compared, any gaps and the remaining assumptions. Preserve the examination report with the case.

### Copy-and-run check of one envelope

This small CLI example calls the **shipped verifier**; it does not connect to a database, load the site's private configuration, inspect SAML signatures or certify a whole case. Save the exact envelope string from the protected database export as `envelope.json`. Create a separately protected JSON key file containing `{"keys":["your actual retained key"]}`. Keys are exact strings of at least 32 bytes; do not trim, hex-decode or otherwise change their stored representation. Keep both files outside the webroot.

Save this as `check-envelope.php` in the examination workspace:

```php
<?php
if (PHP_SAPI !== 'cli' || $argc !== 4) {
    fwrite(STDERR, "Usage: php check-envelope.php MODULE KEY_FILE ENVELOPE\n");
    exit(2);
}
require $argv[1]; // trusted, matching-release form-evidence.inc.php

try {
    $keyFile = json_decode(file_get_contents($argv[2]), true, 32, JSON_THROW_ON_ERROR);
    $keys = $keyFile['keys'] ?? null;
    if (!is_array($keys) || !$keys) throw new RuntimeException('Missing keys.');
    foreach ($keys as $key) {
        if (!is_string($key) || strlen($key) < 32) {
            throw new RuntimeException('Invalid key file.');
        }
    }
    $GLOBALS['formSenderEvidenceSigningKey'] = array_shift($keys);
    $GLOBALS['formSenderEvidenceVerificationKeys'] = $keys;
    $envelope = file_get_contents($argv[3]);
    if ($envelope === false) throw new RuntimeException('Cannot read envelope.');
    $result = u5EvidenceRead($envelope);
    if ($result['status'] !== 'verified') throw new RuntimeException('Not verified.');
    foreach (array('head_b64', 'data_b64') as $field) {
        if (!is_string($result['record'][$field] ?? null)
            || base64_decode($result['record'][$field], true) === false) {
            throw new RuntimeException('Invalid snapshot encoding.');
        }
    }
    echo "PASS: envelope HMAC and snapshot Base64 encoding\n";
    echo "PENDING: row association, identity, content comparison, files, delivery and custody\n";
} catch (Throwable $error) {
    fwrite(STDERR, "FAIL: envelope check incomplete or unsuccessful\n");
    exit(1);
}
```

Run with paths to your examination copies, for example:

```sh
php check-envelope.php ./release/form-evidence.inc.php ./private/keys.json ./case/envelope.json
```

An unchanged envelope with a retained correct key should print `PASS` and the separate pending checks. A changed record or an unrelated key should exit with code 1. A record without an envelope cannot be given retrospective sender evidence. Never send a real envelope or HMAC key to a public validation website; the envelope can contain personal information and the secret permits creation of new valid HMACs.

### Worked example: an original and a corrected case

In this invented example, `alice@example.org` submits “Please close my account” using the required identity-checked login. She requests contact at `casework@example.net`. The protected record identifies the authenticated account and records `changed` for the contact comparison.

A staff member later changes the working text to “Please update my account”. The table may still show `verified`: the original evidence remains valid. The examiner decodes the verified original snapshot and finds the closure request, compares it with the current text and inspects the staff versions. The correction is distinguishable from the original submission. The different contact address did not change who authenticated.

| Controlled test on a copy | Expected finding | Permitted conclusion |
| --- | --- | --- |
| Original envelope and correct retained key | Envelope verifies | Its HMAC is consistent with that key; continue the identity and custody checks. |
| Working text edited, envelope untouched | HMAC still verifies; byte comparison differs | A valid original and a changed working version coexist. |
| One protected field changed without recalculating the HMAC | Verification fails | This envelope does not verify under the supplied keys; investigate. |
| Original key removed; unrelated key supplied | Verification fails | Verification material is missing or wrong; alteration is not established by this result alone. |
| Referenced SAML response missing | Envelope may verify, authentication examination incomplete | Do not claim the complete sender chain has been reproduced. |
| One delivery event removed | Other event HMACs may still verify | Event authenticity does not establish journal completeness. |
| Attachment replaced at the same path | Core envelope may still verify; manifest hash differs | The core does not protect the replacement file bytes. |

## Report the result in precise terms

A defensible report identifies its evidence and limits. For example:

> The retained envelope verified under the protected historical key. Its original field bytes were recovered and differed from the current working version as described in the staff history. The referenced authentication material and file manifest were retrieved and examined separately. The recorded mail hand-off was reconciled with the receiving mailbox. The attached examination record lists the tools, originals, checks and remaining limitations.

Use this wording only for checks actually completed. If the archive, keys, files or custody records are missing, record the gap. Legal validity, evidential weight, statutory signature requirements and an authority's or court's final assessment remain questions for the applicable procedure and the actual facts.

## Sources and validation boundary

- [NIST Secure Hash Standard](https://csrc.nist.gov/pubs/fips/180-4/upd1/final) explains digest-based change detection.
- [NIST HMAC specification](https://csrc.nist.gov/pubs/fips/198-1/final) explains authentication with a shared secret. Monitor the linked revision/transition notices when maintaining long-term cryptographic policy.
- The [technical reference](reference.md#source-and-verification) links the actual implementation and handler regression suite. Its synthetic tests do not certify a live identity provider, records repository or legal process.

On 29 November 2026, the CLI example passed PHP syntax validation and its expected `PASS`/`FAIL` output was checked with the shipped verifier from source `65dd831809fa864f46eb02cc4ad33de9f3e8e5e4`: original envelope, retained historical key, altered record, wrong key, invalid snapshot Base64 and absent envelope. These isolated checks used synthetic data and a WebAssembly PHP CLI; they did not contact an identity provider, database or mail transport.

[^signature]: [Code of Obligations, SR 220, Article 14](https://www.fedlex.admin.ch/eli/cc/27/317_321_377/de); [official guidance on selecting a signature](https://www.bit.admin.ch/de/auswahl-signatur).
[^procedure]: [VeÜ-VwV, SR 172.021.2, Article 6](https://www.fedlex.admin.ch/eli/cc/2010/408/de); [official administrative-procedure guidance](https://www.bit.admin.ch/de/verwaltungsverfahren). Apply the version and scope relevant to the actual service.
[^records]: [GEVER Ordinance, SR 172.010.441](https://www.fedlex.admin.ch/eli/cc/2019/253/de), particularly Articles 6, 7 and 13. The service's approved records schedule supplies the applicable retention rules.
