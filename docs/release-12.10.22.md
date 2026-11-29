# u5CMS 12.10.22

Authenticated forms can explicitly choose `em2cu=copy` to send the native question/value copy and important information to the supplied contact address. The module reads delivery controls from the stored form, honours `thankssubject`, `thankstext`, `thanksgreetings`, `nt2cu` and `qv2bo`, and retains the assembled UTF-8 subject/body in the original HMAC-protected envelope. The normal `em2cu=on` receipt continues to contain references only.

Evidence mode now checks the stored form's enabled `_mandatory` controls for presence and non-empty values. Required selects must contain an offered, enabled option value. Omitting a required declaration or posting another value is rejected before storage, journal events and mail.

These changes apply only to `saml-archive-v1`. Ordinary form handling is unchanged. There is no new database structure or configuration migration; the existing evidence-mode setup remains required. The optional receipt object uses the existing envelope format and key verification. The contact address remains independently unverified, so enable full copies only for an approved process and test the exact native exclusions.

The handler regression adds copy, different-contact copy, uncertain transport, forged copy controls, omitted declaration, invalid declaration and omitted required-field scenarios. See the [setup](authenticated-messaging/setup.md#optional-native-form-copy-121022-or-later) and [evidence examination guide](authenticated-messaging/evidence.md).
