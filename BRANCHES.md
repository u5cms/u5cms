# u5CMS development branches

See also the [12.9.5.15 sender-evidence release notes](docs/release-12.9.5.15.md). The [12.10.0 compatibility correction](https://github.com/u5cms/u5cms/blob/v12.10.0/docs/release-12.10.0.md) also applies to this development line.

This line also includes the [12.10.40 evidence box](docs/authenticated-messaging/einrichten.md).

## Maintained branches

`main` is the stable default. The cumulative development lines are `V13` (backend and uploads), `V14` (code migration), `V15` (search, authentication and editor), `V16` (standard design) and `V17` (responsive renderer). Each starts from its accepted predecessor. The [historical tip index](docs/17.0.0-historical-branches.md) lists all 31 former working heads and links to their fixed source trees.

## V17 · published 17.0.0 responsive renderer

[Release ancestry, archive checks and functional acceptance for V13 through V17](docs/17.0.0-release-acceptance.md).

The first parent is the published V16 release at `9efde9baf42311a2f0a0f81ebfc332f3b8e1ed6b`. The historical responsive branch is retained at `6b771bc0e3ebe672abdaa0758420124d8b6977e3`. New installations use the responsive template. A customised template from an earlier installation continues to select the legacy presentation. Both modes share the renderer for markup, resources and database tables. The differential tests compare the new implementation with the published V16 renderer, including backend calls, database table output, multilingual resources and preview behaviour. Browser tests cover the responsive template as well as the legacy desktop and mobile layouts.

## V16 · published 16.0.0

The first parent is the published V15 release at `f2c3a8527dd5bf49228b1acfb454c9f764160d29`. The historical design work at `da687f5c58c560da0fcbdfa9cce357084ba3dba7` supplies the default styles for new standard and conference sites. The validation checks each of the eight style resources in the two SQL seeds, the exported stylesheets and the reset templates. Browser tests cover the fixed desktop layout, script-driven mobile navigation, form entry and keyboard focus. A populated upgrade has a separate check for locally customised styles.

## V15 · published 15.0.0

The first parent is the published V14 commit `5667e955190a74a96757128433d83bd59cda50a3`. The integration covers the search feature line and the changes through 12.12.3. Acceptance covers search from query to destination, optional OpenID Connect, local login, editor behaviour and PHP dependencies. Earlier migration, editing and recovery contracts continue to apply. The corrected release passed the PHP 8.3–8.5 test matrix. All 1,379 files in the published archive matched the accepted tree, including file modes.

## V14 · published 14.0.0

The first parent is the accepted V13 release at `c664f91cd8ef28cb309554cdb04213075daa7f8c`. The changes from 12.11.0 through 12.11.4 introduce typed code resources, resumable migration, archive and restore changes, private cache controls and intranet login corrections. The page, metadata and code editors retain the V13 check on the original editable field bytes. The test programme includes interruption, recovery, preservation of customised templates and mixed database encodings, as well as the inherited save, indexing, permissions and upload contracts.

## V13 · published 13.0.0

The stable default branch is `main`. V13 starts at the published tag `v12.9.5.7` (commit `6c4e8c719a9f6aa74be3228c2aa58351ea393904`). The integration combines the backend work through `25fe02ce20d4e8c53d93ad17a9e1bba3cc2fd6ad` with the five application paths from the upload MIME correction at `78d9781912647d85b179865c71e01e2f0d23969a`.

The upload tools add browser-side conversion for HEIC, HEIF, HIF, TIF and TIFF and retain the source upload. The four existing JavaScript upload URLs now declare their script content type. Two historical mobile scripts keep their database-backed CSS filenames and receive the JavaScript content type through the Apache resource-directory configuration.

Editors retain their submitted content when an edit conflicts. The page, code and metadata save paths compare the original database field bytes as part of the update. A later write that uses the same timestamp can therefore still be detected. A retry rechecks the resource type and archive state. Index-only updates use separate fields. The changes retain the configured editor overwrite policy.

The 13.0.0 release passed regression testing on PHP 8.3–8.5 and a populated upgrade from 12.9.5.7. The published archive matched the accepted commit. The inventory below records the legacy source lines and their functions.

## Historical development lines

| Branch | Version in `index.php` | Changes and purpose |
| --- | --- | --- |
| [12.9.5.3-Onlymine](https://github.com/u5cms/u5cms/tree/e19e5537b97b2a9ab7bfa0787f026af9b81a6488) | 12.9.5.3 | [Configurable SELF record permissions](docs/onlymine.md). |
| [main](https://github.com/u5cms/u5cms/tree/main) | 12.9.5.7 | Saves can proceed without a global indexing or backup lock. Fast Rename reports actual progress and uses a process-scoped lock. Saving marks indexing work on the server. Single-resource and full indexing are coordinated, and single-resource SQL lock waits are bounded. Includes bounded database lock waits for Rename and resumable full indexing, a reliable index completion date, memory-efficient search, Rename fixes and optional SELF permissions. |
| [12.9.5.4-Indexer-Final](https://github.com/u5cms/u5cms/tree/8a546600746672770799a6355ec9e087f83a1029) | 12.9.5.4 | Verified release candidate. [Cumulative acceptance results against 12.9.5](docs/release-12.9.5.4.md). |
| [12.9.5.2-Faster-Rename](https://github.com/u5cms/u5cms/tree/4af9988febb075fb06e541257ee6f4d2a10d90c6) | 12.9.5.2 | Patch series based on 12.9.5.1. Fast, resumable object renaming preserves headings, references, history, files, existing code objects and exports. |
| [12.9.6-Misc-Backend-Optimizations](https://github.com/u5cms/u5cms/tree/f10b72bc3c2b07e83caf67af2d07758b91006e0e) | 12.9.6 | Keeps the scroll position stable when filtering in the backend and corrects tooltips in object lists. |
| [12.10.0-Multi-Optimizations-by-AI](https://github.com/u5cms/u5cms/tree/5bdad41f45b4637bddc6d5918230986729deb88e) | 12.10.0 | Improves saving and conflict handling, speeds up backend filters and makes uploads, ZIP backups and file caches more reliable. |
| [12.10.1-Support-More-Image-Formats](https://github.com/u5cms/u5cms/tree/25fe02ce20d4e8c53d93ad17a9e1bba3cc2fd6ad) | 12.10.1 | Adds HEIC, HEIF, HIF, TIF and TIFF uploads with local conversion in the browser. The originals are archived and existing images are protected if conversion fails. |
| [fix/nosniff-script-mime-types](https://github.com/u5cms/u5cms/tree/78d9781912647d85b179865c71e01e2f0d23969a) | 12.10.1 | Corrects JavaScript MIME types for the four upload entry points and legacy mobile scripts served with a `.css` extension. |
| [12.11.0-Code-Resource-Migration](https://github.com/u5cms/u5cms/tree/5ddef85e405904f8d38646e870e1bafe4e6756a2) | 12.11.0 | Exports code resources as real `.js`, `.css` and `.html` files, bundles mobile scripts locally and automatically migrates existing installations. Interrupted migrations can resume. |
| [12.11.1-Migration-Hardening](https://github.com/u5cms/u5cms/tree/2a50a531248925eb035760546962d7508bf3ee68) | 12.11.1 | Improves code-object migration across character encodings, name collisions, customised reset templates, interruptions and database variants. |
| [12.11.2-Backup-Restore-Corrections](https://github.com/u5cms/u5cms/tree/ac4a1b69e5197604f32c91fe189f0abcddf6c394) | 12.11.2 | Makes SQL and file backup and restore more complete and fixes references, code dependencies and editor synchronisation. |
| [12.11.3-Private-File-Cache-Corrections](https://github.com/u5cms/u5cms/tree/ebe5f8b51cf18acfe96a3febb739e33938ba41fb) | 12.11.3 | Returns `401` and `no-store` after failed authentication for private files, preventing misleading conditional `304` responses. |
| [12.11.4-Intranet-Login-Corrections](https://github.com/u5cms/u5cms/tree/aabeb4fb23b7c47db5c30039a4654a1676c651a6) | 12.11.4 | Restores direct access to the intranet password request after code-object migration. |
| [feature/search-phrases-quotes-highlighting](https://github.com/u5cms/u5cms/tree/b54e17a713d6c4c5f20f91d163442bb68e9d021a) | 12.11.4 | Adds phrase and special-character searches, diacritic-tolerant matching, multi-word spelling suggestions and improved excerpts. Results highlight matches, expand their containing sections and scroll them into view. |
| [12.12.0-OIDC](https://github.com/u5cms/u5cms/tree/0996561262e1f6efcf3d399e23a79fe02d90cad3) | 12.12.0 | Adds optional OIDC federation with account mapping, permissions, registration and logout. This is the first numbered branch to include the new search. |
| [12.12.1-General-Corrections](https://github.com/u5cms/u5cms/tree/ca5d606d7c9b13a8d4eb9f79a8ce386170ea4c33) | 12.12.1 | Speeds up object renaming, adds recovery, preserves more references and checks cumulative changes against `main`. |
| [12.12.2-Textarea-Interactions](https://github.com/u5cms/u5cms/tree/2d6649b15cae41c695ddb9ada8ee687fa05988e1) | 12.12.2 | Adds formatting for selected source text, context-sensitive object actions, P-object editing in a new tab and synchronised undo and redo. |
| [12.12.3-PHP9-Compatibility](https://github.com/u5cms/u5cms/tree/28eb9aecff3b7c6c7ff0fa5a548f4e8edeade081) | 12.12.3 | Removes `tnuoc`, improves type and encoding handling, updates libraries and prepares for known upcoming PHP changes. |
| [12.12.4-Default-Design](https://github.com/u5cms/u5cms/tree/da687f5c58c560da0fcbdfa9cce357084ba3dba7) | 12.12.4 | Refines the default typography, navigation, forms and tables. Both SQL seeds, the CSS exports and the TPL reset templates are kept in sync. |
| [12.13.0-Responsive-Design](https://github.com/u5cms/u5cms/tree/6b771bc0e3ebe672abdaa0758420124d8b6977e3) | 12.13.0 | Cumulative development revision with responsive design and the new search. |

## Integration history and backports

The database lock-wait limit and corrected index completion date display from 12.9.5.4 were also backported to all 20 affected development branches. Each retained its own application revision and version number. [Exact commits before and after each backport](docs/release-12.9.5.4-backports.json).

| Change | First numbered version and scope |
| --- | --- |
| Search memory fix of 18 November | Released on `main` in 12.9.5.1 and adapted to all existing branches. The search feature branch and 12.12.0 onwards keep the new search implementation. Only the legacy helper include required the fix there. [Report](docs/search-memory-2026-11-18.md). |
| Correct MIME types with `nosniff` enabled | From 12.11.0-Code-Resource-Migration, real file extensions replace the temporary mobile MIME rule. Revisions 12.9.6, 12.10.0 and 12.10.1 still lack this application fix. |
| Fast, resumable object renaming | Originally introduced in 12.12.1. On 18 November 2026 it was backported to 12.9.5.2 and the eleven earlier development branches. Five later branches retained their Rename implementation and gained additional write locks for maintenance operations. Branch versions and search functionality were preserved. |
| Typed code objects and automatic migration | From 12.11.0-Code-Resource-Migration. |
| Search with quoted phrases, suggestions, highlighting and scrolling to matches | From 12.12.0-OIDC. The search feature branch was based on the 12.11.4 revision current at the time. |
| Optional OIDC federation | From 12.12.0-OIDC. Disabled until explicitly configured. |
| Textarea formatting and object actions | From 12.12.2-Textarea-Interactions. |
| Revised PHP compatibility implementation | From 12.12.3-PHP9-Compatibility. Requires PHP ≥ 8.2. Tests ran on PHP 8.3 and 8.5. An actual PHP 9 runtime has yet to be certified. |
| Revised mobile tabs | Backported to all nine numbered branches from 12.11.0 to 12.12.3 and carried forward into 12.12.4. The historical working branches predate this backport. |
| Refined default design | From 12.12.4-Default-Design. The two SQL seeds, CSS exports and TPL reset templates are kept in sync. |

The version comments on 12.10.1 and its `nosniff` working branch were corrected to 12.10.1. The search working branch carries its base version, 12.11.4, so it can be distinguished from the subsequent numbered release.

## Branch renames on 31 October 2026

The five previously numeric branch names gained suffixes describing their purpose. The final three changes continued as 12.12.2, 12.12.3 and 12.12.4. The branches were moved using GitHub’s rename function.

| Previous name | Current name | Application revision before the description and version corrections |
| --- | --- | --- |
| `12.11.0` | [12.11.0-Code-Resource-Migration](https://github.com/u5cms/u5cms/tree/5ddef85e405904f8d38646e870e1bafe4e6756a2) | [c11d8ff](https://github.com/u5cms/u5cms/commit/c11d8ffb3e37620eda88a32bb987279498869c7b) |
| `12.11.1` | [12.11.1-Migration-Hardening](https://github.com/u5cms/u5cms/tree/2a50a531248925eb035760546962d7508bf3ee68) | [8cf4154](https://github.com/u5cms/u5cms/commit/8cf4154426035f7e1fce9f36488db9521defcca2) |
| `12.11.2` | [12.11.2-Backup-Restore-Corrections](https://github.com/u5cms/u5cms/tree/ac4a1b69e5197604f32c91fe189f0abcddf6c394) | [cdbece8](https://github.com/u5cms/u5cms/commit/cdbece8b89a66cbbfbee9e6662e20ec1cd1c3602) |
| `12.11.3` | [12.11.3-Private-File-Cache-Corrections](https://github.com/u5cms/u5cms/tree/ebe5f8b51cf18acfe96a3febb739e33938ba41fb) | [b1b12de](https://github.com/u5cms/u5cms/commit/b1b12ded84df1f5c214f50edc96a33de01dd08b7) |
| `12.11.4` | [12.11.4-Intranet-Login-Corrections](https://github.com/u5cms/u5cms/tree/aabeb4fb23b7c47db5c30039a4654a1676c651a6) | [df572a2](https://github.com/u5cms/u5cms/commit/df572a2fceee814c95ebd3e0f1ed776c0b7202a0) |
| `12.13.0-Textarea-Interactions` | [12.12.2-Textarea-Interactions](https://github.com/u5cms/u5cms/tree/2d6649b15cae41c695ddb9ada8ee687fa05988e1) | [a7cc167](https://github.com/u5cms/u5cms/commit/a7cc167d83a9cd4be01da1e6ae5d0f634b401051) |
| `12.14.0-PHP9-Compatibility` | [12.12.3-PHP9-Compatibility](https://github.com/u5cms/u5cms/tree/28eb9aecff3b7c6c7ff0fa5a548f4e8edeade081) | [cb876c9](https://github.com/u5cms/u5cms/commit/cb876c924af9193a243e01edaacdfc773a4637c7) |
| `12.15.0-Default-Design` | [12.12.4-Default-Design](https://github.com/u5cms/u5cms/tree/da687f5c58c560da0fcbdfa9cce357084ba3dba7) | [ec1524f](https://github.com/u5cms/u5cms/commit/ec1524fc6999387e2037b253a7becac46f8a3367) |

Earlier test reports retain their filenames so existing links continue to work. The reports for the three renumbered changes identify the current versions. Their test results refer to the original runs.

## Historical PHP compatibility experiment

The historical `php9_compat` branch was removed from the development series at the maintainer’s request. Its final commit was [b5e1556](https://github.com/u5cms/u5cms/commit/b5e1556ed2d3ab923f39ba7b4bfb005ded593fcc). The later implementation dispensed with its reverse-named substitute functions. See 12.12.3-PHP9-Compatibility and its successors for the maintained implementation.

The Rename lock-wait safeguards and authenticated recovery from 12.9.5.5 were applied to all 18 branches using this Rename implementation. Each retained its version, search and rendering behaviour. [Backport evidence and test results](docs/release-12.9.5.5-backports.json).
