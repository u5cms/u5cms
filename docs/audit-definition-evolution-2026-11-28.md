# Existing answers after definition evolution — 28 November 2026

## Hypotheses and test contract

The form renderer and personal/shared loaders map existing answers by stored field names. A new optional field, reordered controls or translated selection labels could nevertheless shift values, fill an intentionally empty old field from a fresh default, lose an option code, or allow an already open old form to overwrite a later edit. Separate save/export tests do not establish that combined contract.

The synthetic form is actually rendered by the archived application's [fo]/[fi]/[mf]/[mfs] paths. Its legacy answer has a mandatory title, empty optional field and state code open. The definition is then reordered, an empty optional field is added, a later option is added and labels are translated into French while value codes remain open/done/later. Updating the definition alone must leave formdata unchanged.

Through the actual formsave action, a newly loaded French form saves an accented title, apostrophe/ampersand value and later code. The already open old form subsequently attempts a stale write; the active rows must remain unchanged. A fresh German view verifies the field values, an unsaved edit is discarded, a French reopen verifies them again, and the real active CSV endpoint must contain the saved values and neither stale nor discarded text.

## Exact execution and result

[Run 46194419445](https://github.com/u5cms/u5cms/actions/runs/46194419445), audit commit `5172c25eccb829ed7a864bdfb1df7279a185b7f0`. PHP 8.4, disposable MariaDB and actual Chromium/Firefox. All eight full job logs were retrieved; each records four successful coordinates. **32 completed flows**, 32 accepted save POSTs, 32 stale POSTs leaving data unchanged, 32 discarded edits and 32 active CSV comparisons. Each ends with one active and one historical row. No fixture runtime failure or application repair was required.

| Source | Exact commit |
| --- | --- |
| v12.9.5 resolved origin | `9d366253417822c279692767b89dcf1ff0388c5c` |
| Direct predecessor v12.10.16 | `0e704d9d78e80c1d82892966b2e7dd740cea5787` |
| main | `27d6f6ec02f2921a3a187de6c69cea8c874dcb06` |
| V13-more-Img-Formats | `ee07b7b2e5f3c81a1c3c217e59f1db7f5363826f` |
| V14-JS-CSS-HTML-Exports | `2e22d3237888a83fd348ee529147931cd0570859` |
| V15-Phrase-Search-and-OIDC | `56b3af4cda24c872b07f787f2f7e603610076a7b` |
| V16-Default-Design | `6de5a6866e1663695c01b6495881d6d075654f77` |
| V17-New-Responsive-Layouts | `4e1e0d326daea1bb55ad05a0eaf86b97434143a2` |

## Boundaries

The old answer is deliberately seeded through the legacy row representation; its initial creation is not a browser submission. Definition changes use isolated SQL to alter the synthetic resource, not a Dossier composer UI. One authenticated account, conflict policy all, sequential writes with more than one second between opening and the accepted write. This is not another same-second or parallel test and does not alter the allowed same-identity behaviour under policy foreign. History presence/count is checked here, not a new byte-for-byte history-payload proof. The CSV checks saved values; the independent browser reloads establish field mapping. The custom Dossier QID/composer/upload chain remains a separate open acceptance item.

All six maintained remote heads were checked again after the test: unchanged, eleven relevant push workflows completed/success, no open PRs. Latest remains v12.10.17. Only a separate synthetic audit branch was created; no maintained application source, version, production/reference data, deployment message or release changed. Historical intermittent browser causes remain open.
