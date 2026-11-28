# Textarea fixture follow-up — 28 November 2026

## Scope and new hypothesis

The previous audit causally separated the recursive preview resource from the still unexplained one-off Ctrl+Z failure. Before repeating that investigation, inspect every maintained line for the same fixture: a correction confined to V17 could leave the same invalid preview target in V15/V16 and allow renderer fatals to pass silently.

The current release remains [v12.10.16](https://github.com/u5cms/u5cms/releases/tag/v12.10.16), direct tag and release target `0e704d9d78e80c1d82892966b2e7dd740cea5787`, predecessor v12.10.15 `94455fc63b63097eb40908dd1d2cafb4c4f5902c`. No application correction or new release is justified by this test-only follow-up.

## Fresh source and runtime evidence

V17 already received the three-file correction through PR #371, candidate `4d20d96c8baee150fd692cd157dabb7c291958d6`, merge `407df028e45f1e07613497fab4671a760f3ea373`. Its target is now a leaf, the actual PHP server log is checked for memory exhaustion, and bounded focus/key/input/composition events are retained on a future undo failure. Existing assertions and the 2-second undo deadline remain unchanged.

All five candidate workflows completed successfully: 46177616496, 46177616543, 46177616485, 46177616540 and push 46177605651. The three regression logs were freshly retrieved and read: PHP 8.3 job 141079775962, PHP 8.4 job 141079775742 and PHP 8.5 job 141079776009 each passed 163 real editor/browser/HTTP assertions and the new server-log check. These are freshly read CI results, not a newly executed local PHP test. Local PHP/MariaDB are unavailable in this workspace.

The same old fixture blob `ca5f7b0fe2a6a843865aa7deac7c3f484effea11` remains in V15 and V16. Their manifests explicitly enable the textarea browser feature. Main, V13 and V14 have no such fixture. Therefore only V15/V16 need the corresponding test change.

- [PR #381](https://github.com/u5cms/u5cms/pull/381): V15 candidate `cb560f555694428b5b7e9442dd789646e6a032e7`.
- [PR #383](https://github.com/u5cms/u5cms/pull/383): V16 candidate `03027902f0bc6b188bc8b774d3264691c37ec101`.

Each changes exactly the same three test files; no application, version, OIDC, rendering, design or runonce file is replaced. Both are intentionally unmerged pending branch-specific acceptance and regression contracts, including fix-branch push checks. Their ten workflows are queued at this checkpoint; **no new V15/V16 after-test is counted as passed**.

The additional before matrix [46179095653](https://github.com/u5cms/u5cms/actions/runs/46179095653), audit commit `1f9489b57f0a27db3f95cf7b02450b0b2a6f4c58`, pins old V15 `4d57e8b206c9cca790115b3554836af2311d5ddc` and V16 `239487093d14dada1e718c27361a895fedb259fa`. It retains the 64 MiB limit and actual editor/HTTP assertions with read-only history instrumentation. Both jobs are queued with no runner steps yet: **no baseline outcome exists yet**. One orchestration attempt failed before creating any workflow because an earlier in-memory variable was unavailable; it is not an executed test. The corrected committed workflow is the one linked here.

## Remote snapshot and current CI boundary

The six heads below differ from their corresponding accepted .16 application sources only in documentation/tests; exact changed-path comparison found no runtime path changes. That source comparison is not a green current-head CI result. Parallel handbook work has advanced these branches, so current push results must be read afresh after the queue clears.

| Line | Observed head | Current push runs and status |
| --- | --- | --- |
| main | `929aba440d62c44c1ba05ea1217166398bc46fa7` | 46178715962: queued |
| V13-more-Img-Formats | `ee07b7b2e5f3c81a1c3c217e59f1db7f5363826f` | 46178799611: in_progress; 46178799624: in_progress |
| V14-JS-CSS-HTML-Exports | `2e22d3237888a83fd348ee529147931cd0570859` | 46178874262: queued; 46178874254: queued |
| V15-Phrase-Search-and-OIDC | `e36259501ef131782ed39e1487cd90eed636a2ef` | 46178914041: queued; 46178914212: queued |
| V16-Default-Design | `e538b9f7c810b675c5e31b9a95b87162830c2aea` | 46178953258: queued; 46178953279: queued |
| V17-New-Responsive-Layouts | `13f72a06c7574e9d71108f3a664d450291be9cdf` | 46178988548: queued; 46178988478: queued |

The current PR inventory also contains parallel handbook work. Do not merge an untested correction merely to empty that list, or overwrite intervening documentation. Next action: read the two-source baseline and all current #381/#383 checks; resolve any failure, verify actual bases and exact heads, merge with an expected-head guard, then inspect the resulting V15/V16 push checks and all six maintained refs.

## Open findings and limits

The original V17 Ctrl+Z failure and historical Firefox popup failure remain causally open. Neither successful retries nor a corrected recursive test target establish their causes. Full site-specific Dossier acceptance remains separate and must preserve concurrent synthetic work. This follow-up changed no production or reference installation, sent no deployment message and gives no deployment approval.
