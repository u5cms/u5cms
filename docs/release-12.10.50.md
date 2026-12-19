# u5CMS 12.10.50

A trusted browser now requests the longest supported cookie lifetime on registration and eligible daily renewals. The browser sets its own upper limit. An ordinary CMS request that has already sent its headers leaves renewal due for the next request. Existing registrations keep their credentials.

The protected browser list distinguishes a request without a cookie from a confirmed revocation or a failed read. After a cross-site sign-in, check again from the same site before removing a registration.

A separate PHP application under the same installation can [check a trusted identity](trusted-device/reference.md#check-identity-in-a-separate-php-application) without first loading the CMS. The check returns a normalised account name or null. Each application must apply its own permissions.

No schema migration or automatic registration is required. Keep local configuration and customisations. Before reverting the application files, disable consumers of the new include or ensure they deny access if it is unavailable.
