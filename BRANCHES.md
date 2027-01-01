# u5CMS branches and changes

## Maintained branches

The stable default branch is [main](https://github.com/u5cms/u5cms/tree/main). The numbered lines build on successive published predecessors.

| Line | Scope |
| --- | --- |
| [12.10.56](docs/release-12.10.56.md) | Refresh the core script on upgrade and initialise image controls with deferred dependencies. |
| [12.10.55](docs/release-12.10.55.md) | Normalise backend filters immediately and support keyboard zoom for standard images. |
| [12.10.54](docs/release-12.10.54.md) | Keep shared media available while editors save pages and update access. |
| [12.10.53](docs/release-12.10.53.md) | Keep public images available during page renames and shared access changes. |
| [12.10.52](docs/release-12.10.52.md) | Manage Rename backups and retire verified completions after 30 days. |
| [12.10.46](docs/release-12.10.46.md) | Guard local recovery and send the intranet search login challenge before output. |
| [12.10.45](docs/release-12.10.45.md) | Preserve public media access during unrelated membership changes |
| [12.10.44](docs/release-12.10.44.md) | Restore submission after asynchronous Turnstile loading |
| [12.10.43](docs/release-12.10.43.md) | Restore the bookmarked section after switching classic views |
| [12.10.42](docs/release-12.10.42.md) | Switch classic views at bookmarked sections |
| [12.10.41](docs/release-12.10.41.md) | Keep authorised intranet readers working during access updates |
| [12.10.40](docs/release-12.10.40.md) | Bundle optional evidence storage, encryption and cumulative archive delivery |
| [12.10.39](docs/release-12.10.39.md) | Keep unchanged public images available during page edits |
| [12.10.38](docs/release-12.10.38.md) | Show the last edit time and operator on PIDVESA resource names |
| [12.10.37](docs/release-12.10.37.md) | Skip HTML link parsing for code without link tags |
| [12.10.36](docs/release-12.10.36.md) | Preserve stylesheet query parameters during upgrades |
| [12.10.35](docs/release-12.10.35.md) | Preserve longer identifiers in legacy language migration |
| [12.10.34](docs/release-12.10.34.md) | Database restore, survey statistics and CSV exports |
| [12.10.33](docs/release-12.10.33.md) | Standard close control position and Escape behaviour in Public files |
| [12.10.32](docs/release-12.10.32.md) | Public file upload history, daily versions and compact actions |
| [12.10.31](docs/release-12.10.31.md) | Upload-first public file manager with Open file, Localize and Delete |
| [12.10.30](docs/release-12.10.30.md) | Public file manager in Special funcs with retained filenames |
| [12.10.29](docs/release-12.10.29.md) | Public document downloads with an editor-selected filename |
| [12.10.28](docs/release-12.10.28.md) | Rename on installations with read-only mutex files and accurate recovery status |
| [12.10.27](docs/release-12.10.27.md) | Inverse colours for the classic return-to-mobile tab |
| [12.10.26](docs/release-12.10.26.md) | Edge-docked classic navigation and return-to-mobile tabs; independent responsive layouts preserved |
| [12.10.25](docs/release-12.10.25.md) | Classic page tools and return-to-mobile vector icons |
| [12.10.24](docs/release-12.10.24.md) | Form feedback and confirmation in custom layouts |
| [12.10.23](docs/release-12.10.23.md) | Native field feedback for authenticated forms |
| [12.10.22](docs/release-12.10.22.md) | Optional native receipt copies and server checks of required evidence-form controls |
| [12.10.21](docs/release-12.10.21.md) | Retry the failed queued recipient after an explicit mail transport rejection |
| [12.10.20](docs/release-12.10.20.md) | Preserve unposted metadata fields when editing media captions |
| [12.10.19](docs/release-12.10.19.md) | Serialise simultaneous mail queue cron dispatch |
| [12.10.18](docs/release-12.10.18.md) | Render large form-data lists without complete-table memory copies |
| [12.10.17](docs/release-12.10.17.md) | Apply the configured administrator restriction to status and assignment mutations |
| [12.10.16](docs/release-12.10.16.md) | Wait for existing responses to finish loading before submission |
| [12.10.15](docs/release-12.10.15.md) | Detect stale form saves within the same second |
| [12.10.14](docs/release-12.10.14.md) | Decode valid legacy search destination escapes without a PHP deprecation |
| [12.10.13](docs/release-12.10.13.md) | Handle saved search destinations with no visible match |
| [12.10.12](docs/release-12.10.12.md) | Correct alternate-language URLs on multilingual sites |
| [12.10.11](docs/release-12.10.11.md) | Warning-free legacy Unicode search and restored alternate-language metadata on PHP 8 |
| [12.10.10](docs/release-12.10.10.md) | Faithful restoration of the standard empty-string database column default |
| [12.10.9](docs/release-12.10.9.md) | Safe spreadsheet export of ordinary, empty, multilingual and legacy form values |
| [12.10.8](docs/release-12.10.8.md) | Serialised versioned form edits and preserved concurrent histories |
| [12.10.7](docs/release-12.10.7.md) | CSS editor saving, text versions and editor revision checks |
| [12.10.6](docs/release-12.10.6.md) | Complete compound fragments and short relative login-return queries; cumulative form regression coverage |
| [12.10.5](docs/release-12.10.5.md) | Complete backend SAML return URLs and preserved media resource names |
| [12.10.4](docs/release-12.10.4.md) | Feature-only Trusted Device installation on locally formatted sites |
| [12.10.3](docs/release-12.10.3.md) | Browser replacement after a password change and direct login without JavaScript |
| [12.10.2](docs/release-12.10.2.md) | Direct form login and return to trusted-browser management |
| [12.10.1](docs/release-12.10.1.md) | Trusted-browser registration, revocation and recovery after database read errors |
| [12.10.0](docs/release-12.10.0.md) | Stable consolidation and compatibility of version-checked forms |
| [12.9.5.15](docs/release-12.9.5.15.md) | Optional sender evidence for authenticated forms |
| [12.9.5.14](https://github.com/u5cms/u5cms/tree/v12.9.5.14) | Index freshness during recovery, clock recovery and independent protected forms |
| [12.9.5.13](https://github.com/u5cms/u5cms/tree/v12.9.5.13) | Resumable background indexing and compatibility for protected forms |
| [12.9.5.12](https://github.com/u5cms/u5cms/tree/v12.9.5.12) | Account switching on a trusted browser |
| [12.9.5.11](https://github.com/u5cms/u5cms/tree/v12.9.5.11) | Quiet background index and access updates with unchanged work budgets and recovery |
| [12.9.5.10](https://github.com/u5cms/u5cms/tree/v12.9.5.10) | Optional, revocable trusted-browser sessions, disabled by default |
| [V13](https://github.com/u5cms/u5cms/tree/V13-more-Img-Formats) | Backend improvements, additional image formats and corrected upload media types |
| [V14](https://github.com/u5cms/u5cms/tree/V14-JS-CSS-HTML-Exports) | Typed code resources, resumable migration, backup and restore, private files and intranet login |
| [V15](https://github.com/u5cms/u5cms/tree/V15-Phrase-Search-and-OIDC) | Page search, destination highlighting, optional OpenID Connect, editor improvements and PHP compatibility |
| [V16](https://github.com/u5cms/u5cms/tree/V16-Default-Design) | Standard and conference site design, style exports and reset templates |
| [V17](https://github.com/u5cms/u5cms/tree/V17-New-Responsive-Layouts) | Responsive templates and a shared renderer for markup, resources and database table output |

The [historical branch index](https://github.com/u5cms/u5cms/blob/d86b2a7ecac79d6b9df385d38396e7084b274b98/docs/17.0.0-historical-branches.md) records all 31 former branch names and their exact recoverable commits. The historical links below open the original source trees.

## Historical development lines

| Branch | Version in `index.php` | Changes and purpose |
| --- | --- | --- |
| [12.9.5.3-Onlymine](https://github.com/u5cms/u5cms/tree/e19e5537b97b2a9ab7bfa0787f026af9b81a6488) | 12.9.5.3 | [Configurable SELF record permissions](docs/onlymine.md). |
| [main](https://github.com/u5cms/u5cms/tree/main) | 12.10.27 | Stable maintenance, including warning-free legacy Unicode search links, faithful database-default restoration, safe form CSV exports, serialised versioned form edits, complete login return targets, optional trusted browsers and sender evidence, non-blocking saves, resumable indexing, fast Rename and configurable SELF permissions. |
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

