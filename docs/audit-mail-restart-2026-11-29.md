# Serial-mail close and resume audit — 29 November 2026

## Hypotheses and contract

A saved paced mail job should survive closing its mail tab before the first delivery or after exactly one acknowledged delivery. Reopening it through the actual backend mail link must retain the job and cursor. Replaying the already confirmed dispatch URL must not create another queue or send again.

This is a new lifecycle check, not a repeat of the historical popup-event diagnostic. It uses the delivered form-data backend, mail selection, editor, confirmation, mail information page and cron endpoint. Synthetic participants and a loopback SMTP peer are used; outbound browser requests are restricted to the disposable site.

## Exact execution

Audit commit `47270af2b91c2b281ca5fd697b056716c620ecd9`, [run 46214251619](https://github.com/u5cms/u5cms/actions/runs/46214251619), PHP 8.4 and disposable MariaDB, Chromium and Firefox. Each source has both before-first and after-first cases in both browsers. All eight complete job logs were retrieved and read.

| Exact application commit | Job | Completed restart flows |
| --- | --- | --- |
| `b3e0eadd19586203d0204e4a28b6cee5e0f43fbb` | 141194594395 | 4 |
| `928e7a71f353290910d3acefb0fe04281c4d6e9c` | 141194594558 | 4 |
| `602ad34144d07dbecf46f9fa3bb4ce4de128443d` | 141194594608 | 4 |
| `27d6f6ec02f2921a3a187de6c69cea8c874dcb06` | 141194594614 | 4 |
| `9d366253417822c279692767b89dcf1ff0388c5c` | 141194594632 | 4 |
| `d8f5c939e1a4c086563c2ded281abee2d2e07375` | 141194594680 | 4 |
| `ade0955d414e01d9db74ac03f532f425afb388e2` | 141194594688 | 4 |
| `43cbf468e472c356106f96a9e41320dc0449ca09` | 141194594745 | 4 |

The origin is the resolved v12.9.5 commit; the second stable comparison is direct predecessor v12.10.17; the remaining sources are published v12.10.18 and the actual V13–V17 maintained heads. Shared current handbook page examples and test helpers are copied into the isolated test installation; application runtime files remain the exact target archive. The database factory executes from the lab, not from an older or branch-specific target.

## Results

**32 complete restart flows**, 32 blocked confirmed-request replays and **64 actual captured SMTP messages**. SMTP oracles independently parse envelope recipients and personalised subject, plain and HTML bodies, confirming two different recipients exactly once per fresh job. Closing the mail tab preserves the 0- or 1-message count. Reopening uses the actual backend row's mail link and the delivered serial-mail link. The UI shows the job as sent rather than offering another send link. The old dispatch URL returns the native already-started guard, with no additional delivery.

A separate native database read after each flow confirms exactly one mail job and one queue, the same job ID, tested/sent state, both recorded recipient addresses, and `numa=2, nextmail=2, done=1`. Additional cron calls after completion report nothing to send.

The first run [46214027104](https://github.com/u5cms/u5cms/actions/runs/46214027104), commit `bde1daa8bf4ea74f3564e590e1d74eac7b5bf2f6`, failed on fixture assumptions: the factory was loaded from incompatible target application code, and the harness searched for formdata.php despite its real redirect to formdata_h.php/formdata_n.php. Those runs are not counted as passing restart flows. Only these harness errors were corrected; delivery, no-duplicate and database invariants were retained.

## Boundaries

Closing is after acknowledged queuing or an acknowledged cron response, not a process crash or SMTP/network interruption between acceptance and cursor persistence. This is one job, one sending identity, two synthetic recipients and sequential eligible cron calls. Browser context/login survives; this is tab close and reopen, not a whole-browser restart. Multi-job scheduling and concurrent cron workers are not established by this matrix. Current mail templates use the English synthetic handbook examples; this is not new multilingual-mail or site-specific Dossier acceptance.

Local TLS proxy SSL-EOF diagnostics may occur after client response cancellation; they do not establish a cause for the historical Firefox popup or missing-info-link timeouts. The final info popup here is opened from a freshly reopened list, which is a different path from clicking OK after dispatch. The historical popup, later missing-info-link and V17 Undo causes remain open.

No application change, PR or new release is required by these results. The stable release remains v12.10.18. No reference/production site, deployment mail or rollout was touched. Cumulative future-line and site-level final acceptance remain pending.
