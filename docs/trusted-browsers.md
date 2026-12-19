<a id="vertrauenswürdige-browser-in-u5cms"></a>
<a id="configphp-anpassen"></a>
<a id="browser-registrieren"></a>
<a id="browser-widerrufen-oder-ersetzen"></a>
<a id="cloudbrowser-von-mehreren-personen"></a>
<a id="laufzeit-und-technische-voraussetzungen"></a>
<a id="manueller-rollout-nur-dieser-funktion"></a>

# Trusted Device

[Documentation home](README.md)

## Summary

A registered browser profile can resume an existing account's u5CMS login after its ordinary session ends. An administrator enables the feature for selected accounts and gives each an allowance. The account holder can then [register a profile](trusted-device/usage.md#register-a-browser) or revoke one they have lost.

**For** account holders and installation administrators. **Version** introduced in 12.9.5.10 and disabled by default. Use 12.10.3 or later for password-change recovery and direct form login with JavaScript disabled. For a feature-only deployment, follow the [12.10.4 installer guidance](trusted-device/configuration.md#deployment-reference).

For a separate PHP application from 12.10.50, see [Check identity in a separate PHP application](trusted-device/reference.md#check-identity-in-a-separate-php-application).

## Read by task

| Task | Guide |
| --- | --- |
| Learn through a two-profile exercise | [Practical walkthrough](trusted-device/walkthrough.md) |
| Enable the feature and allocate browser places | [Configuration](trusted-device/configuration.md) |
| Register, use, replace or revoke a browser | [Everyday use](trusted-device/usage.md) |
| Prepare a cloud browser and give an agent a task | [Working with an AI agent](trusted-device/agents.md) |
| Resolve a missing page, full quota or lost registration | [Troubleshooting](trusted-device/troubleshooting.md) |
| Understand cookies, database records and authentication hooks | [Technical reference](trusted-device/reference.md) |

## How it works

1. The installation administrator enables the feature for specific existing CMS accounts and sets a maximum number of browser profiles for each account.
2. The account holder signs in through the installation's normal authentication flow and registers the intended browser.
3. u5CMS places a secret cookie in that profile and records a verifier in the database.
4. On subsequent authenticated requests, u5CMS can restore the account's session credentials. The normal permission checks still apply.
5. An explicit CMS logout revokes the current browser's registration. A registration can also be revoked individually from the management page.

A resumed session uses the account’s current CMS permissions. With federated login, the identity provider manages its own session. A workflow that requires fresh authentication must obtain that evidence separately.

## Before you start

You need HTTPS, u5CMS session authentication, a permitted backend account and control of the intended browser profile. Trusted Device is unavailable with HTTP Basic authentication or when u5CMS OIDC is enabled. A cloud browser must retain the profile and its cookies for the registration to remain usable.

The browser is an access credential: anyone controlling that registered profile can act with the account's permissions. Use a profile controlled by the intended operator and grant only the permissions needed for the work.

The laboratory also identified and corrected a management-form origin failure in earlier source. Its [walkthrough](trusted-device/walkthrough.md#observed-results) records the correction. Compare the actual installed source as well as its version label when using an older package.
