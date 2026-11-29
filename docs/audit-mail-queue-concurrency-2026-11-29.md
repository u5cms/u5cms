# Mail queue concurrency audit — 29 November 2026

## Result

**The reproduced overlapping-worker defect is repaired and accepted on stable and all five maintained future lines. Overall site and deployment acceptance remains open.** 12.10.19 is published and independently verified below.

## Publication verified

[v12.10.19](https://github.com/u5cms/u5cms/releases/tag/v12.10.19), release ID **462052802**, was published at **2026-11-29 03:48:41 UTC** (04:48:41 Europe/Zurich). The visible GitHub page and subsequent release API/direct tag ref confirm Latest, `draft=false`, `prerelease=false`, and the immutable tag points directly to stable `9a262cf7d8df54d01c1ae9592cfe58fccb5dc52e`. The target was `main`, freshly checked at that exact source immediately before publication. The direct predecessor is now 12.10.18 `ade0955d414e01d9db74ac03f532f425afb388e2`.

The six refs and their relevant workflow states were reread after publication; all remain as recorded below and successful, with zero open PRs. The release description links the complete functional and actual-head CI receipt at `ac4e19ac3bb6d88af79230bff0244a337746dad6`.

The optional API-workflow publication preparation stopped before creating its commit/branch, so no publisher workflow ran. Publication was completed through the ordinary authenticated GitHub release interface. No extra release or tag was created by that unused preparation.

## Hypothesis and actual baseline

Two cron workers can read the same cursor before either SMTP acknowledgement, dispatch the same recipient, then both write the same next cursor. Sequential tab-close/restart/replay checks do not cover this overlap.

[Baseline 46218809133](https://github.com/u5cms/u5cms/actions/runs/46218809133), audit `494c44eb88d40f1d2b0cf89ef2b1e729a176fe84`, ran the actual `mailingcron.php` → `u5admin/mailsend.php` chain on origin `9d366253417822c279692767b89dcf1ff0388c5c`, 12.10.17 `27d6f6ec02f2921a3a187de6c69cea8c874dcb06`, 12.10.18 and the five maintained future sources below. All eight full logs were fetched and analysed.

Each job uses a disposable MariaDB database, two separate PHP HTTP-server processes, distinct worker PID response headers and a local threaded SMTP receiver. An external barrier holds the first message before its SMTP 250 acknowledgement while the second worker invokes the real cron endpoint. No productive or reference installation is involved and no mail leaves the isolated receiver.

Eight sequential controls delivered two correctly personalised messages. **All eight overlap cases reproduced duplicate delivery**: second SMTP DATA arrived before the first acknowledgement; the first recipient appeared twice, the database cursor then remained `nextmail=1, done=0`, and the next eligible cron sent the second recipient. Three actual SMTP messages were accepted for two recipients, although final database progress was `numa=2, nextmail=2, done=1`. Diagnostic workflow success means that observation completed; these eight negative application cases are not passes. This is an inherited defect, not a regression newly introduced by 12.10.18.

| Line | Before repair | Reviewed repair | PR |
| --- | --- | --- | --- |
| main | `ade0955d414e01d9db74ac03f532f425afb388e2` | `ba66fdec301a905edb55070202dd83f028ca05b1` | #390 |
| V13-more-Img-Formats | `602ad34144d07dbecf46f9fa3bb4ce4de128443d` | `34c66bfa9364414855ab09913a614c8e7da9ab40` | #391 |
| V14-JS-CSS-HTML-Exports | `b3e0eadd19586203d0204e4a28b6cee5e0f43fbb` | `8a927dcfb7e5abca967aa3bdcce54f05ca134173` | #392 |
| V15-Phrase-Search-and-OIDC | `43cbf468e472c356106f96a9e41320dc0449ca09` | `4151e9100be214e8395d66293a67fcca17e78b3e` | #393 |
| V16-Default-Design | `d8f5c939e1a4c086563c2ded281abee2d2e07375` | `fa00b4510e68eb22381abff8b29c7ffca1dd5b4d` | #394 |
| V17-New-Responsive-Layouts | `928e7a71f353290910d3acefb0fe04281c4d6e9c` | `effef3e2ca923df0150dac0c7b3015e78ad31fc0` | #395 |

## Minimal repair and independent counter-test

A non-waiting, database-specific advisory lock now encloses the cron queue read, SMTP dispatch and progress update. A competing cron returns `Mail queue busy; try again later.` without sending or advancing the queue. Shutdown releases the lock, including early returns. Direct mail and editing do not acquire this lock. There is no schema, configuration or execution-limit change.

The application change is an ASCII-only 19-line insertion. Original legacy bytes were reconstructed and Git-blob-verified before editing. Stable/V13/V14 mail-handler blobs change `6d38d0c6966dcf4199d9dd6149ab81d41216f63e` → `28542590f61ad0d128b54b53b3cbafe8e45be158`; V15–V17 retain their own surrounding implementation, `99d485ebb91dce8c11f9a9a93da7666c2168d368` → `f07f2c135d0363054840cfecf85a701b6332315d`.

[Independent six-candidate acceptance 46219839889](https://github.com/u5cms/u5cms/actions/runs/46219839889), audit `82a85cc7bcdd05f86c503500125002d7801a9acc`, passed on all six exact reviewed sources. Full logs 141211861578/141211861795/141211861774/141211861801/141211861815/141211861746 were read. Six sequential controls and six overlapping/resumption flows require distinct workers, the busy competitor, no second SMTP DATA before acknowledgement, correctly personalised subjects and plain/HTML bodies, exactly the two final recipients and the final cursor. Minimum-wait and completed-queue early returns are followed by successful immediate lock reuse.

## Integration and actual remote acceptance

All 28 final PR/fixbranch workflows passed. Twelve PHP 8.3/8.4 acceptance logs and fifteen future PHP 8.3/8.4/8.5 regression logs were fetched and analysed before merging. A fresh preflight checked unchanged bases, heads, complete diffs, parallel PRs and releases. PRs #390–395 were marked ready and merged with expected-head SHA checks. Each actual merge tree equals its reviewed candidate tree.

| Line | Actual merge head | Successful push workflows |
| --- | --- | --- |
| main | `9a262cf7d8df54d01c1ae9592cfe58fccb5dc52e` | [46220709018](https://github.com/u5cms/u5cms/actions/runs/46220709018) |
| V13-more-Img-Formats | `96e45f4cc051305a3c63349ce6aaef311654bcb0` | [46220736939](https://github.com/u5cms/u5cms/actions/runs/46220736939) / [46220736941](https://github.com/u5cms/u5cms/actions/runs/46220736941) |
| V14-JS-CSS-HTML-Exports | `d6d0d5fdd9785518f9979f2517fb21905ff041de` | [46220763494](https://github.com/u5cms/u5cms/actions/runs/46220763494) / [46220763506](https://github.com/u5cms/u5cms/actions/runs/46220763506) |
| V15-Phrase-Search-and-OIDC | `d84e34bf6c06a6751555d695bb65bbe5df3f7a1a` | [46220790922](https://github.com/u5cms/u5cms/actions/runs/46220790922) / [46220791016](https://github.com/u5cms/u5cms/actions/runs/46220791016) |
| V16-Default-Design | `983bf430831c2e4c18586bbd282d92e654ca812e` | [46220826560](https://github.com/u5cms/u5cms/actions/runs/46220826560) / [46220826540](https://github.com/u5cms/u5cms/actions/runs/46220826540) |
| V17-New-Responsive-Layouts | `7412d22deea0b02bdc740026836bff63a035f887` | [46220856959](https://github.com/u5cms/u5cms/actions/runs/46220856959) / [46220856956](https://github.com/u5cms/u5cms/actions/runs/46220856956) |

All eleven actual-head push workflows completed successfully on attempt 1. All twelve actual PHP 8.3/8.4 acceptance logs and fifteen actual future-regression logs were fetched and analysed. Every acceptance job passed the new two-worker HTTP/SMTP contract, alongside the existing server, update/runonce, CSS/editorial, form, prefill, MF/MFS, CSV/backup and Chromium/Firefox paths. Future workflows passed their declared upload, code migration/export, OIDC/search/editor and design/responsive contracts as applicable. These PR/push repetitions recheck the same functional contract and are not additional coverage coordinates. The new mail concurrency fixture runs on PHP 8.3/8.4; the PHP 8.5 feature regression is a separate check.

The five future versions remain 13.0.0–17.0.0. Their own mail handling and runonce remain intact. Runonce blobs are unchanged: stable/V13 `f3b8ce6e5571b599d1c667160b53a56f1b7f252f`; V14 `43c416349aeee6aea5a1d5ac12eecb648b5cfb55`; V15–V17 `8e2bdff8c26bd9d690b0d1d58c3f7437d4794c98`. Stable index/logout/README/branch guide/release notes carry 12.10.19. After the last merge, all six refs and eleven current push workflows were reread and the open PR list was empty.

## Reproduction and evidence limits

The self-contained `tests/mail-queue-concurrency-regression.py` is integrated into normal acceptance. Use disposable MariaDB credentials through the existing `U5CMS_TEST_*` fixture variables. It starts its own PHP workers and local SMTP receiver. The pinned baseline audit retains its diagnostic fixture and workflow; the after-matrix pins each repaired application archive independently.

An orchestration mistake also triggered redundant baseline run 46219839828 when the after-matrix was pushed. It completed but is not new coverage. Commit `3b412e96a5bb955c4bd9ebe2157d59a9e8303ad3` separated the triggers. An attempted browser cancellation timed out and is not claimed as a successful cancellation. No application assertion, limit or timeout was weakened.

This proof covers one paced queue, two synthetic recipients, Basic-authenticated independent workers, sequential controls and deterministic overlap before SMTP acknowledgement. It does not make SMTP and database progress transactional: process death between SMTP acceptance and progress recording, ambiguous SMTP acknowledgements, multiple simultaneous jobs and other batch-size settings remain separate limits. No exactly-once guarantee is made for those failure modes. The new concurrency matrix has no browser interaction; the ordinary browser paths are distinct existing acceptance checks.

Concrete Dossier site acceptance, the cumulative future-branch final review and the three historical intermittent browser causes remain open. Current green runs do not explain those causes. No reference/production deployment or deployment mail was performed by this audit.
