# Stable release acceptance

Use **Verified stable release** on the current main commit. Opening a pull request
or merging a change never publishes a release. Run the workflow first with
publication disabled. A new version requires a separate dispatch with publication
enabled. Do not publish through the release editor or by pushing a tag.

## Required tag checks

For maintainers publishing from main. The repository rule **u5CMS verified release tags** covers `v[0-9]*`, including new tags. Check the exact candidate commit in GitHub Actions.

1. Confirm that **acceptance (8.3)** and **acceptance (8.4)** passed on the push to main.
2. Run the preflight with the evidence record below. A successful preflight leaves the tag uncreated.
3. For an authorised release, dispatch again with publication enabled. The verification job must pass as **u5CMS release approval** before the publishing job runs.

All three checks must come from GitHub Actions. If one is missing, inspect the workflow and the candidate commit before retrying. The rule also blocks deletion and force pushes. It does not inspect the private evidence or confirm that distribution succeeded.

## Evidence for the candidate

Run the previous stable release and the candidate in isolation with the same
fixtures. Record the expected and observed outcomes for both. A corrected defect
should fail on the earlier version and pass on the candidate. Investigate any
other difference. Use synthetic identities, local mail sinks and test providers.
Preserve test results, including failures and the reasons for reruns.

| Case | Required observation |
| --- | --- |
| R01 | A challenge enables submission only after verification. Test expiry, validation failure and recovery. |
| R02 | Single, multiple and dynamically added forms keep independent submission state. |
| R03 | Public media and downloads return correct bytes via direct and mediated routes. Private objects stay private during access changes. |
| R04 | The first tile switches to the correct mobile image after loading. Check prefixed media names, all five languages, timestamps and refresh. |
| R05 | Switching to desktop and back preserves the fragment, scroll target, language and parameters. |
| R06 | Back navigation restores content without showing the wrong layout. Check automatic, mobile and desktop modes. |
| R07 | Exercise both support and contact journeys in isolation, including mail confirmation. Collect separate receipts. |
| R08 | Repeated input, interruption and retry produce one clear result. |
| R09 | Normal saves and reads remain available. Test rename, permissions, index updates, contention and interrupted writers on disposable data. |
| R10 | Check federated and local recovery, input handling, limits, concurrency, login returns and unmodified transaction history. |
| R11 | Check authenticated intake, sender evidence, required fields, challenge variants, attachments and archive recovery. |
| R12 | Compare the previous release with the candidate, including a focused test for every change. Record runtimes, database and browser versions. |
| R13 | Verify all maintained branches against the same correction or record why an existing implementation already meets its contract. |
| R14 | Verify a reversible pilot of the exact package, including restore readiness, local customisations, public pages and editor tasks. |

Add a reproducible regression fixture and its expected outcome for each new defect.
Retain case identifiers. Run the full suite again after any change. Stop on
unknown results. Never exercise recovery or send tickets to real recipients
during these tests.

## Preparing the record

Use Python 3.10 or later and the authenticated GitHub CLI from a full checkout.
Keep one private JSON file per case, named R01.json through R14.json. Each file
contains the case identifier in `case`, `result` equal to `pass`, the exact
`tag` and `baseline` including their leading v, `heads` mapping main and the
five maintained branch names to full commit IDs, the distribution ZIP SHA-256
in `package`, and a non-empty `proof` reference to the retained test output.
Use the same six heads and package for every case. The local command checks the
ZIP against the Git tree, including any approved distribution extras.

```sh
python3 scripts/release_gate.py prepare "$TAG" "$PRIVATE_CASES" "$ZIP" > "$PRIVATE_RECORD"
```

Supply only the resulting JSON record as the workflow input. It contains digests,
versions and commit IDs. Retain the source evidence privately. A digest identifies
a record. The release operator is responsible for checking the underlying proof.
The workflow reads current branch heads, the latest release and GitHub Actions
results twice, once per stage. Only the publishing job has repository write
permission. It creates the version tag at the checked commit and uses the
corresponding release notes. The tag rule checks results on the commit. It does not validate the release notes or bind the version string to that commit.

### Version tag protection

The dry run, approval and publishing job each read the [version tag rule](https://github.com/u5cms/u5cms/rules/29357617).
It must be active, cover `refs/tags/v[0-9]*` without exclusions and require
`acceptance (8.3)`, `acceptance (8.4)` and `u5CMS release approval` from
GitHub Actions on creation. If the rule cannot be read, stop. Review a
replacement rule or a change in scope before updating the check.

This check observes the rule at the time of the request. It does not lock
repository settings, verify bypass permissions or prevent use of the release
editor for an existing tag. Check the published tag and release separately.

### Public media across maintained branches

The read-only media job runs the same HTTP and first-tile tests from main
against each of the six recorded revisions during both dispatches. It checks
image redirects and downloads, then cache refresh in Chromium and Firefox.
A branch can pass its own older suite while missing a newer regression test.
A changed revision, failed test or missing media job blocks approval.
Pull requests exercise the job on the proposed tree only. These synthetic
checks contribute to R03, R04 and R13. Retain the separate comparison and
pilot evidence for the actual sites.

## Matching the dry run

1. Dispatch **Verified stable release** on main with the prepared record and
   publication disabled. Leave `preflight_run_id` empty.
2. Wait for success and copy the numeric run ID from the job summary.
3. For an authorised publication, create a new branch at the exact checked
   main commit named `approve-release/<run-id>-<digest>`. Use the numeric
   dry run ID and the 64 lowercase hexadecimal characters in the successful
   `Preflight record` job name. Do this with a normal authenticated push or
   the branch creation interface. Do not add a commit. Wait for **Verify
   release approval** to succeed. This read-only push check binds the tag
   rule to the successful dry run. A manual workflow job alone can appear
   green without satisfying the required status check. Never create a tag
   or set a status manually.
4. Dispatch **Verified stable release** again with the same record,
   that ID in `preflight_run_id` and publication enabled. Both approval
   and publication check the successful dry run on the exact commit.
   A changed package, pilot proof or other record field needs a fresh dry run.
   If a partial rerun lacks the required jobs, run the full preflight again.

## Distribution verification

Roll out in batches with protected backups and rollback available. Stop expansion
on errors. Compare the original inventory with completed installations and
download both published packages afresh. Follow each language link separately
and save each response to a different file, even if the links have the same
destination. The check rejects two paths to the same file. Matching bytes are
expected. Retain the retrieval times and source URLs privately because local
file checks cannot establish when or where the downloads were obtained.

Keep the inventory private. Its `targets` array lists the original unique
installation identifiers as non-blank strings. Each entry
in `verified` is keyed by one of those identifiers and contains the accepted
`commit` plus boolean flags `backup`, `files`, `local_changes`, `customer` and
`editor`. The `versions` object contains `de` and `en` version strings without v.

```sh
python3 scripts/release_gate.py complete "$PRIVATE_RECORD" "$INVENTORY" "$ZIP_DE" "$ZIP_EN"
```

Do not close the release until this check passes. If a reference has moved,
reconcile the change and test the affected version before proceeding.

## Reviewing technical evidence separately

A deployment operator can review technical evidence while customer and editor
checks are pending or outside the authorised scope. Record this review
privately. It cannot authorise release closure. The `complete` command above
still requires all five checks for every original target.

1. Keep the original target list, release record and package together. Record
   their digests and the agreed scope for each target before assessing results.
   Ask a second reviewer to check the exact identifiers against the original
   list. Counts alone cannot detect two targets exchanging places.
2. Account for every target exactly once. Check the accepted commit, protected
   backup, installed files, local changes and final comparison. Keep a reference
   to each result. A failed comparison remains open until a fresh check
   confirms the corrected installation.
3. Record a separate observation for each authorised customer and editor
   journey. Check the action, the visible result and the installation on which
   it occurred. A redirect to another installation or a sign-in page alone
   leaves the journey unverified. Keep out-of-scope checks distinct from
   failures and pending checks in the review notes.
4. Have the reviewer confirm the technical findings against the recorded
   scope. Preserve the earlier evidence when an installation changes and
   reassess the affected observations. Keep the inventory complete. Never
   convert an unobserved journey into a successful check.

For example, these private review notes cover two fictional installations.

| Target | Technical evidence | Customer journey | Editor journey |
| --- | --- | --- | --- |
| `north.example` | Verified | Outside scope | Outside scope |
| `south.example` | Verified | Observed | Pending |

Both technical results can be reviewed. Only one customer journey has been
observed. Distribution remains open. The labels in this table belong in the
review notes. The [release checker](../scripts/release_gate.py) accepts only
the boolean value `true` as confirmation of a check.

Run `python3 tests/release-gate.py` to check that a technical review cannot
stand in for a missing journey. The tests use synthetic records and simulated
GitHub responses.
