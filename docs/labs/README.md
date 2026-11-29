# The documentation laboratory

[Documentation home](../README.md)

## Summary

The handbook's examples were exercised independently against the actual u5CMS source. This page explains how to repeat the exercises and what their observations establish.

**For** maintainers and documentation authors. **Version** corrected 12.10.0 baseline, rechecked on 12.10.1 and maintained V13–V17 sources. **Scope** disposable local exercises.

## What was tested

| Exercise | Actual path | Result on 25 November 2026 |
| --- | --- | --- |
| Trusted-browser lifecycle | HTTPS management page, normal login endpoint, real browser cookies, authentication hooks and MariaDB | 19 scenarios passed. |
| Ownership policy | Production SELF policy with real SQL temporary tables and unchanged stored owners | 9 scenarios passed. |
| Content, forms, Unicode and search | Actual renderer, browser submission, backend data view, CSV export, named index worker and search page | 12 scenarios passed. |

The environment used PHP **8.4.28**, MariaDB **11.8.9** and Chromium Headless Shell **156.0.8078.108** on Linux. The application base was main `42215f7521cf99b9440d705993e2e7a9d7a5da1a` (12.10.0), with the trusted-page referrer-policy correction described below. [Machine-readable observations](observations-2026-11-25.json) retain the individual cases.

The browser walkthrough creates a disposable installation from the repository's original schema, generates its own account credential and uses a local HTTPS proxy. Browser requests to non-loopback hosts are blocked. It exercises ordinary CMS authentication with local fixtures for external integrations.

## Recheck after release 12.10.1

After the 12.10.1 corrections were published, all 40 independent scenarios and the existing trusted-device policy and database suites were repeated locally on 12.10.1 and the updated V13–V17 sources. All 24 suite invocations passed. The database suite includes schema migration, account isolation and 36 concurrent registration attempts.

The merged handbook also passed the repository's stable acceptance workflow with PHP 8.3 and 8.4. These results extend the original observations above; they do not establish acceptance of a production installation or a live identity provider.

## Course directory with DAT

The [DAT exercise](../dat.md) and its [parameter examples](../dat/parameters.md) supply the actual page sources for a separate browser check. The walkthrough creates those pages on its disposable site and signs in two accounts. Each submits a course through the ordinary form. The check follows the resulting list and detail links, checks personal and signed-out access, and reads the fixed sort, limit and replacement examples. An address without an ID can select the first matching course. The test keeps that behaviour visible.

The [DAT browser check](../../tests/documentation-dat.cjs) runs as part of the same walkthrough below. The original 40-scenario result above retains its historical baseline.

## Survey publication and editable entries

The [survey exercise](../forms/survey-results.md) submits two responses, uploads a PNG, reads the chart, changes one record to **4) done** in the backend and checks the results table before and after withdrawal. The [editable entries exercise](../forms/manage-entries.md) uses two contributor accounts, verifies an edit and a deletion, and reopens a single-response form. The [browser checks](../../tests/documentation-form-exercises.cjs) use the page sources printed in the guides and run with the existing walkthrough.

## Multipage surveys and personalised serial mail

The [two-page survey](../forms/multipage-surveys.md) runs from the printed page sources. Three browser profiles start the survey and two finish. The [browser check](../../tests/documentation-survey-mail.cjs) matches the two exported CSV files by email, including a plus address and an unfinished response. It opens the final step's mail view, filters the recipients, previews both versions of the [printed mail template](../serial-mail.md), runs **test**, then confirms **send**. A separate spreadsheet import checks the ten-row display against an eleven-record selection. A loopback SMTP server receives the two workshop messages. Chromium exercises direct dispatch. Firefox queues one message per eligible call to `mailingcron.php` and checks that the queue empties. The check compares the SMTP recipients, message headers, plain text and HTML for each participant.

## Repeat the independent exercises

The [questionnaire and application exercises of 29 November 2026](questionnaires-2026-11-29.md) add known-answer statistics, a checked `gfdf` report, DAT recipes, the shipped calendar, an executable multipage-export join and the printed spreadsheet mailing. Their page sources are loaded from the handbook and their downloadable copies are checked for equality.

The [DynaForm and attachment teaching checks of 28 November 2026](dynaform-2026-11-28.md) record a separate run of the complete room-handover builder, definition edits, two form families, MF initialisation and two protected attachments on stable 12.10.16. Follow that record's links to repeat those printed exercises; the historical results above retain their original versions.

Use an isolated local database server and a disposable test database. The walkthrough needs permission to create and drop its randomly named fixture database. The ownership exercise uses temporary tables in the configured test database. Do not point these commands at production.

Prerequisites are the branch's supported PHP with its required extensions, MariaDB, Python 3, the `openssl` command, Node.js, Playwright and a compatible Chromium installation. Use the existing repository dependencies; a full CMS login credential is generated by the fixture rather than supplied in these commands.

```sh
export U5CMS_TEST_PORT=3307
export U5CMS_TEST_DB=test
export U5CMS_TEST_USER=root
export U5CMS_TEST_PASSWORD='YOUR_LOCAL_TEST_DATABASE_PASSWORD'
export U5_TEST_PHP=php
export U5_TEST_PLAYWRIGHT=/absolute/path/to/playwright
export U5_TEST_BROWSER=/absolute/path/to/chromium
export U5_DOCUMENTATION_OUTPUT=/tmp/u5cms-documentation-output

"$U5_TEST_PHP" tests/documentation-ownership.php
python3 tests/documentation-walkthrough.py
```

`U5_TEST_BROWSER` can be omitted when Playwright's default installed Chromium is suitable. `U5_DOCUMENTATION_OUTPUT` is optional; without it, output stays within the walkthrough's temporary directory. With it, the walkthrough retains its observations, management-page screenshot and local PHP server log for inspection. Treat fixture logs as local diagnostics and review them before sharing.

The scripts are [`documentation-ownership.php`](../../tests/documentation-ownership.php), [`documentation-walkthrough.py`](../../tests/documentation-walkthrough.py), [`documentation-trusted-browser.cjs`](../../tests/documentation-trusted-browser.cjs) and [`documentation-content.cjs`](../../tests/documentation-content.cjs). The stable acceptance workflow runs the ownership exercise and the browser walkthrough.

## Findings that shaped the teaching

**Trust is not the ordinary session.** Removing the ordinary session cookies allowed trusted resumption. CMS logout instead revoked the current registration. Clearing every cookie lost the local credential while leaving a server place occupied. Those observations explain the replacement procedure in the guide.

**Access policy is not stored ownership.** Domain scope changed the selected rows. Returning to personal scope restored the original selection, and the stored owners remained byte-for-byte unchanged.

**Rendered content is not proof of a populated translation.** An empty English field displayed first-language fallback content. The editing guide therefore asks the editor to inspect the intended source field.

**HTML boundaries are not a universal escape.** A raw closing CMS marker was consumed in an initial literal-text example. Encoding the brackets produced the exact intended text. The guide teaches that tested representation rather than assuming HTML makes every CMS marker inert.

**Storage is not the final export.** A raw `datacsv` value includes internal escaping. The actual backend table and CSV endpoint returned the original accented, CJK and supplementary Unicode text. The final test checks those user-facing paths.

**A named update is not a full rebuild.** The unique exercise text became a real search result after a named update; the full-rebuild watermark stayed unchanged.

## A failure found through the browser

The initial trusted-page run failed on the page's own registration form. With `Referrer-Policy: no-referrer`, Chromium sent `Origin: null`; the unchanged origin guard rejected the POST with HTTP 403. The page now uses `same-origin`, retaining a valid origin for its own submission and withholding referrers from other origins.

The complete repeated walkthrough passed after that one-header correction. It still rejects an incorrect CSRF token and a cross-origin registration request. The exercise therefore verifies the successful operation and the relevant denials together.

## Supporting checks executed in the same review

| Area | Fresh local result |
| --- | --- |
| Existing trusted-browser policy and real database suites | Passed, including schema migration and 36 concurrent registration attempts. |
| Existing SELF policy and site-writer dispatch | Passed. |
| Full-index HTTP and recovery | Passed, including six-request fixture completion, interrupted resources, new content around a persistent error and clock recovery. |
| Save/index coordination | 37 real save/index checks passed. |
| Rename | 83 database-lock checks and 98 browser checks passed. |
| Database/ZIP backup with a concurrent save | 19 checks passed, including preservation of the previous backup and retry. |
| Media access provisioning | Real HTTP upload, access-change, copy, conditional-download and intranet-enrolment paths passed. |
| International mail | 100 loopback SMTP and 15 native-mail/backup/fallback checks passed. |
| Form evidence and ordinary-form compatibility | All supplied scenarios passed, including the ordinary handler and incompatible evidence paths. |
| Login host policy | 40 checks passed. |

These are actual local runs, separately identifiable from GitHub Actions. Baseline deprecation notices from older `utf8_encode` calls remain visible on the stable PHP 8.4 profile; this documentation change does not rewrite the legacy encoding implementation. Installation-specific extensions, live federation, real mailbox delivery and a full production restore require their own acceptance.
