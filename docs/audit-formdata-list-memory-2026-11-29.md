# Form-data list memory diagnosis — 29 November 2026

## Reproduced defect

Audit commit `fd602c11d5fbf0ee65af99ced6c7989b21b146ec`, [run 46199908327](https://github.com/u5cms/u5cms/actions/runs/46199908327), uses the actual authenticated `u5admin/formdata2.php`, PHP 8.4 and disposable MariaDB databases. All eight complete job logs were read. Each source receives 32, 320 and 832 synthetic legacy rows under 192 MiB and 512 MiB limits.

The eight sources are origin `9d366253417822c279692767b89dcf1ff0388c5c`, predecessor .16 `0e704d9d78e80c1d82892966b2e7dd740cea5787`, released .17 `27d6f6ec02f2921a3a187de6c69cea8c874dcb06`, V13 `ee07b7b2e5f3c81a1c3c217e59f1db7f5363826f`, V14 `2e22d3237888a83fd348ee529147931cd0570859`, V15 `56b3af4cda24c872b07f787f2f7e603610076a7b`, V16 `6de5a6866e1663695c01b6495881d6d075654f77` and V17 `4e1e0d326daea1bb55ad05a0eaf86b97434143a2`.

**48 actual HTTP probes: 40 complete responses and eight reproduced failures.** Every 832-row / 192 MiB case returns HTTP 200 but only 4,143 response bytes, no row markers and no closing HTML, with a PHP memory fatal during aggregate CSV construction (origin line 169; maintained sources line 177). Stored CSV totals 68,183,954 bytes. Each corresponding 512 MiB control returns all 832 row markers and complete HTML. Green diagnostic job status means the measurements completed; it does not turn these eight negative results into passes. No production or reference site was exercised.

## Candidate and initial stable checks

The candidate renders one record through the existing conversion and highlighting logic at a time, retaining a single table and the existing selection. It neither changes schema/configuration nor raises the application limit. Buffered SQL and very large individual records remain limits.

[Run 46200465039](https://github.com/u5cms/u5cms/actions/runs/46200465039), candidate `82b9c06c8b9a242e78e9389b0bd488d55364121e`: 16 before/after probes, including the expected original failure; all eight candidate responses complete. Eight actual table byte comparisons cover 0/32/320/832 rows at both limits against the original successful 512 MiB output.

[Run 46200629273](https://github.com/u5cms/u5cms/actions/runs/46200629273), candidate `8d5b4ae7d801ee0c30035295ef0c159d59a70b63`: 48 before/after probes, including one expected original failure; all 24 candidate responses complete. Eight size/limit table comparisons and **16** varied table comparisons pass. The varied product is notes input/textarea × truncation on/off × filter empty/Gen × evidence off/saml-archive-v1. Its initial summary mistakenly printed 32; the executable product is 16. Values include changing legacy headers, empty fields, multilingual text, apostrophes, entities, links, duplicate authors/emails and line breaks.

## Integration remains pending

Draft PRs #384–389 carry the repair for stable and V13–V17. Future versions and runonce files are retained. The first normal acceptance at stable head `9cc06f702d4ac441d41a075f9891fd2c7e9d9142`, run 46201189658, failed both PHP jobs because the new fixture counted repeated URL-title/text marker occurrences as distinct records (30 occurrences for 24 rows). This is a fixture counting error; those runs are not passes. The fixture now counts distinct record IDs; complete HTML and no-memory-fatal assertions remain. Stable corrected head: `da0026201c35b147bac93f193ad10337bd6060cf`.

Final current-head CI, five future-line runtime checks, merge-head push CI and release verification are outstanding at this checkpoint. No merge or public .18 release has occurred. Site-specific Dossier acceptance and previously documented intermittent browser causes remain open. This receipt is not deployment approval.

## Stable normal acceptance checkpoint

Run [46204207312](https://github.com/u5cms/u5cms/actions/runs/46204207312) at corrected head `da0026201c35b147bac93f193ad10337bd6060cf` now completes successfully in both PHP 8.3 and 8.4, including all 20 new HTTP probes and the existing server/browser acceptance. Both 832-row / 192 MiB requests complete, with a measured PHP peak of 75,497,472 bytes. These are PR checks, not merge-head push checks.

Independent six-line own-predecessor byte-parity matrix [46204850775](https://github.com/u5cms/u5cms/actions/runs/46204850775), audit commit `e221ae63b9376c9493d1b412ac458cce6bdfc3ab`, is queued at this checkpoint. Future-line current-head checks remain pending. No merge, release or deployment approval is claimed.
