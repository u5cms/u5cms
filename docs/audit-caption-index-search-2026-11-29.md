# Native captions, index rebuilds and visible search — 29 November 2026

## Hypothesis and additional contract

The previous caption audit ended at stored metadata and reopened editors. This audit follows the actual caption-save → named index → full rebuild → search chain. A saved caption could disappear during index rendering, empty language fields could fail to fall back, or indexing could mutate metadata/history.

The shipped meta.php/metai.php forms, meta2.php handler, indexer.php and rendered _search page are used unchanged in a disposable PHP 8.4/MariaDB 11.4 fixture. The documented excludedobjecttypesinsearchresults setting is explicitly empty in this fixture: the sample configuration excludes albums by default. This is an opt-in media-search contract, not a proposed default change.

## Executed evidence

[Run 46236326837](https://github.com/u5cms/u5cms/actions/runs/46236326837), audit commit **6dba56cec0bdd58c98b7df260b49ee3f5a05c1e4**. All eight jobs completed successfully. All eight complete logs were fetched and analysed.

| Exact application source | Job log |
| --- | --- |
| `9d366253417822c279692767b89dcf1ff0388c5c` | 141263058817 |
| `983bf430831c2e4c18586bbd282d92e654ca812e` | 141263059032 |
| `9a262cf7d8df54d01c1ae9592cfe58fccb5dc52e` | 141263059043 |
| `7412d22deea0b02bdc740026836bff63a035f887` | 141263059054 |
| `96e45f4cc051305a3c63349ce6aaef311654bcb0` | 141263059059 |
| `d09c87b8b2889f4c58eef9d0df4796c8bb7f8588` | 141263059063 |
| `d6d0d5fdd9785518f9979f2517fb21905ff041de` | 141263059065 |
| `d84e34bf6c06a6751555d695bb65bbe5df3f7a1a` | 141263059089 |

**32 complete save/index/search flows**: eight application sources × Chromium/Firefox native saves × two caption forms. Each stores a unique ASCII search token alongside accents, an ampersand, CJK and emoji, with the other caption languages empty. The named index response succeeds, its first-language index contains the new token and excludes the obsolete caption token, and the visible German search page links to the expected media item.

Then **eight full rebuilds**, one per application, complete: one HTTP request on the origin, seven on each of the seven later sources (50 full-rebuild requests in total). The disposable progress checkpoint's rest timestamp is advanced between batches, without changing application code. Completion watermark advances and no progress file remains.

After each rebuild, all four saved items are found through the real search page in DE/FR/IT/RM/EN using Chromium: **160 rendered search views**, in addition to the 32 named-index search views. Each of five stored index fields contains its correct unique token. The 24 selected stored resource columns (name/type/deleted/access plus five sets of key/title/description/content) and every complete selected history row remain unchanged by indexing.

This does not reclassify the previously reproduced caption key loss on origin/.19 as passing. Metadata snapshots here are taken **after** saving; this audit proves that subsequent indexing does not change that post-save state. The .20 repair and its separate pre-save/post-save tests remain the evidence for that defect.

## Failed setup attempts

Runs 46236142884 (697ad983de9dbd7ea4138b984761f5f32c930ea2) and 46236212609 (eed0496d7c91e282c0fc3b3c606d269bf857ac24) each failed all eight jobs before completing the pipeline. All sixteen logs were fetched. The test's history query incorrectly assumed resources_log had an id column. The actual schema was reread: it has no such column. The final fixture compares sorted complete history rows instead. No application schema or invariant was weakened.

The media-search opt-in was added between those attempts after reading the actual sample configuration. Both attempts stopped at the earlier invalid history query; neither is evidence that search exclusion caused a runtime failure. None of these sixteen failed jobs or their partial saves is counted in the successful matrix.

## Limits and current state

Native caption saves and named-index searches use both browsers. Full-rebuild search views use Chromium only. Search assertions use the unique ASCII token; multilingual input and recorded entity representations are not a new proof of arbitrary Unicode search queries. V15–V17 retain their own ampersand entity representation in index fields; no unproved byte-equality contract is imposed across lines. No rename, concurrent save, access denial, direct Apache download, concrete Dossier composer, large database or reference installation is exercised here.

No application correction, PR, version bump or release is needed from this matrix. Stable remains v12.10.20 at d09c87b8b2889f4c58eef9d0df4796c8bb7f8588; maintained future sources are the five exact rows above. The entire Dossier acceptance, cumulative future review and three historical intermittent browser causes remain open. No deployment approval or external mail follows from this result.
