# Metadata-editor return URL verification

The SAML sign-in button must preserve the complete nested editor return URL.
Both login-save entry points restore the URL after input sanitisation before
applying the existing redirect checks. Resource names, types and other query
parameters survive both sign-in hops.

See the [12.10.5 release notes](release-12.10.5.md) for the correction,
reproduction, regression checks and update instructions.
