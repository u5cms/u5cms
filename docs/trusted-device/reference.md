# Trusted Device: technical reference

[Documentation home](../README.md) · [Trusted Device](../trusted-browsers.md)

## Summary

This reference maps the credential, database, authentication hooks and verification suites. Use the configuration or everyday-use guide for the shortest operational procedure.

**For** developers and installation maintainers. **Version** 12.10.51. **Scope** implementation and verification.

## Credential and scope

The cookie name starts with `__Host-u5td-` and includes an installation identifier. It has `Secure`, `HttpOnly`, `SameSite=Strict`, path `/` and no parent-domain scope. A value contains a random 128-bit selector and a random 256-bit validator. The database stores the selector and a SHA-256 verifier of the validator, rather than the reusable validator itself.

After a successful registration or validation, installations with a non-empty database password also send a host-only, session-only receipt with the same Secure, HttpOnly and Strict attributes. Its HMAC binds the installation, normalised account and complete trusted cookie. During a registration-table read error it can establish that an explicitly selected account matches a previously validated cookie. The receipt grants no access, and every resumption still requires the normal database checks.

The installation identifier is derived from the installation's configured mail and database connection settings. Changing those settings can invalidate the association with existing cookies and records. A matching username on another installation does not share this registration.

The server requests the last representable expiry (31 December 9999 on 64-bit PHP, or the 32-bit timestamp limit on older platforms). Browsers can shorten this. [Chromium limits persistent cookies to 400 days](https://developer.chrome.com/blog/cookie-max-age-expires). A browser may delete a cookie earlier. Clearing site data or replacing a profile still removes the credential.

After 24 hours, the next successful CMS resumption requests the full lifetime again. Simultaneous requests compete for one renewal, using the same credential. If headers have already been sent, the next eligible request can retry. A timestamp records a server action. It cannot establish whether a browser retained a cookie. There is no separate fixed server expiry. A revoked registration stays revoked regardless of the browser expiry.

## Check identity in a separate PHP application

**For application developers from 12.10.50.** Use this check inside a separate PHP entry point under the same installation. For an application in a directory one level below the CMS root, before any output:

```php
require_once dirname(__DIR__) . '/trusted-request.inc.php';
$identity = u5TrustedRequestIdentity();
if ($identity === null) {
    http_response_code(403);
    exit;
}
// Apply the application's own permissions for this identity and operation here.
```

The return value is the normalised account name or `null`. Call the function again before a sensitive operation. Treat the result as valid only for this request. Never send it to the browser as proof. Keep the application's own authorisation, request forgery protection and network restrictions in place.

The function reads the installation's own `config.php` in local scope, uses a separate mysqli connection with mysqlnd and consults the same registration and account checks as the CMS. Use a standard, silent configuration and a correctly configured HTTPS virtual host. If a canonical origin is configured, its authority must match the request. The check requires session authentication, an enabled registration and an eligible account. It denies an ordinary session alone, OIDC mode, a different selected account, invalid credentials and unavailable data. It neither starts a CMS session nor renews, registers or revokes a browser. Use the ordinary CMS for those actions. It has no HTTP endpoint.

Test in isolation with a registered profile, a new request after a session ends, and a second request after revocation. Expect the account for the first two and `null` for the last. See [troubleshooting](troubleshooting.md) if a profile appears to be missing.

## Database

`u5trusteddevices` records the installation, normalised username, numbered place, selector, validator verifier, account-credential fingerprint, creation time, last-use time and revocation time. The primary key is `(installation_id, username, slot)`; the selector is unique within the installation.

The table is created on registration. The former one-browser schema is migrated by adding `slot` and adjusting the primary key, preserving old tokens as place 1. Concurrent registrations use database uniqueness and conditional updates to avoid exceeding the allowance or replacing an active profile.

Resumption checks the token verifier, allowance, place, account existence and stored credential fingerprint. A deliberate account change takes precedence over a previous profile registration. Registration and revocation forms use account-bound CSRF protection and origin checks.

## Source map

| File | Responsibility |
| --- | --- |
| [`trusteddevice.inc.php`](../../trusteddevice.inc.php) | Configuration, cookies, database records, registration, resumption, revocation and form protection. |
| [`trusted-request.inc.php`](../../trusted-request.inc.php) | Read-only identity check for a separate PHP entry point. |
| [`revision-check.inc.php`](../../revision-check.inc.php) | [Check a recorded page revision](../revision-check.md) with separate authorisation for the current page and history. |
| [`template-revision-check.inc.php`](../../template-revision-check.inc.php) | [Check the shared HTML template](../template-revision-check.md) with separate template and history permissions. |
| [`u5admin/trusteddevice.php`](../../u5admin/trusteddevice.php) | Account-specific registration list and management forms. |
| [`u5admin/usercheck.inc.php`](../../u5admin/usercheck.inc.php) | Backend authentication hook followed by ordinary account checks. |
| [`login.inc.php`](../../login.inc.php) | Frontend authentication hook followed by ordinary access checks. |
| [`logout.php`](../../logout.php) | Revocation of the current profile during CMS logout. |
| [`config.php.sample`](../../config.php.sample) | Disabled defaults and example settings. |

## Verification reference

The repository's existing suites cover policy and form protection in `tests/trusted-device-regression.php`, real SQL, concurrency and account switching in `tests/trusted-device-database-regression.php`, and repeatable rollout behaviour in `tests/trusted-device-rollout-regression.php`.

Run them only in an appropriate disposable test environment with their documented dependencies. Their existence is not evidence that a particular production installation has been tested. The [release notes](../release-12.9.5.10.md) record the original acceptance scope; [12.9.5.12](https://github.com/u5cms/u5cms/blob/v12.9.5.12/docs/release-12.9.5.12.md) records the account-switching correction.
