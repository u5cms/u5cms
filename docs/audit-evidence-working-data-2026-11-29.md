# Working form data and retained evidence

## Contract under test

The [evidence handbook](https://github.com/u5cms/u5cms/blob/6d135ff3944d50e5dae2c34e074bbbdb94529c5d/docs/authenticated-messaging/evidence.md) distinguishes the protected original snapshot from the working record. A `verified` summary verifies the original envelope and its form/account association; it does not assert that editable working data still equals that original.

This experiment follows that distinction through the shipped save, table and CSV handlers. It is a validation of the documented behaviour, not a proposed change to the meaning of the status.

## Executed experiment

[Run 46270738026](https://github.com/u5cms/u5cms/actions/runs/46270738026) at audit commit `d833409abf55045b5819c3b7f374dc19cbafea0c` completed successfully on its first attempt. All seven complete job logs were retrieved and evaluated.

The fixture calls the unmodified `formsave.php`, `u5admin/formdata2.php` and `u5admin/formdata2csv.php` using PHP CLI and connection-private MariaDB 11.4 tables. SAML session/archive input, rendering helpers, access wrappers and the mail transport are fixture dependencies. There is no live identity provider, browser or HTTP request to the application.

Each source executes two payload seeds, ASCII and French Windows-1252 text, with six separate cases:

1. The original working record is unchanged.
2. The working message is replaced by a distinct marker.
3. Its working field label is replaced.
4. Its working data is emptied.
5. Processing notes change.
6. The record status changes to 3.

The initial database header/data bytes must equal the strictly decoded snapshot bytes. Working changes are then deliberately applied by isolated SQL; the experiment does not exercise the staff editing UI or establish which UI actions permit each mutation.

Each case executes both actual output handlers. The CSV and HTML output must contain the verified summary; replacement message/label/notes markers must appear in the applicable cases. Separate snapshot comparisons must detect the message, empty-data and label differences. The original envelope string must remain identical, and a hash of the complete selected working row before and after the output handlers must remain identical. One submission row and six original journal events must remain.

## Exact sources and results

| Source | Exact revision | Completed cases |
| --- | --- | --- |
| 12.10.21 | `65dd831809fa864f46eb02cc4ad33de9f3e8e5e4` | 12 |
| 12.10.22 | `6d135ff3944d50e5dae2c34e074bbbdb94529c5d` | 12 |
| V13 | `7f6f4f5d7430f07af76e10070fef551675f80ec2` | 12 |
| V14 | `d7370e47cfdbb76a99af2d1b03ff95b488c63780` | 12 |
| V15 | `f40d0217f0357fdcbf2f6123b8e02257de308f7d` | 12 |
| V16 | `99623346bc6116b5c59545b98fbc1bc3a8366aca` | 12 |
| V17 | `31ea5436ad372fa612d18a632f17e24b587670ec` | 12 |

All **84 complete cases** passed: seven sources × two seeds × six working states. There were 84 actual CSV-handler outputs and 84 actual HTML-table outputs. No failed or aborted first run was counted, and no unchanged retry was used.

The pending question is therefore classified as the documented separation of original evidence and working data. The table summary alone is not a current-content integrity assertion. To examine the submitted content, recover the protected original snapshot and compare it with the working record and any relevant history.

## Limits and reproduction

The audit branch contains `tests/audit-evidence-payload.py` and `.github/workflows/evidence-payload-audit.yml`. The workflow extracts unchanged applications from exact Git revisions. The origin release is not executed in this feature-specific experiment.

This proves the specified native handler outputs with isolated dependencies. It does not test a complete web login, editor permissions, staff version creation, attachments, arbitrary encodings, external mail or a complete records examination. It does not independently revalidate the original identity-provider signature or claim that every current working byte is HMAC-protected.

No application, schema, updater, version or release change is produced.

The preliminary run 46270509313 also completed, but its HTML status oracle used a substring which could also match `unverified`. Before drawing the final conclusion, that assertion was strengthened to require the independent `verified` token. The entire seven-source matrix was then executed at the final audit commit above. The preliminary 84 cases are not added to the final functional coverage count. No application, expected status, limit or timeout changed.
