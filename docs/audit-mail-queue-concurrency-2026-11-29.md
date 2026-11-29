# Mail queue concurrency audit — 29 November 2026

## Reproduced inherited defect

Hypothesis: two cron workers can read the same cursor before either SMTP acknowledgement, dispatch the same recipient, then both write the same next cursor. The normal sequential restart/replay checks do not cover this overlap.

[Baseline run 46218809133](https://github.com/u5cms/u5cms/actions/runs/46218809133), audit commit `494c44eb88d40f1d2b0cf89ef2b1e729a176fe84`, executed the actual `mailingcron.php` → `u5admin/mailsend.php` chain on origin `9d366253417822c279692767b89dcf1ff0388c5c`, direct predecessor 12.10.17 `27d6f6ec02f2921a3a187de6c69cea8c874dcb06` and the six maintained source tips below. All eight full logs were read.

Each job uses a disposable MariaDB database, two genuinely independent PHP HTTP-server processes, distinct worker PID headers and a local threaded SMTP server. An external barrier holds the first message before its SMTP 250 acknowledgement while the second worker invokes the same actual cron endpoint. No productive or reference installation is involved, and no message leaves the isolated SMTP fixture.

Eight sequential controls delivered the two personalised recipients correctly. **All eight overlapping-worker cases reproduced duplicate delivery**: the second SMTP DATA arrived before the first acknowledgement; the first recipient was delivered twice, database cursor remained `nextmail=1, done=0`, and the next eligible cron delivered the second recipient. Three actual messages were therefore accepted for two recipients, although final database progress was `numa=2, nextmail=2, done=1`. Diagnostic jobs are green because they completed their observations; these eight negative cases are not application passes.

## Repair candidates — independent after-matrix complete; merge acceptance pending

A non-waiting advisory lock specific to the selected database now surrounds cron queue read, SMTP dispatch and progress update. A competing request returns a busy response without dispatching. Shutdown releases the lock, including early returns. Ordinary mail editing and direct delivery are unchanged. There is no schema or configuration change. Exact original legacy blobs were reconstructed and hash-verified before the ASCII-only insertion. V15–V17 retain their own implementation around it.

| Line | Published source | Draft candidate | PR |
| --- | --- | --- | --- |
| main | `ade0955d414e01d9db74ac03f532f425afb388e2` | `ba66fdec301a905edb55070202dd83f028ca05b1` | #390 |
| V13-more-Img-Formats | `602ad34144d07dbecf46f9fa3bb4ce4de128443d` | `34c66bfa9364414855ab09913a614c8e7da9ab40` | #391 |
| V14-JS-CSS-HTML-Exports | `b3e0eadd19586203d0204e4a28b6cee5e0f43fbb` | `8a927dcfb7e5abca967aa3bdcce54f05ca134173` | #392 |
| V15-Phrase-Search-and-OIDC | `43cbf468e472c356106f96a9e41320dc0449ca09` | `4151e9100be214e8395d66293a67fcca17e78b3e` | #393 |
| V16-Default-Design | `d8f5c939e1a4c086563c2ded281abee2d2e07375` | `fa00b4510e68eb22381abff8b29c7ffca1dd5b4d` | #394 |
| V17-New-Responsive-Layouts | `928e7a71f353290910d3acefb0fe04281c4d6e9c` | `effef3e2ca923df0150dac0c7b3015e78ad31fc0` | #395 |

A self-contained regression test is integrated into PHP 8.3/8.4 acceptance. It requires separate workers, the competing busy response, no second SMTP DATA before acknowledgement, two correctly personalised final recipients, the final cursor and lock reuse after waiting/completed-queue early returns. [Independent six-candidate run 46219839889](https://github.com/u5cms/u5cms/actions/runs/46219839889), audit `82a85cc7bcdd05f86c503500125002d7801a9acc`, completed successfully on all six exact candidates. All six full logs (141211861578/141211861795/141211861774/141211861801/141211861815/141211861746) were read: distinct workers, no second SMTP DATA before acknowledgement, a busy competing worker, correct personalisation and final two-recipient cursor state, plus waiting/completed-queue release controls. This is six sequential controls and six concurrent/resumption flows. The same fixture's PR and later push executions are rechecks of this contract, not extra functional coverage. Stable metadata prepares 12.10.19, but no tag, draft release or public release 19 exists.

An orchestration mistake left the old baseline workflow enabled when the after-matrix commit was pushed, queuing redundant baseline run 46219839828. It is not additional coverage and must not be counted as such. Commit `3b412e96a5bb955c4bd9ebe2157d59a9e8303ad3` separates completed baseline and after-matrix triggers for subsequent writes; no application or test invariant was weakened.

## Limits and open acceptance

This lock addresses overlapping workers. It does not make SMTP and database progress transactional and does not establish exactly-once delivery after a worker dies between SMTP acceptance and progress update, or after an ambiguous network acknowledgement. Current coverage uses one queued job and two synthetic recipients. Full candidate CI, actual merge-head CI and release verification remain required. Historical browser findings, concrete Dossier site acceptance and the cumulative future-branch final review remain open.
