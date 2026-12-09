# Examine a submission after form-data encryption

[Documentation home](../README.md) · [Authenticated messaging](../authenticated-messaging.md) · [Evidence for courts and audits](evidence.md)

## Summary

Use this procedure when a site encrypts stored form fields after submission and exports cases to a records system. The sender-evidence envelope comes from u5CMS. From 12.10.40 the optional [bundled evidence box](einrichten.md) supplies field encryption, the cumulative archive writer and its offline reader. Earlier releases use site integrations. Check the format and readers supplied by the installation before relying on an export.

**For** authorised case handlers, installation administrators and records officers. To examine a case, obtain the retained package from the receiving records system, its independently recorded digest, the matching offline reader and authorised access to the historical decryption and HMAC verification facilities.

## What each layer covers

| Layer | What to examine |
| --- | --- |
| Original submission | The envelope binds the original CMS field bytes to the authenticated account and an archived SAML response. The identity provider authenticated the login. The service sealed the later submission with an HMAC. A different contact address remains a declared delivery address. |
| Stored form fields | In the integration described here, a background job protects the submitted values, IP field, account field and any existing evidence envelope. It verifies the original envelope before sealing and preserves its exact bytes. The encrypted representation carries the references needed to select the archived login and mail events. |
| Scope and timing | Field encryption takes effect when the job processes an eligible row. A minimum age is an eligibility threshold. A stopped or delayed job extends the period during which the row is readable on the server. Status, notes and field headings have their own exposure. The field job does not encrypt earlier backups, sent mail, separate SAML records, the mail journal or uploaded files. |
| Records package | The cumulative writer can package encrypted rows, linked SAML originals, journal entries, form context, a reader and a manifest. Archive encryption also protects package members outside the encrypted form fields. Opening the outer archive and decrypting a form row are separate operations. |
| Independent custody | An originating digest, a reference assigned by the receiving records system and an independently retrieved copy allow an examiner to test continuity across the transfer. Apply the organisation's retention and access rules to all copies and the historical verification material. |

The reference integration uses a fresh AES-256-GCM data key per row and wraps it with RSA-OAEP. Authenticated field context includes the site, form, row identifier, stored time and field name. The background writer can encrypt with the public key. Authorised readers unlock decryption in the browser. The sender-evidence HMAC serves a different purpose and requires its own verification material. Keep access details and recovery information in the organisation's protected custody process.

## Read a case

1. Select the required period in the site's authorised reader. Search decrypted values there. The ordinary server-side search and CSV path operate on stored values. A locally exported readable CSV is a new plaintext copy.
2. Locate the submission ID in the original envelope. On an edited record the reader may display working values. For the submitted text, verify the recovered original envelope and decode its header and data. Follow the [byte-level examination](evidence.md).
3. Match the envelope to exactly one retained SAML response. Compare the archive digest with the retained Base64 representation and the XML digest with the decoded original bytes. A working display or a later sign-in cannot reconstruct a missing original.
4. Verify the HMAC on each mail event and reconcile the expected routes by submission ID, attempt ID and role. To establish arrival, match the received message with those references. In receipt-copy mode compare its retained body after accounting for the transport reference prefix. Check what the particular route is meant to contain in the [notification reference](reference.md#notification-roles).
5. Record the conclusion for each question separately. A historical row without an original envelope can still be decrypted and preserved. Its individual sender attribution remains unrecorded. A gap in the journal leaves that delivery unresolved.

## Rehearse recovery from the receiving system

Use an invented submission and repeat this exercise for each installation. Include one historical row without an envelope if the installation retains such rows.

| Check | Passing observation |
| --- | --- |
| Inventory and transfer | Reconcile expected submission IDs, archive references, journal attempts and file members against an independent source inventory. A cumulative package can contain earlier cases again. Account for them by ID and check for missing or duplicate entries. Record later journal events against the relevant package revision. |
| Retrieve | Obtain the package through the receiving system using its dossier or record reference. Compare the complete package digest with the value retained at dispatch. Check every member's length and digest against the manifest. An accepted mail transport or a local copy establishes an earlier step only. |
| Restore and verify | Open the retrieved package in an isolated environment. Decrypt the fields and recover the exact original envelope. Verify its HMAC and each mail event with separately held historical material. Check both SAML representations. Record an explicit failure if a referenced original or required event is missing, even if the reader renders the text. |
| Negative cases | With synthetic records, try an incorrect unlock value, an altered field and a row copied to another site or ID. Each must fail. Repeat the encryption pass on the same rows and check that their stored bytes and counts remain stable. |
| Attachments | If uploads were ever permitted, reconcile every expected original against the retrieved package. An archive writer that discovers upload references by reading plaintext fields can miss them once those fields are encrypted. Record an unresolved attachment individually. |
| Interrupted or late delivery | Reconcile an incomplete attempt with transport and receiving records before retrying. Verify later journal entries in a subsequent package. If a cumulative package exceeds the transport limit, keep the original, record the failed route and confirm receipt through the approved transfer route. |

Record the source and receiving references, scope, counts, verification outcomes and unresolved items in the restricted operations record. Keep actual submissions, configuration values, credentials and recovery clues out of public test reports, screenshots, filenames and examples.
