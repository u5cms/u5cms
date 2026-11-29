# Multiple queued mail jobs and partial batches — 29 November 2026

## Result and hypothesis

Sixteen completed queue drains passed on eight exact application sources in [run 46227604557](https://github.com/u5cms/u5cms/actions/runs/46227604557), audit commit `4bf4b1746927b463ee5918437274e495c482221f`. All eight complete job logs were retrieved and analysed. No application change or new release is required by the normal creation contract tested here.

The new 12.10.19 advisory lock covers a whole database. Earlier evidence covered one paced job with two recipients. This follow-up asks whether several pending jobs, a legitimate empty selection and partial final batches could starve later jobs, skip recipients, corrupt progress or defeat serialisation.

| Exact application source | Complete job log |
| --- | --- |
| `d84e34bf6c06a6751555d695bb65bbe5df3f7a1a` | 141236053299 |
| `96e45f4cc051305a3c63349ce6aaef311654bcb0` | 141236053488 |
| `9a262cf7d8df54d01c1ae9592cfe58fccb5dc52e` | 141236053527 |
| `ade0955d414e01d9db74ac03f532f425afb388e2` | 141236053545 |
| `7412d22deea0b02bdc740026836bff63a035f887` | 141236053561 |
| `983bf430831c2e4c18586bbd282d92e654ca812e` | 141236053590 |
| `9d366253417822c279692767b89dcf1ff0388c5c` | 141236053617 |
| `d6d0d5fdd9785518f9979f2517fb21905ff041de` | 141236053658 |

The historical origin is 9d366253417822c279692767b89dcf1ff0388c5c; direct predecessor 12.10.18 is ade0955d414e01d9db74ac03f532f425afb388e2. The other six sources are unchanged stable 12.10.19 and maintained V13–V17 heads.

## Actual runtime coverage

Disposable PHP 8.4/MariaDB 11.4 sites execute the shipped mailingcron.php → u5admin/mailsend.php path through HTTP. Every coordinate starts with three pending jobs containing 0, 3 and 7 recipients. Batch sizes 2 and 4 exercise a batch smaller than a job, a batch larger than a job and a partial final batch. There are 16 complete drains, 48 completed queue rows and **160 captured local SMTP messages** in the final matrix. These totals exclude all failed setup/oracle runs.

On all six corrected sources, both batch coordinates additionally overlap two independent PHP workers at an external SMTP barrier before the first DATA acknowledgement: **12 overlaps**. The losing request returns Busy without a second DATA before release. Origin and direct predecessor run the new multijob/batch contract sequentially; their already demonstrated concurrency defect is not rerun or counted again here.

Each accepted message's MIME To, personalised subject, plain body and HTML body match its unique recipient and job. Complete recipient sets contain no duplicates or omissions. Intermediate cursors are monotonic and equal the captured per-job message counts; final cursors equal numa and all three jobs are done. Stored mailsentto recipient lists agree with the capture, including an empty audit for the empty job. Calls from both workers after completion send nothing and leave the selected state unchanged. PHP fatal/parse errors are rejected.

## Failed fixtures retained and explained

Initial run 46227413480 at 8d26b70bb78723860ea1feeb1eb66fbd6442b537 failed on all eight jobs: the new Python oracle called split on an unsent job's NULL mailsentto. Run 46227512476 at 258735d86d9a39bb1b5ad10d72f4491e6afd78f5 then exposed that the direct SQL seed had also omitted audit fields for non-empty jobs. CONCAT(NULL,...) leaves the imported NULL audit unchanged. These 16 failed jobs are **not passes**.

Fresh source checks of mailnew.php on origin, predecessor and current stable show that normal native creation explicitly initialises mailsentto and mailsentts to empty strings. The final seed follows that actual creation contract. No application file, sending invariant, cursor assertion, memory limit or timeout was weakened. NULL audit fields introduced through a different import/creation route remain a separate compatibility boundary: the earlier observed NULL-audit loss is not claimed repaired or proven reachable through the native UI. This matrix does not certify such imported rows.

## Limits and current state

Jobs/recipients are seeded as synthetic database records; creation, editing and queuing browser UI are not re-certified here. The new evidence is an HTTP/SMTP/database test, not a browser test. Minimum inter-call wait is explicitly zero; the existing pacing test is separate. SMTP envelope commands are acknowledged locally, but no new independent envelope-address oracle is claimed. There are no external deliveries, CC/BCC, SMTP failures, process death after acceptance, ambiguous acknowledgements, cross-database contention, changing selections or unconstrained throughput claims. Only the first non-empty batch is deliberately overlapped; later transitions are driven sequentially.

All six maintained heads remain unchanged, their eleven relevant push runs are green and the open PR inventory is empty. Latest remains 12.10.19. No reference/production installation or maintained branch was changed. Cumulative future-line final review, concrete Dossier acceptance and historical browser causes remain open. No deployment approval or deployment message follows from this focus.
