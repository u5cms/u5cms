# Serial-mail frame trace — 28 November 2026

## Hypotheses and bounded experiment

A .17 candidate acceptance failed while reading the `info` href after the list-frame pathname check, before the context popup wait. That observation point differs from the historical V17 Page.popup timeout. The existing successful retries do not prove either cause.

Three distinguishable hypotheses guide this experiment:

1. The list pathname is visible before a usable list document, or a subsequent navigation replaces it. Record frame navigations, response status, response-body info links, current DOM links and ready state.
2. The real link is present but popup attribution or its target fails. Keep the actual href, context page event, target URL and participant-content assertions; record the mail-info response.
3. A list response delayed relative to the editor's own list reload changes the outcome. Compare natural responses with a controlled 250 ms delay on actual mailinglist requests after the final OK. No fabricated response replaces the PHP result.

The disposable fixture uses actual PHP, MariaDB, HTTPS proxy, browser frames, real dispatched SMTP messages captured locally, and the existing multipage-survey/serial-mail assertions. No production host is contacted. It pins stable .17 `27d6f6ec02f2921a3a187de6c69cea8c874dcb06` and current V17 `4e1e0d326daea1bb55ad05a0eaf86b97434143a2`, Chromium/Firefox, 0/250 ms delay: eight planned coordinates, not pass counts until logs complete.

Application sources are archived from the pinned commits. Only the separate diagnostic test branch changes. Instrumentation itself can change scheduling: the after-OK diagnostic snapshot waits for already observed response-body reads and frame evaluations. A green trace therefore cannot exclude every original race or retrospectively explain a historical failure.

## Execution

Audit commit `b9d173d62d2477d96635bb33ec04cd1f722191ef`, [run 46189699643](https://github.com/u5cms/u5cms/actions/runs/46189699643). See the completed result section when available.

The first local JavaScript draft failed syntax checking because of an over-escaped diagnostic regular expression. It never ran in a browser. A subsequent local patch construction failed before writing. The corrected diagnostic passed Node's syntax check before commit. The first branch operation rejected a nonexistent ref; the recorded commit was then attached once with the branch-creation API. None of these setup failures is counted as a runtime pass.

## Limits

This diagnosis is narrower than the cumulative acceptance since v12.9.5 and does not retest all six applications. Their exact maintained heads and relevant push statuses are checked separately. Original Ctrl+Z and historical popup causes, site-specific Dossier completion and final deployment acceptance remain open. No application correction, version bump, deployment message or production/reference change is justified merely by adding diagnostics.

## First-run outcome and corrected orchestration

Run 46189699643 has four successful stable jobs and four failed V17 jobs. All eight completed the actual serial-mail/info-link and SMTP transport checks: two individual envelopes and correct recipient-specific bodies per coordinate. The four V17 whole-job failures must **not** be counted as passes: the subsequent unrelated stable documentation-content test called the legacy openshowblocks function, absent from V17's own search implementation.

The corrected orchestration copies V17's exact checked-in documentation-content.cjs from the pinned application archive before that final content check. No assertion in that branch-owned test is changed or removed. Only the four V17 coordinates run again, in [46189937514](https://github.com/u5cms/u5cms/actions/runs/46189937514), audit commit `249f37761236f2a502ab97d64a5d7ba0de916f6f`. The four stable coordinates are not repeated or double-counted.

Across the first eight mail traces, after OK the immediate snapshot can still show the completed mailsend document. The subsequent list response is HTTP 200, contains mailinfo.php?id=1, and the current DOM exposes that same visible href; the actual target URL and both participant strings pass the existing popup checks. Natural and delayed responses both succeeded for this mail-specific observation. This narrows these observed cases but does not reproduce or explain the historical failure. The mail-page response listener does not capture all popup-page responses; target URL/content assertions are the popup evidence. Proxy SSL EOF messages also occur in these successful mail paths and remain insufficient to explain the earlier missing link.

## Completed bounded result — 22:10 Europe/Zurich

All four corrected V17 jobs passed: 141118197475/141118197769 (Chromium), 141118197756/141118197797 (Firefox). Together with the four successful stable jobs 141117454816/141117454642/141117454787/141117454795 from the first run, this establishes eight distinct completed coordinates and 16 captured recipient-specific SMTP messages. The four first-run V17 whole-job failures remain failed, with their mail-only observations recorded separately; they are not four additional completed coordinates.

Every final mail trace reaches after-ok, info-href and info-open. The existing real-link, target-URL, participant, envelope and message-body assertions pass. No historical timeout was reproduced. These controlled traces are added evidence, not a causal closure or an unmodified-timing stress test.

Fresh final inventory: main and all five future heads unchanged from the 21:09 checkpoint, their eleven relevant maintained push runs completed/success, no open PRs. Latest remains v12.10.17. No release, maintained-branch merge or application change was made by this investigation. Site acceptance, original undo and historical timeout causes remain open; no deployment approval or mail was issued.
