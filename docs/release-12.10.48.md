# u5CMS 12.10.48

A temporary failure to read the trusted-browser register can occur while an ordinary account session is active. u5CMS now retains the existing trusted cookie for a later retry when a session-only receipt matches both the account and that exact cookie. The failed request cannot resume through Trusted Device. The next attempt checks the registration, allowance and account credential again.

The management page confirms a new registration on a separate browser request. If the profile fails to return the cookie, the page tells the operator to check the profile and host. A lost cookie still requires an authenticated operator to revoke the obsolete place and register the intended browser.

Existing registrations acquire the receipt on their next successful validation. Installations with an empty database password retain the earlier conservative behaviour during a registration read failure. No schema or configuration change is required. Restore the previous application files to roll back.
