# Passive serial-mail frame and popup diagnostics — 29 November 2026

## Question and method

A previous diagnostic read response bodies and awaited frame snapshots after OK, which could alter the timing of an intermittent missing-info-link or popup timeout. This probe observes the actual shipped mail list, editor, confirmation and info links without those additional waits.

Observers record navigation, response status, context page creation, request failure and page errors into a bounded in-memory list. No response body is read and no additional frame/DOM evaluation is awaited before the critical link or popup operation. Existing pacing and native functional assertions are retained. Failure-only DOM capture runs after a failure, not before it. Event listeners and normal browser automation still have an observer cost; this is not an uninstrumented performance measurement.

Two paths are kept distinct: the current pathname/href checks followed by a context-page wait, and the original parent-page popup wait immediately after OK. The latter does not add the newer pathname/href waits before clicking info.

## Exact runtime evidence

- Current path: audit e59727bfb0e7125c59c4936f3236fe10526e099a, [run 46241141654](https://github.com/u5cms/u5cms/actions/runs/46241141654), 12 completed jobs.
- Original popup path: audit 344ac4fe21f4dbf5e1e7e082056edf95f30f263f, [run 46241206081](https://github.com/u5cms/u5cms/actions/runs/46241206081), four completed jobs.
- PHP 8.3/8.4, MariaDB 11.4, isolated HTTPS proxy and actual local SMTP capture. Firefox uses paced delivery; two Chromium direct-delivery controls are included.
- The real mailinglist response is delayed by 0 or 250 ms after OK in the selected coordinates. No synthetic response replaces the application response.

| Complete job log | Application commit | Browser | Popup path | Added list delay (ms) |
| --- | --- | --- | --- | --- |
| 141277973952 | `c93830b369d3817afab9b2013409e23c1343c5e5` | firefox | context-page | 250 |
| 141277974135 | `c93830b369d3817afab9b2013409e23c1343c5e5` | firefox | context-page | 0 |
| 141277974136 | `c93830b369d3817afab9b2013409e23c1343c5e5` | firefox | context-page | 0 |
| 141277974139 | `d09c87b8b2889f4c58eef9d0df4796c8bb7f8588` | firefox | context-page | 250 |
| 141277974164 | `d09c87b8b2889f4c58eef9d0df4796c8bb7f8588` | chromium | context-page | 0 |
| 141277974184 | `ccb84834847a4735498eba4a075318223fbebd06` | firefox | context-page | 0 |
| 141277974185 | `c93830b369d3817afab9b2013409e23c1343c5e5` | chromium | context-page | 0 |
| 141277974192 | `d09c87b8b2889f4c58eef9d0df4796c8bb7f8588` | firefox | context-page | 250 |
| 141277974203 | `d09c87b8b2889f4c58eef9d0df4796c8bb7f8588` | firefox | context-page | 0 |
| 141277974217 | `c93830b369d3817afab9b2013409e23c1343c5e5` | firefox | context-page | 250 |
| 141277974218 | `ccb84834847a4735498eba4a075318223fbebd06` | firefox | context-page | 250 |
| 141277974219 | `d09c87b8b2889f4c58eef9d0df4796c8bb7f8588` | firefox | context-page | 0 |
| 141278180578 | `ccb84834847a4735498eba4a075318223fbebd06` | firefox | legacy-parent | 250 |
| 141278180787 | `c93830b369d3817afab9b2013409e23c1343c5e5` | firefox | legacy-parent | 0 |
| 141278180885 | `ccb84834847a4735498eba4a075318223fbebd06` | firefox | legacy-parent | 0 |
| 141278180909 | `d09c87b8b2889f4c58eef9d0df4796c8bb7f8588` | firefox | legacy-parent | 0 |

All sixteen complete logs were fetched and analysed. **16 complete flows and 32 locally captured messages** passed the separate SMTP envelope, MIME recipient, subject and plain/HTML personalisation assertions. Current-path traces have the actual info href, a new context page, HTTP 200 from mailinfo.php and the expected participant content. Original-path waits also completed on the historical application and both current application lines. Every info response is observed at context scope, unlike the earlier page-only observer.

No popup timeout or missing href was reproduced. Both previously failed workflow attempts were reread as successful on attempt 2 before this probe; that metadata is distinct from a new runtime result. These successful coordinates do not establish the cause of the historical intermittent failures and do not justify a speculative application fix.

## Technical limits

Only the three exact application commits in the table were exercised; this is not a new full six-branch or origin/predecessor acceptance matrix. Each flow uses a fresh disposable installation and a new mail job with two recipients. Multiple jobs, concurrent workers, SMTP ambiguity and process loss are covered by separate contracts or remain outside this probe. Current-path checks retain their normal auto-waits; only the extra diagnostic waits have been removed. The original parent-popup mode is a separate probe, not evidence that the two historical failure points share one cause.

The fixture uses generic handbook examples and reserved example addresses. No installed service or external mail delivery is used. No application, schema, limit, timeout or release change follows from this result.
