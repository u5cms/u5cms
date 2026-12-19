# u5CMS 12.10.46

**[Classic handbook →](docs/README.md)** · [Downloads](https://github.com/u5cms/u5cms/releases) · [Branch guide](BRANCHES.md) · [u5CMS website](https://yuba.ch/u5cms/)

## Which version of u5CMS are you using?

| Feature | u5CMS Classic | u5CMS NG |
| --- | --- | --- |
| Status | Stable | Alpha |
| Version | 12.x | 1.x |
| Backend | `/u5admin/` | `/u5/` with live preview or `/u5admin/` |
| Syntax | Classic u5CMS syntax | Markdown-based NG syntax |
| Guide | **[Classic handbook](docs/README.md)** | **[NG handbook](https://github.com/u5cms/u5cmsng/blob/main/docs/README.md)** |

[Moving from Classic to NG?](https://github.com/u5cms/u5cmsng/blob/main/docs/ng/upgrade.md) Try the upgrade on a copy of your site first.

## Documentation and tutorials

**[Read the u5CMS Classic handbook](docs/README.md)** — practical guides, complete page sources and reproducible exercises in British English.

**[Start with the illustrated questionnaire lesson](docs/questionnaires.md)**: create the objects, paste the source, submit the pictured answers and check their chart. The handbook also shows the [two mailing previews](docs/serial-mail.md#compare-the-two-real-previews) and the [calendar-to-saved-list example](docs/calendar.md#2-choose-save-and-reopen).

u5CMS is a multilingual content management system with reusable page objects, media, protected areas and forms backed by MariaDB/MySQL. Start with the task you want to complete:

| I want to… | Step-by-step guide |
| --- | --- |
| Set up an empty website | [Install u5CMS](docs/installation.md) |
| Create, save and publish my first page | [Your first page](docs/first-page.md) |
| Build a form and export its responses | [Workshop registration form](docs/forms.md) |
| Build a questionnaire and understand its statistics | [Complete questionnaire](docs/questionnaires.md) · [Counts, means and non-answers](docs/statistics.md) |
| Collect answers in several steps | [Multipage survey and export join](docs/forms/multipage-surveys.md) |
| Send a personalised mailing | [Selection, preview, test and send](docs/serial-mail.md) |
| Display stored form data | [DAT tutorial](docs/dat.md) · [Recipes](docs/dat/recipes.md) · [Parameters a–n](docs/dat/parameters.md) |
| Read submitted fields in PHP | [`gfdf` report](docs/forms/gfdf.md) |
| Add a calendar and publish workshop dates | [Date picker, save and event list](docs/calendar.md) |
| Let people maintain their own saved entries | [Equipment lending list](docs/forms/manage-entries.md) |
| Build a form that configures other forms | [DynaForm: the complete room-handover tutorial](docs/dynaform.md) |
| Add attachments and display their generated links | [Two-attachment example](docs/forms/uploads.md#build-a-two-attachment-example) |
| Maintain or update an existing installation | [Configuration](docs/configuration.md) · [Updates and recovery](docs/updates-backups.md) |

**Learn by building:** [first page](docs/first-page.md) → [first form](docs/forms.md) → [editable records](docs/forms/manage-entries.md) → [DynaForm](docs/dynaform.md). Each exercise gives concrete object names, source examples and visible results. The DynaForm exercise supplies [all eight component sources](docs/dynaform/example/README.md).

For other tasks, use the [handbook index](docs/README.md). The [branch guide](BRANCHES.md) identifies which development features belong to V13–V17. Downloads, the original manuals and additional tutorials are on [yuba.ch](https://yuba.ch/u5cms/).

## Release history

<details>
<summary>Release notes and maintenance changes</summary>

Version 12.10.46 applies federated recovery policy and limits repeated failed reset attempts. [Release notes](docs/release-12.10.46.md)

Version 12.10.45 keeps public media available during unrelated membership updates. [Release notes](docs/release-12.10.45.md).

Version 12.10.44 restores the submit button after successful Turnstile verification. [Release notes](docs/release-12.10.44.md).

Version 12.10.43 keeps the bookmarked section in view after switching between classic desktop and mobile layouts. [Release notes](docs/release-12.10.43.md).

Version 12.10.40 includes the optional [evidence box](docs/authenticated-messaging/einrichten.md) and its database migration. [Release notes](docs/release-12.10.40.md).

Version 12.10.39 keeps unchanged public images available during page edits. [Release notes](docs/release-12.10.39.md).

Version 12.10.38 shows the last edit time and operator on PIDVESA resource names. [Release notes](docs/release-12.10.38.md).

Version 12.10.37 skips HTML link parsing when exporting code without link tags. [Release notes](docs/release-12.10.37.md).

Version 12.10.34 preserves database index definitions on restore, counts survey responses for either field attribute order and aligns CSV rows with their headers. [Release notes](docs/release-12.10.34.md).

Version 12.10.33 aligns the Public files close control with the other backend windows and fixes Escape while filtering. [Release notes](docs/release-12.10.33.md).

Version 12.10.31 puts the upload first and adds Open file, Localize and Delete. [Release notes](docs/release-12.10.31.md).

Version 12.10.30 moves the public file manager to S (Special funcs), directly below form data. [Release notes and instructions](docs/release-12.10.30.md).

Version 12.10.29 adds public named downloads to D objects. [Release notes and instructions](docs/release-12.10.29.md).

Version 12.10.28 corrects Rename on installations with existing read-only mutex files and reports the actual recovery state. [Release notes](docs/release-12.10.28.md).

Version 12.10.27 gives the classic return-to-mobile tab a white phone outline on anthracite. [Release notes](docs/release-12.10.27.md).

Version 12.10.26 restores edge-docked tabs for classic navigation and the return-to-mobile switch. Responsive navigation and design2026 retain their own controls. [Release notes](docs/release-12.10.26.md).

Version 12.10.25 adds consistent vector icons and keyboard support for classic navigation tools and the return-to-mobile switch. [Release notes](docs/release-12.10.25.md).

Version 12.10.24 fixes validation and confirmation in existing form layouts. [Release notes](docs/release-12.10.24.md).

Version 12.10.23 restores field-level feedback for authenticated forms. [Release notes](docs/release-12.10.23.md).

Version 12.10.22 adds explicit native receipt copies with protected information text and checks required controls against the stored evidence form. [Release notes](docs/release-12.10.22.md).

Version 12.10.21 retains the queued recipient after an explicit mail transport rejection, allowing the next cron call to retry without skipping it or repeating a later recipient. [Release notes](docs/release-12.10.21.md).

Version 12.10.20 preserves search keys and access fields omitted by native media-caption forms. [Release notes](docs/release-12.10.20.md).

Version 12.10.19 serialises simultaneous mail queue cron requests so competing workers cannot deliver the same queued recipient twice. [Release notes](docs/release-12.10.19.md).

Version 12.10.18 renders form-data lists one record at a time, avoiding complete-table memory copies while retaining the existing output and controls. [Release notes](docs/release-12.10.18.md).

Version 12.10.17 applies the configured administrator restriction when changing form-data status or reviewer assignments. Explicitly relaxed access remains available. [Release notes](docs/release-12.10.17.md).

Version 12.10.16 waits for existing response fields to load before browser edit, delete and MF/MFS submissions. [Release notes](docs/release-12.10.16.md).

Version 12.10.15 detects conflicting form saves within the same second. [Release notes](docs/release-12.10.15.md).

Version 12.10.14 avoids a PHP deprecation when opening saved search destinations. [Release notes](docs/release-12.10.14.md).

Version 12.10.13 fixes a browser exception when a saved search term is no longer on the page. [Release notes](docs/release-12.10.13.md).

Version 12.10.12 corrects alternate-language URLs on sites with unused language slots. [Release notes](docs/release-12.10.12.md).

Version 12.10.11 decodes legacy `%u` search links without PHP 8.4 deprecation output and restores alternate-language metadata on PHP 8. [Release notes](docs/release-12.10.11.md).

Version 12.10.10 retains the standard empty-string column default when a database backup is restored. [Release notes](docs/release-12.10.10.md).

Version 12.10.9 prevents ordinary form-export cells from being interpreted as spreadsheet formulae while preserving empty, multilingual and legacy entity-encoded values. [Release notes](docs/release-12.10.9.md).

Version 12.10.8 serialises versioned form edits so simultaneous saves cannot leave two active versions of one response. [Release notes](docs/release-12.10.8.md).

Version 12.10.7 restores CSS editor saving and uses the stored revision when an editor opens a resource. [Release notes](docs/release-12.10.7.md).

Version 12.10.6 preserves compound fragments and short relative return queries after login. It adds a cumulative SQL comparison of ordinary form behaviour since 12.9.5. [Release notes](docs/release-12.10.6.md).

Version 12.10.5 preserves complete backend SAML return URLs, including media resource names, through login. [Release notes and verification](docs/release-12.10.5.md).

Version 12.10.4 corrects the optional Trusted Device installer for locally formatted login forms and commented configuration examples. [Release notes and verification](docs/release-12.10.4.md).

Version 12.10.3 frees obsolete browser places after a password change and returns to browser management after ordinary login with JavaScript disabled. [Upgrade and release notes](docs/release-12.10.3.md).

Version 12.10.2 keeps the trusted-browser management page open for login and returns the account holder there after signing in. [Upgrade and release notes](docs/release-12.10.2.md).

Version 12.10.1 restores trusted-browser registration and revocation in the browser and improves recovery after a database read error. [Upgrade and release notes](docs/release-12.10.1.md).

Version 12.10.0 consolidates the stable 12.9.5 updates. When archived sender evidence is enabled, forms that depend on per-user version checks are rejected before storage or mail delivery. [Upgrade and release notes](docs/release-12.10.0.md).

Optional archived-SAML sender evidence for authenticated forms. [Installation and release notes](docs/release-12.9.5.15.md).

New and edited pages remain searchable during index recovery. Protected forms on the same page have independent Turnstile widgets. [Release notes](docs/release-12.9.5.14.md).

Full indexing resumes after a visitor leaves and can make progress past an interrupted resource. [Release notes](docs/release-12.9.5.13.md).

Switching accounts on a trusted browser now retains the newly selected account and revokes the previous registration on that browser. [Release notes](docs/release-12.9.5.12.md).

Search indexing now runs through background requests after the page has loaded. Batches, pauses and lock handling continue without hidden index frames repeatedly activating the browser tab loading indicator. The same transport handles automatic access updates. [Release notes](docs/release-12.9.5.11.md).

Optional trusted-browser sessions now support a configurable maximum per account, individual revocation and multiple cloud browser profiles. The feature remains disabled by default. [Configuration and user guide](docs/trusted-browsers.md).

The homepage selector loads only page names and homepage flags, including on large multilingual sites. Saving validates the selected page before switching the homepage in one database statement.

Ordinary saves remain available while indexing and backups run. A save marks pending index work on the server. Single-resource and full indexing coordinate through the same lock, respect pending Rename operations and bound database lock waits.

Full indexing runs in resumable batches. The search page shows the date of the last successfully completed full index. An interrupted or failed attempt leaves that date intact. Rename also bounds the lock wait on its own database connection. After a database conflict, the existing recovery plan allows the same operation to finish.

The stable release includes memory-efficient search, corrected resource renaming and configurable SELF permissions. Existing installations continue to associate records with the individual user unless their administrator enables domain-based ownership.

[Trusted-browser sessions in 12.9.5.10](docs/release-12.9.5.10.md) · [Media access provisioning in 12.9.5.8](docs/release-12.9.5.8.md) · [Non-blocking saves and fast Rename in 12.9.5.7](docs/release-12.9.5.7.md) · [Save and index coordination in 12.9.5.6](docs/release-12.9.5.6.md) · [Rename lock handling in 12.9.5.5](docs/release-12.9.5.5.md) · [Cumulative changes since 12.9.5](docs/release-12.9.5.4.md) · [SELF permissions](docs/onlymine.md) · [Branch guide](BRANCHES.md)

</details>

## About u5CMS

u5CMS combines multilingual page editing, reusable content objects, media, protected areas and forms backed by MariaDB/MySQL. The backend keeps source, metadata and histories together, while visitor-facing pages use the installation's own templates and settings.

The [handbook](docs/README.md) explains supported workflows through practical examples and repeatable observations. The [branch guide](BRANCHES.md) distinguishes the stable source from development features. Existing tutorials and additional reference material are available on the [u5CMS website](https://yuba.ch/u5cms/).

u5CMS is distributed under [GNU GPLv3](LICENSE). Retain the licences and matching dependencies when redistributing it.
