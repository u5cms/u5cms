# u5CMS Classic handbook

<a id="u5cms-handbook"></a>

## Which version of u5CMS are you using?

| Feature | u5CMS Classic | u5CMS NG |
| --- | --- | --- |
| Status | Stable | Alpha |
| Version | 12.x | 1.x |
| Backend | `/u5admin/` | `/u5/` with live preview or `/u5admin/` |
| Syntax | Classic u5CMS syntax | Markdown-based NG syntax |
| Guide | **[Classic handbook](#summary)** | **[NG handbook](https://github.com/u5cms/u5cmsng/blob/main/docs/README.md)** |

[Moving from Classic to NG?](https://github.com/u5cms/u5cmsng/blob/main/docs/ng/upgrade.md) Try the upgrade on a copy of your site first.

## Summary

If this is your first visit to the backend, start with [Create and publish your first page](first-page.md). It takes you from the page list to a saved page you can share. If you already have a site open, choose the task below that matches what you want to change.

**Start with a pictured lesson:** [Build the workshop questionnaire](questionnaires.md). Follow the marked controls from a new page to a saved response, then [read the actual chart](statistics.md). Every picture uses the same invented objects and answers as the copyable source.

![The real workshop questionnaire used in the illustrated lesson, filled with its first practice response.](images/handbook/04-questionnaire-filled.png)

## Learn through complete examples

Each tutorial gives the page object names, complete source to paste, the next action and the result to check. Create new exercise objects on a practice installation. Keep existing pages and shared fragments until you have checked what uses them.

| Build this | What you will check |
| --- | --- |
| [First page](first-page.md) | Saved text, language and the visitor page |
| [Registration form](forms.md) | Required answer, saved record and CSV export |
| [Questionnaire](questionnaires.md) | Four known evaluations with a numerical scale and a category question |
| [Statistics](statistics.md) | Counts, percentages, valid sample, mean, sample deviation and median |
| [Multipage survey](forms/multipage-surveys.md) | Two forms, remembered address, incomplete participation and an executable export join |
| [Mailing](serial-mail.md) | Recipient selection, per-person conditions, preview, test and delivery |
| [DAT course directory](dat.md) | Shared/personal lists and linked detail pages |
| [DAT recipe page](dat/recipes.md) | Limits, separators, conditional labels, notes and reviewed status |
| [`gfdf` report](forms/gfdf.md) | Individual packed fields, missing values, encoding and escaped output |
| [Calendar and workshop dates](calendar.md) | Shipped date picker, form save and a persistent event list |
| [Editable equipment list](forms/manage-entries.md) | Contributors add, revise and withdraw their own entries |
| [Two attachments](forms/uploads.md) | Upload completion, saved file links and reader access |
| [DynaForm](dynaform.md) | A complete eight-component form builder and revised answers |

The [example source catalogue](examples/README.md) links the named objects and supporting code. The [laboratory](labs/questionnaires-2026-11-29.md) explains how the questionnaire, statistics, DAT, PHP, calendar, survey and mail exercises were run.

<a id="topics"></a>
<a id="learn-through-an-exercise"></a>

## Edit a website

| I want to… | Guide |
| --- | --- |
| Create a page, choose its language and open the saved result | [Your first page](first-page.md) |
| Write headings, link pages or reuse a passage in several places | [Editing and formatting](editing.md) |
| Recover a passage after an edit or a save conflict | [Compare text versions and recover a passage](editing.md#recover-text-from-an-earlier-version) |
| Put a page on the menu, choose the homepage or change visibility | [Pages, navigation and the homepage](navigation.md) |
| Add an accessible picture, link a PDF or replace a shared file | [Images and documents](media.md) |
| Change the object name used in existing links | [Rename a resource](renaming.md) |
| Give ChatGPT an editorial task with a clear result | [Using ChatGPT with u5CMS](using-chatgpt.md) |

## Build a form or a small application

Start with [a registration form and its CSV export](forms.md#a-worked-registration-form). For the two examples featured on yuba.ch, continue with [the survey and its reviewed results](forms/survey-results.md), then [a list that contributors can edit (Scenario 2)](forms/manage-entries.md).

To learn by building, follow these exercises in order:

1. **Register one workshop participant.** Create the form, submit it and find the saved value in the [CSV export](forms.md).
2. **Publish reviewed suggestions.** Collect two responses and choose which appears in the [results table](forms/survey-results.md).
3. **Lend equipment.** Give each contributor an [editable list of their own items](forms/manage-entries.md).
4. **Configure room handovers through a form.** Build [DynaForm](dynaform.md), using its eight complete page sources, then add a new question without changing the answering page's code.

| When you need to… | Continue with |
| --- | --- |
| Show selected fields from saved records in a list and on a detail page | [Display records with DAT](dat.md) · [DAT parameter reference](dat/parameters.md) |
| Let each person return to one saved response | [One revisable response (Scenario 1)](forms/manage-entries.md#when-each-person-needs-just-one-response) |
| Choose a personal or shared revisable response | [MF and MFS: selection, versions and conflicts](forms/mf-mfs.md) |
| Build a configuration form which generates other forms | [DynaForm: room-handover tutorial](dynaform.md) · [Complete component sources](dynaform/example/README.md) · [Field and code reference](dynaform/schema.md) |
| Add attachments and display their generated links | [Form uploads](forms/uploads.md) |
| Collect answers over two pages and match the exports | [Multipage surveys](forms/multipage-surveys.md) |
| Design answer scales and interpret charts | [Questionnaires](questionnaires.md) · [Statistics](statistics.md) |
| Send individual messages to selected respondents | [Personalised serial mail](serial-mail.md) |
| Read one submitted value in a PHP calculation/report | [`gfdf`: get form data field](forms/gfdf.md) |
| Choose a date and show the saved event | [Calendar and workshop date list](calendar.md) |
| Keep evidence of who submitted an authenticated message | [Authenticated messaging with sender evidence](authenticated-messaging.md) |
| Set up an evidence-enabled site and verify a retrieved records package | [Set-up and acceptance checks](authenticated-messaging/einrichten.md) |
| Preserve and examine a message for court proceedings or an audit | [Evidence chain, signatures and worked examination](authenticated-messaging/evidence.md) |

## Set up and run an installation

| Task | Guide |
| --- | --- |
| Start a site or change the settings of an existing one | [Install a new site](installation.md) · [Configuration](configuration.md) |
| Change a stylesheet and check what visitors receive | [Edit and check a site stylesheet](stylesheets.md) |
| Decide who can sign in, edit pages or see particular form records | [Accounts, permissions and SELF records](permissions.md) |
| Connect an identity provider or choose the correct protocol/branch | [SAML and OpenID Connect](federation.md) · [SAML setup](saml.md) |
| Register a browser for an account or manage its allowance | [Trusted Device for account holders](trusted-device/usage.md) · [Setup and troubleshooting](trusted-browsers.md) |
| Check a saved revision from a local PHP service | [Active page](revision-check.md) · [Shared HTML template](template-revision-check.md) |
| Find out why a page is missing from search | [Search and indexing](search-indexing.md) |
| Configure mail delivery and investigate failures | [Email delivery](email.md) |
| Investigate a recovery delay or look up an original transaction ID | [Password recovery and transaction history](permissions.md#password-recovery-and-transaction-history) |
| Check a stable release before publication | [Release acceptance and required tag checks](release-acceptance.md) |
| Update or restore a site | [Updates, backups and recovery](updates-backups.md) |
| Spot capacity problems across several sites | [Server monitoring](server-monitoring.md) |

## Versions and examples

Read the handbook on the branch that matches your installation. The [branch guide](../BRANCHES.md) identifies the stable and development lines. Examples use reserved domains such as `example.org`. Add your site's installation directory to paths such as `/u5admin/` when applicable.

| Development branch | Feature reference |
| --- | --- |
| V13 | [Additional image formats](https://github.com/u5cms/u5cms/blob/V13-more-Img-Formats/u5admin/image-formats/README.md) |
| V14 | [Typed code resources](https://github.com/u5cms/u5cms/blob/V14-JS-CSS-HTML-Exports/docs/12.11.0-code-assets.md) |
| V15 | [OpenID Connect](https://github.com/u5cms/u5cms/blob/V15-Phrase-Search-and-OIDC/docs/oidc.md) |
| V16 | [Default site design](https://github.com/u5cms/u5cms/blob/V16-Default-Design/docs/12.15.0-default-design.md) |
| V17 | [Responsive rendering](https://github.com/u5cms/u5cms/blob/V17-New-Responsive-Layouts/docs/responsive-design.md) |

## Further reference

The [illustrated backend reference (PDF)](../u5admin/u5shortreference.pdf) gives a one-page view of the editor. The [original manual and introduction video](https://yuba.ch/index.php?c=u5cmsmanual&l=en) cover the wider system. For specialist workflows, see the original guides to [conference submissions and reviews](https://yuba.ch/index.php?c=u5econgress&l=en) and [PayPal forms](https://yuba.ch/index.php?c=u5epaypal&l=en).

## Documentation conventions

Authors can use the [documentation guide](documentation-guide.md) and [topic template](_templates/topic.md). The [documentation laboratory](labs/README.md) records which versions and workflows were exercised.
