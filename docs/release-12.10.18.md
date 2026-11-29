# u5CMS 12.10.18

## Summary

The form-data backend now renders each selected record before preparing the next one. It retains the existing table, record order, repeated headers, filter highlighting, notes and status controls, sender-evidence columns and bulk selection.

Previously the endpoint retained the complete CSV representation, the buffered database result and several complete HTML copies at once. On PHP 8.4 with a 192 MiB memory limit, 832 synthetic legacy responses containing 68,183,954 bytes of stored CSV caused an out-of-memory error and an incomplete HTTP 200 response. The defect reproduces on v12.9.5, v12.10.16, v12.10.17 and all five maintained future lines.

## Verification

The disposable database/HTTP fixture checks complete output and every record marker under the same 192 MiB limit. Before/after checks compare the actual table bytes with the previous endpoint's successful 512 MiB output. They include an empty list, small and large selections, changing legacy field headers, empty and multilingual values, notes inputs/textareas, truncation, filters, duplicate values, links and optional sender-evidence columns. Existing backend, form, update and browser acceptance checks remain in place.

There is no schema or configuration migration and no increase in the application memory limit. The database query remains buffered; this change removes the complete-list formatting copies and does not promise unlimited list sizes. It does not constitute final acceptance of site-specific Dossier workflows.
