# Native caption metadata: omitted search keys — 29 November 2026

## Reproduced problem and repair scope

Normal Chromium and Firefox submissions of the shipped meta.php and metai.php caption forms erase pre-existing search keys on stable 12.10.19 and direct predecessor 12.10.18. The forms omit key_1–key_5; the stable handler nevertheless writes trim of missing POST values to the active row and its new history entry. The first eight actual failing browser coordinates are recorded in [diagnostic run 46232031844](https://github.com/u5cms/u5cms/actions/runs/46232031844), audit 08d34e974c084cc622a0bee7ad21621434164059. A successful diagnostic job is not a passing preservation case.

The origin runtime is now also confirmed. Initial job 141249742868 was cancelled after PHP setup failed to start several system binaries because libpcre2-8.so.0 was missing. Its complete cancellation log was read before a targeted retry. Retry job 141253546222 completed all four native browser coordinates on origin 9d366253417822c279692767b89dcf1ff0388c5c and reproduced the same key loss. Together the diagnostic matrix contains 32 actual flows: **12 negative preservation cases** on origin, .18 and .19, and **20 unchanged future controls**. The cancelled setup is not an application result or a pass; unchanged matrix jobs were not recounted after the retry.

The minimal stable candidate changes optional keys/access fields only if explicitly posted. History copies unposted database columns directly, retaining their original bytes and SQL NULL. Caption trimming, conflict handling and permitted explicit empty values remain supported. Media access is derived from referring pages; an unreferenced media row is not a sufficient access-preservation oracle. No schema/configuration change or runonce change is made.

## Independent strict after-matrix

[Run 46232671214](https://github.com/u5cms/u5cms/actions/runs/46232671214), audit f0799b10768c72d408068fe60995865af5f9b066, completed all six jobs. Every full log was fetched and analysed. It pins stable runtime candidate cbd725e37bd7e7722d91e052d6a6b2847c990199 and five unchanged maintained future heads.

| Exact application source | Full job log | Result |
| --- | --- | --- |
| `d6d0d5fdd9785518f9979f2517fb21905ff041de` | 141251733301 | success |
| `983bf430831c2e4c18586bbd282d92e654ca812e` | 141251733487 | success |
| `d84e34bf6c06a6751555d695bb65bbe5df3f7a1a` | 141251733555 | success |
| `7412d22deea0b02bdc740026836bff63a035f887` | 141251733557 | success |
| `96e45f4cc051305a3c63349ce6aaef311654bcb0` | 141251733558 | success |
| `cbd725e37bd7e7722d91e052d6a6b2847c990199` | 141251733577 | success |

There are **24 completed browser flows**: six exact sources × Chromium/Firefox × the two native caption forms. Each flow saves multilingual captions, independently reopens them, accepts a newer caption, refuses a stale editor without changing the complete active resource row, and permits an explicitly posted empty search key/empty caption. A protected referring page supplies a meaningful media-access contract. Empty and NULL legacy key values are included. Both active keys and their history representations are checked.

V13–V17 already use conditional-field writers. Their active unposted fields remain unchanged; their existing history helper normalises NULL to an empty string. That existing branch contract is checked explicitly rather than replacing their writer with stable code. The history-helper blobs are unchanged from each line's .18 head: V13 82385316f5ae4a0f5344b4e9cafd8266ee7f6be9; V14 41bd94aef59cf128b3c7b0bf60a59df927b6bf1b; V15–V17 cb18845283766b86e7cca0544b84672d7cee8cca.

## Failed attempts and boundaries

The first HTTP/parser attempt, run 46231814976 at f53559e52ca7f30cfeddf16faaaf8cd2cdb140bf, stopped at incomplete browser-dependent transport/legacy JSON decoding and is not counted as passing. Subsequent candidate matrices 46232336525 and 46232458454 failed because the fixture treated an unreferenced media row as an authoritative access policy and required stable's exact NULL-history representation from different future helpers. All twelve failed jobs remain failed; assertions on active field preservation were retained. The final model adds the actual protected referring page and explicitly tests each unchanged branch's history representation, with the strict active-row invariant intact.

The stable edit was reconstructed in Windows-1252 only after matching original Git blob a0f3664f154f4165cd39c9df5a4f5bfad6a70739. Corrected metadata blob: 2eabb27f41466b9733deb1410ee88bf59d215ef1. No legacy-byte normalisation was accepted silently.

This is a disposable PHP 8.4/MariaDB/browser fixture, not a reference or production installation. It proves stored keys/history and browser values, not a complete live search-index rebuild, direct Apache download access or every caption/editor combination. Baseline response-event counts are asynchronous diagnostics and are not claimed as exact POST totals. No production/reference data or mail was changed.

## Integrated repair and actual push acceptance

PR [396](https://github.com/u5cms/u5cms/pull/396) was merged with its reviewed head locked to d5725cffbc6f27832b0ee7898d6353dec5506cdd. Actual main merge: **d09c87b8b2889f4c58eef9d0df4796c8bb7f8588**, tree 4b1f9661acdf81394869af33d6a428d16821bc41, exactly the reviewed candidate tree and the tested PR merge tree.

All final PR workflows completed successfully: evolution 46232903503 (logs 141252465774/141252465848), backend SAML 46232903492 (141252465875/141252466138) and PHP 8.3/8.4 acceptance 46232903505 (141252531020/141252531214). Full logs were fetched and analysed.

Actual main **push run [46233528205](https://github.com/u5cms/u5cms/actions/runs/46233528205)** completed successfully on its first attempt. Both complete logs **141254406525 / 141254406750** were fetched and analysed. PHP 8.3 and 8.4 each passed the four native caption coordinates on the actual merge SHA, including stored/history keys, stale-edit rejection and explicit empty values. Existing server, update/runonce, CSS, MF/MFS, CSV/backup, mail, search/index/Rename and Chromium/Firefox acceptance contracts also completed successfully. The same caption fixture in matrix, PR and push is a countercheck of one contract, not additional semantic coverage.

| Maintained line | Verified remote head | Latest relevant successful push runs |
| --- | --- | --- |
| main | d09c87b8b2889f4c58eef9d0df4796c8bb7f8588 | 46233528205 |
| V13-more-Img-Formats | 96e45f4cc051305a3c63349ce6aaef311654bcb0 | 46220736939 / 46220736941 |
| V14-JS-CSS-HTML-Exports | d6d0d5fdd9785518f9979f2517fb21905ff041de | 46220763494 / 46220763506 |
| V15-Phrase-Search-and-OIDC | d84e34bf6c06a6751555d695bb65bbe5df3f7a1a | 46220790922 / 46220791016 |
| V16-Default-Design | 983bf430831c2e4c18586bbd282d92e654ca812e | 46220826560 / 46220826540 |
| V17-New-Responsive-Layouts | 7412d22deea0b02bdc740026836bff63a035f887 | 46220856959 / 46220856956 |

All eleven relevant current push runs were freshly checked as completed/success, attempt 1. Reading the ten unchanged future statuses is not a new runtime run. No open PRs remained. Future versions 13.0.0–17.0.0 and all six branch-specific runonce blobs remain unchanged; their existing conditional writers and the strict matrix concretely establish equivalence for this correction, without another backport.

Stable source versions are prepared as 12.10.20. This receipt records the integrated, accepted release source; publication and the exact tag are verified separately. There is no general deployment approval: actual Dossier acceptance, cumulative future final review and the three historical intermittent browser causes remain open.
