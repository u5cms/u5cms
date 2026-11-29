# Maintained-line upgrade validation — 29 November 2026

The current maintained sources preserve the tested content, form records, histories and custom styling when a populated 12.10.20 installation is updated successively through V13, V14, V15, V16 and V17.

## Reproducible sources

The supplementary test is pinned to exact application commits. It uses the actual standard and conference seeds from 12.10.20, then applies complete source archives while retaining the existing configuration, favicon, uploaded resources and file history. Within r/, it supplies the matching runonce.php and invokes the authenticated backend.

| Line | Application source |
| --- | --- |
| 12.10.20 | d09c87b8b2889f4c58eef9d0df4796c8bb7f8588 |
| V13 | 66e0e6deb4583e6e7a665afcb5eab508d9cdaea0 |
| V14 | 513a86609ef3144a918ee3bbbc3adf9555f876b4 |
| V15 | 874f7901b9a9f52329803696f9e33c3192248ba6 |
| V16 | 1be40b3c2e0ee8aefd277189bc42e3494d62dbcc |
| V17 | c93830b369d3817afab9b2013409e23c1343c5e5 |

Test source: [ad41ef17b2b477ceeec96567fb9caf6875cedc64](https://github.com/u5cms/u5cms/commit/ad41ef17b2b477ceeec96567fb9caf6875cedc64), containing tests/current-line-upgrade.py, tests/current-line-upgrade-browser.cjs and .github/workflows/current-line-upgrade.yml.

[Workflow 46243083335](https://github.com/u5cms/u5cms/actions/runs/46243083335) completed successfully on its first attempt. Both complete logs were inspected: PHP 8.3 job 141284050726 and PHP 8.4 job 141284050513. The runner used MariaDB 11.4 and Chromium 151.0.7922.34.

## Observed results

Across both PHP versions, two populated installation types each traversed six source stages:

- 20 actual upgrade overlays, plus four 12.10.20 control stages;
- 48 explicitly re-supplied updater calls, plus four initial backend setup calls;
- preserved selected page source, search key, active/archived/imported form records, reviewer notes and text history;
- byte-identical configuration, favicon, synthetic upload and synthetic file history;
- preserved custom CSS source digest, generated output and reset-template marker, including the V14 resource-name migration;
- successful actual CSS-editor save, empty save, export, history and stale-editor checks at every stage;
- 24 completed full index rebuilds using 176 HTTP requests;
- 48 browser viewport checks, at widths 1440 and 375, including retained custom CSS and visible search results;
- zero page JavaScript exceptions in those browser checks.

Each full index ran through its normal endpoint and completion state. Only the disposable progress checkpoint's scheduled rest time was advanced between requests; application batch limits, source code and request assertions were retained. Existing custom templates remained in use through the upgrade; the supplementary chain does not request a layout reset.

The same fixture repeated under another PHP version is a runtime compatibility dimension, not an additional independent business scenario.

## Branch-specific contracts

The existing exact-source regression logs were also reviewed under PHP 8.3, 8.4 and 8.5. The current five heads differ from their tested parents only in documentation and contribution guidance; application and test blobs are unchanged.

| Line | Successful feature run | Successful PHP 8.3/8.4 acceptance run | Distinct feature coverage |
| --- | --- | --- | --- |
| V13 | [46220736939](https://github.com/u5cms/u5cms/actions/runs/46220736939) | [46220736941](https://github.com/u5cms/u5cms/actions/runs/46220736941) | Extended image uploads, original files, orientation, publication and failure cases |
| V14 | [46220763494](https://github.com/u5cms/u5cms/actions/runs/46220763494) | [46220763506](https://github.com/u5cms/u5cms/actions/runs/46220763506) | Typed code-resource migration, interruption/recovery, exports, database and ZIP restore, editor operations |
| V15 | [46220791016](https://github.com/u5cms/u5cms/actions/runs/46220791016) | [46220790922](https://github.com/u5cms/u5cms/actions/runs/46220790922) | Search, highlighting, OIDC with a local HTTPS provider, editor interactions and inherited features |
| V16 | [46220826540](https://github.com/u5cms/u5cms/actions/runs/46220826540) | [46220826560](https://github.com/u5cms/u5cms/actions/runs/46220826560) | Both real design seeds, published/reset CSS consistency and desktop/mobile form presentation |
| V17 | [46220856959](https://github.com/u5cms/u5cms/actions/runs/46220856959) | [46220856956](https://github.com/u5cms/u5cms/actions/runs/46220856956) | Legacy byte comparisons, responsive syntax/data rendering, navigation and both seeded responsive sites |

This review covered 15 complete feature-job logs and ten complete stable-acceptance logs. Each feature job completed both declared groups. The stable jobs include three schema states with two updater calls each, CSS editing and MF/MFS create/load/edit/conflict/delete/history checks. Reading these existing logs is not a new execution of those jobs.

## Technical limits

These are disposable installations with synthetic additions and shipped public example data. The supplementary upgrade/browser chain tests Chromium and PHP 8.3/8.4; the separate branch contracts provide the stated PHP 8.5 and feature coverage. It does not add new external identity-provider, provider mail-delivery, arbitrary custom-integration or production-load results. Successful current runs do not establish the cause of an older intermittent test failure.

The validation adds test sources and this receipt. It changes no application runtime or release tag.
