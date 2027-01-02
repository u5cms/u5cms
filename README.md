# u5CMS V-NG

V-NG is an experimental branch based on the V17 responsive renderer. Open **Routes** in the page editor to try changes against saved public HTML in one language. The checker works locally. It sends no requests and installs no redirects.

[Public development notebook with Claude](https://github.com/u5cms/u5cms/issues/664) · [Try the island test](docs/page-routes.md#try-the-island-test)

**New in round fourteen.** [Check incoming links before editing a page](docs/page-routes.md#check-incoming-links-before-editing-a-page). Select `cabin` and look for the words visitors see today. Routes lists the pages to check, counts matching links and flags missing pages from the previous load. A match alone cannot tell you which words will change when you save.

- [Check link text without a rename](docs/page-routes.md#check-link-text-without-a-rename). Two links still lead to `cabin`. One now says **Cabin open in June** and the other still says **Stay**. Routes shows where to look in each saved copy, even if another link has lost a filter. To find out where the words came from, check the history of both pages.

- [See which link targets changed](docs/page-routes.md#see-which-link-targets-changed). Yesterday **Stay** led to `hut`. Today it leads to `cabin`. Routes shows the change even when every link matches the rename preview. You can see the counts for each page and the homepage menu separately.

- [Check for a first picture](docs/page-routes.md#check-for-a-first-picture). Yesterday the page showed `[trails]`. Today it shows a photograph. In **Routes**, choose **Proposed name only** to compare the two copies, even if the first one had no pictures. The counts show what changed on the page. To find out whether anyone edited it, check its history.

- [Compare pictures and links to pictures](docs/page-routes.md#compare-pictures-and-links-to-pictures). A picture can still be visible after the link to the full image has disappeared. Try an image rename in **Routes**, then select fresh copies of the pages. You can see how many pictures and how many links to the file each page should have, even if the total has stayed the same. The check uses saved addresses. It never opens an image.

- [Check the text of a link after a rename](docs/page-routes.md#check-the-text-of-a-link-after-a-rename). Two links can end up at the same address. Change the words on just one and Routes shows how many still use the original wording. Move a paragraph or add a third link to see where to look in each copy. Positions cannot tell you which link came first.

- [Which links already used the new name?](docs/page-routes.md#which-links-already-used-the-new-name) If a page linked to both `walks` and `trails` before a rename, one surviving link to `trails` can hide a loss. Routes checks for both, flags identical addresses and compares the two names separately if you rename back.

- [Recheck a preview before renaming](docs/page-routes.md#recheck-a-preview-before-renaming). If another editor moves a link from `home` to `maps`, the total stays the same. The checker names both pages and shows what changed. It also flags new form actions, missing captures and a page that has taken the proposed name. It cannot lock the site or verify a save.

- [Rehearse a rename](docs/page-routes.md#rehearse-a-rename) and check how it could affect [forms already open](docs/page-routes.md#forms-already-open).
- After renaming, check fresh copies for [stale form actions](docs/page-routes.md#check-fresh-forms) and [lost filters or fragments](docs/page-routes.md#try-a-missing-filter). Compare the [final bookmark address](docs/page-routes.md#check-where-an-old-bookmark-lands) with the preview.

[Bundled evidence box and archive verification](docs/authenticated-messaging/einrichten.md)

**[Documentation & tutorials →](docs/README.md)** · [Downloads](https://github.com/u5cms/u5cms/releases) · [Branch guide](BRANCHES.md) · [u5CMS website](https://yuba.ch/u5cms/)

## Documentation and tutorials

**[Read the u5CMS documentation](docs/README.md)** — practical guides, configuration examples and reproducible exercises in British English.

u5CMS is a multilingual content management system with reusable page objects, media, protected areas and forms backed by MariaDB/MySQL. Start with the task you want to complete:

| I want to… | Step-by-step guide |
| --- | --- |
| Set up an empty website | [Install u5CMS](docs/installation.md) |
| Create, save and publish my first page | [Your first page](docs/first-page.md) |
| Build a form and export its responses | [Workshop registration form](docs/forms.md) |
| Let people maintain their own saved entries | [Equipment lending list](docs/forms/manage-entries.md) |
| Build a form that configures other forms | [DynaForm: the complete room-handover tutorial](docs/dynaform.md) |
| Add attachments and display their generated links | [Two-attachment example](docs/forms/uploads.md#build-a-two-attachment-example) |
| Maintain or update an existing installation | [Configuration](docs/configuration.md) · [Updates and recovery](docs/updates-backups.md) |

**Learn by building:** [first page](docs/first-page.md) → [first form](docs/forms.md) → [editable records](docs/forms/manage-entries.md) → [DynaForm](docs/dynaform.md). Each exercise gives concrete object names, source examples and visible results. The DynaForm exercise supplies [all eight component sources](docs/dynaform/example/README.md).

For other tasks, use the [handbook index](docs/README.md). The [branch guide](BRANCHES.md) identifies which development features belong to V13–V17. Downloads, the original manuals and additional tutorials are on [yuba.ch](https://yuba.ch/u5cms/).

Includes the optional [12.9.5.15 form evidence module](docs/release-12.9.5.15.md).

New standard and conference sites use a responsive template. Navigation, forms and media adapt to the viewport. Existing sites retain their installed template and its mobile behaviour. The renderer continues to use the same page and database content in both modes. The [renderer documentation](docs/responsive-design.md) describes template selection, media sizing and the database table syntax. The [branch guide](BRANCHES.md) records the accepted predecessor and the comparison used to verify the new line.

## About u5CMS

u5CMS combines multilingual page editing, reusable content objects, media, protected areas and forms backed by MariaDB/MySQL. The backend keeps source, metadata and histories together, while visitor-facing pages use the installation's own templates and settings.

The [handbook](docs/README.md) explains supported workflows through practical examples and repeatable observations. The [branch guide](BRANCHES.md) distinguishes the stable source from development features. Existing tutorials and additional reference material are available on the [u5CMS website](https://yuba.ch/u5cms/).

u5CMS is distributed under [GNU GPLv3](LICENSE). Retain the licences and matching dependencies when redistributing it.
