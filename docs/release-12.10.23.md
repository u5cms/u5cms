# u5CMS 12.10.23

An authenticated form now marks empty required fields, unavailable selections and invalid contact email addresses in the open form. Focus moves to the first visible invalid field. Visitors can correct their entries and submit again. A required control whose name contains Windows-1252 characters is matched using the same encoding as the submission.

The server continues to check required values against the stored form, and verifies the archived sender identity before accepting an entry. A rejected input produces no stored entry, mail journal event or email. An expired session or unverifiable sender still stops submission.

Install the maintenance update over the existing installation. No database migration or configuration change is required.
