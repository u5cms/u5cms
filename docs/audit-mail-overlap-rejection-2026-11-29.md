# Explicit SMTP rejection while a second cron worker overlaps

## Hypothesis and method

The queue-wide advisory lock and the cron-only stop on transport failure were previously checked separately. This test combines them: could an explicit SMTP rejection release or bypass the lock too early, let another worker send across the failed position, or leave the cursor unsuitable for a subsequent request?

[Run 46255179733](https://github.com/u5cms/u5cms/actions/runs/46255179733), test commit `c6eecdbcda35f45ae09c1605f3850c4dbb774a70`, uses PHP 8.4, MariaDB 11.4, two independent PHP HTTP servers and a loopback SMTP server. No application file is changed. The SMTP server holds an explicit 451 response at RCPT or after DATA. While the first worker waits at that barrier, the second request must return the queue-busy response. Complete selected queue/audit snapshots and captured messages must remain unchanged during that request. Actual process IDs establish independent workers. After releasing the rejection response, recovery requests alternate between the workers.

There are 12 complete sequences per source: batch sizes 2/4, RCPT/DATA rejection and each of three recipient positions. For the third recipient with batch 2, an ordinary initial call first delivers the preceding batch. Envelope recipient, MIME recipient, subject and both plain/HTML personalisation are checked separately. After every completed recovery request, accepted recipients must equal the exact prefix indicated by the database cursor. The final audit list must match the SMTP captures. A completed-queue replay must send nothing and preserve the database snapshot.

## Results

All eight complete job logs were retrieved and reviewed; the matrix completed on its first attempt. Of 96 completed sequences, **90 meet the functional contract and six reproduce the known 12.10.20 cursor defect**. Negative cases are not passes. The eight sources produce 288 locally accepted messages in total.

| Source | Exact application | Completed | Correct | Negative |
| --- | --- | --- | --- | --- |
| 12.10.20 control | `d09c87b8b2889f4c58eef9d0df4796c8bb7f8588` |12|6|6|
| Direct predecessor 12.10.21 | `65dd831809fa864f46eb02cc4ad33de9f3e8e5e4` |12|12|0|
| main | `6d135ff3944d50e5dae2c34e074bbbdb94529c5d` |12|12|0|
| V13-more-Img-Formats | `7f6f4f5d7430f07af76e10070fef551675f80ec2` |12|12|0|
| V14-JS-CSS-HTML-Exports | `d7370e47cfdbb76a99af2d1b03ff95b488c63780` |12|12|0|
| V15-Phrase-Search-and-OIDC | `f40d0217f0357fdcbf2f6123b8e02257de308f7d` |12|12|0|
| V16-Default-Design | `99623346bc6116b5c59545b98fbc1bc3a8366aca` |12|12|0|
| V17-New-Responsive-Layouts | `31ea5436ad372fa612d18a632f17e24b587670ec` |12|12|0|

The seven corrected sources complete **84 successful sequences with 252 locally accepted messages**. All 96 deliberately overlapping requests, including the old-source controls, return busy without changing the captured messages or selected database state. The old 12.10.20 source therefore demonstrates that a working concurrency lock alone does not repair its separate rejection/cursor defect. The six negative controls are batch 2/first recipient and batch 4/first or second recipient, at both rejection phases. No new current-source failure is observed.

Job logs: 141322065687, 141322065881, 141322065908, 141322065923, 141322065941, 141322065943, 141322065950 and 141322065968.

## Current-source CI context

The current release is 12.10.22. Its optional native receipt-copy and required-control validation changes are intentional additions. All five maintained future sources contain the same evidence-module source, retain versions 13.0.0–17.0.0 and leave their existing updater sources unchanged. The current sources' eleven actual push workflows complete successfully; all 27 full job logs were retrieved and reviewed. Each PHP 8.3/8.4 acceptance job includes the native-copy, forged-control and missing/invalid-required-value checks plus all 21 existing SMTP failure/recovery scenarios. Each future PHP 8.3/8.4/8.5 feature job completes both declared groups. These existing checks are cross-check evidence, not additional scenarios in this new matrix.

| Line | Current source | Actual successful push workflows |
| --- | --- | --- |
| main | `6d135ff3944d50e5dae2c34e074bbbdb94529c5d` | 46253013600 |
| V13-more-Img-Formats | `7f6f4f5d7430f07af76e10070fef551675f80ec2` | 46254340343 / 46254340383 |
| V14-JS-CSS-HTML-Exports | `d7370e47cfdbb76a99af2d1b03ff95b488c63780` | 46254348779 / 46254348698 |
| V15-Phrase-Search-and-OIDC | `f40d0217f0357fdcbf2f6123b8e02257de308f7d` | 46253805092 / 46253805096 |
| V16-Default-Design | `99623346bc6116b5c59545b98fbc1bc3a8366aca` | 46254222283 / 46254222287 |
| V17-New-Responsive-Layouts | `31ea5436ad372fa612d18a632f17e24b587670ec` | 46254233696 / 46254234028 |

## Reproduction and limits

The pinned workflow and `tests/mail-overlap-rejection.py` contain the complete fixture. Run the workflow on an isolated MariaDB installation with the existing database fixture dependencies; each job extracts the exact application revision before invoking the test. The test creates and removes its own database and uses only loopback HTTP/SMTP. There is no external delivery.

This is server-side combination coverage, not new browser interaction or a fresh origin-tag run. Earlier origin-tag and single-worker rejection results remain separate evidence. The matrix covers one queue/job, three ordinary ASCII recipients, no pacing delay, one known rejection and a targeted overlapping request. It does not establish recovery from an ambiguous SMTP acknowledgement, process death after acceptance but before recording progress, repeated permanent rejection, international recipient failure, unrelated providers or arbitrary production load. It also does not independently exercise the newly introduced receipt-copy UI.
