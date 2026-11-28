# u5CMS 12.10.17

## Summary

When `formdataRqHIADRI` requires a higher administrator, changing form-data status, saving notes or reviewer assignments, and bulk status changes now check that permission before writing. Previously an ordinary backend account could call these handlers directly even when the form-data interface was restricted. The three affected handlers were unchanged between v12.9.5 and v12.10.16.

The existing higher-administrator check is used. Higher administrators retain these operations. A deployment that explicitly sets `formdataRqHIADRI='no'` still permits its ordinary backend accounts to perform them. Anonymous requests remain subject to backend authentication, and bulk changes retain their existing CSRF check.

## Verification

A disposable HTTP test reproduces an unauthorised status mutation on unchanged v12.10.16 before checking the corrected application. Its 62 cases cover Basic and session authentication; higher administrators, ordinary accounts and anonymous requests; enabled, disabled and absent configuration; individual status, assignment and bulk changes; invalid bulk CSRF tokens; and preservation of unrelated record fields.

The maintained V13–V17 lines already include the corresponding conditional checks. This stable maintenance correction does not replace their branch-specific implementations.

## Updating

Use the complete runtime update, including the existing `formdata-prefill.inc.php` helper and `r/runonce.php`, and preserve site configuration and resources through the normal update procedure. No new database column or configuration setting is introduced.

Site-specific Dossier acceptance remains separate from the isolated runtime checks. The optional mobile script configuration and custom database components are outside this correction.
