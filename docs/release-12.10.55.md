# u5CMS 12.10.55

When a SAML login or logout fails, the browser returns to the local home
page without displaying a technical report. The normal return destination
for a successful login or logout stays the same.

**Installation step for SAML sites** — install and register the
[service provider error handler](saml.md#return-to-the-site-after-a-saml-failure)
in each private SimpleSAMLphp configuration. The CMS update alone cannot
control errors on the separate assertion consumer endpoint. Confirm that
the home page is available without starting another login.

The change requires no database migration. Sites with no SAML integration
need no provider configuration.
