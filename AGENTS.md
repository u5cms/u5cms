# u5CMS development rules

Apply these project requirements to every change, including changes described as small, preparatory, or performance-only.

* Study the whole u5CMS system before implementing a change: its architecture,
  configuration switches, entry points, authentication, authorisation, rendering,
  resources and their references, publication, histories, backup and restore.
  A search for the immediate function name is not sufficient system analysis.
* Read the existing behaviour and its history to understand the complete idea
  behind a feature. Preserve the intent as well as the apparent happy path.
  Discover existing options independently; do not rely on the user to list them.
  For example, federation includes frontend selection and substring exceptions,
  backend enforcement, enrolment, messages, attributes, logout and local flows.
* Examine all current development branches before choosing a base. Preserve the
  cumulative development work. Do not merge an unrelated historical branch
  without understanding and testing its differences.
* For a general correction or regression review, inspect every change against
  production `main`, including inherited changes, and test for collateral damage
  and lost functionality. Do not limit the review to the latest commit.
* Optimisations must retain all functionality and safeguards. Object renaming
  must update every dependency while preserving brackets in titles, literal
  text, encodings, localisation, histories and the intended object semantics.
  Use realistic large-site cases to measure performance and verify the result.
* Respect the existing Latin-1/Windows-1252 application sources and UTF-8 database
  boundary. Do not silently re-encode existing files. Review PHP, database
  resources, `r/`, templates, histories and exports together.
* Test the actual application paths, success cases, denials, malformed input,
  failures, interruptions and repeated operations in disposable installations
  and databases. Maintain meaningful expected results; do not weaken tests to
  obtain a passing run. Record exact scope, runtime and material limits.
* Document configuration, supported behaviour, operation, rollback and validation.
  Commit the tested result to a new branch when requested. Do not change `main`
  or install into a production CMS unless explicitly instructed.

## Collaboration and verification

* Read the branch overview and relevant version-specific reports. Verify dated
  evidence against current refs before using it as a description of the source.
* Refresh a shared branch before publishing. Use an expected-head guard or a
  fast-forward update, and reconcile concurrent work rather than overwriting it.
* Keep source verification reproducible: identify the revision, changed paths,
  runtime, checks and material technical limits. Separate hypotheses from
  observations and preserve failing evidence when investigating a defect.
* Complete the requested scope. Broaden verification when a new change, failure
  or unresolved technical concern justifies it.

## Public documentation

Keep public documentation, release notes, pull requests and comments focused on
product behaviour, reproducible validation and technical limitations. Use
invented examples and reserved example domains. Keep customer or installation
identifiers, private contacts, internal work orders, correspondence, ticket
instructions and internal acceptance or deployment decisions out of public
texts. Record private project coordination outside this repository. Apply this
rule to checkpoints and validation reports as well as handbook pages.

Write public repository descriptions, handbook prose, release notes, issue and pull request titles and descriptions, and maintainer comments in British English. Preserve literal interface labels, identifiers, file paths and language-specific test data. See the [documentation guide](docs/documentation-guide.md).
