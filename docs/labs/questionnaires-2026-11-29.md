# Questionnaire and application handbook exercises

[Handbook](../README.md) · [Documentation laboratory](README.md)

## Summary

The questionnaire, statistics, PHP field reader, DAT recipes, calendar, multipage export join and mailing examples were exercised in a disposable local u5CMS installation on 29 November 2026. The browser loaded the page sources printed in the guides. Responses went through the normal form handler and the mailing used a loopback SMTP receiver.

**For** maintainers and authors repeating the examples. **Application baseline** stable 12.10.20, source commit `a503777937976e441dc3ca66071c4b3c499a2aea`. **Runtime** PHP 8.4.27, MariaDB 11.8.9 and Chromium Headless Shell 156.0.8078.79. **Scope** the named exercises and local delivery below.

## Results

| Exercise | Executed path | Observed result |
| --- | --- | --- |
| Questionnaire | Printed `workshopevaluation` source, empty required submission, four normal browser submissions and completion pages | Four records with the intended scale/category/text values |
| Statistics | Real chart, chart subframes and numerical-summary endpoint | Four selected records; the four chosen scale options each 25%; Morning/Afternoon each 50%; numerical `n*=3`, mean 3.00, sample SD 2.00, median 3.00 |
| Chart filtering/access | Distinctive word `compass`; separate signed-out browser | One record and 100% in its category; signed-out browser receives no response data |
| `gfdf` | Printed PHP report and actual `headcsv`/`datacsv` query | Correct first/mandatory fields; absent field returns `null`; empty answer stays empty; semicolon, accents and literal comparison signs survive display |
| DAT | Printed recipe source and native data-view notes/status controls | Four-row table; newest reference; different field separators; one conditional label; one reviewed row after note/status change; withdrawal restores the original selection |
| Calendar | Shipped calendar scripts, popup selection, ordinary form save and DAT list | Choosing day 18 updates the date to 2027-02-18 without clearing the title; two submitted events remain in entry order |
| Multipage survey | Three independent browser profiles; two forms; two actual CSV downloads | Three starts, two finishes, a remembered plus address and one incomplete response |
| Export join | Printed Python script on those CSV downloads | Three joined starts, two completions; incomplete start retained; existing output and duplicate addresses rejected |
| Survey mailing | Final-step selection, text filter, both personalised previews, save, test, send and job information | Two individually addressed messages with the correct subject, greeting and conditional sentence; SMTP envelopes and both plain/HTML bodies checked |
| Spreadsheet selection | Native import of eleven rows | Ten rows displayed while eleven records are selected |
| Printed spreadsheet mailing | Printed two-row TSV, status 7, unstarred template variables, actual previews and dry run | Two correctly personalised previews; successful test creates no additional delivery |
| Course directory and editable lists | Existing printed DAT and contributor-list sources | Shared/personal list/detail paths, ownership selection, add/edit/delete, version conflict and revisable response checks passed |

These checks exercise real local rendering, storage, export and SMTP delivery. They do not exercise an external identity provider, an internet mail service, a live booking system or every installation's custom page code. The calendar test concerns the shipped popup and the documented list, not subscription or recurrence features.

## Findings that changed the instructions

**Chart filters match substrings.** `Sample A` is not an exact-reference lookup in the chart: both search words occur elsewhere in the practice answers. The guide now uses the distinctive word `compass` and requires checking the chart's own count.

**Different numeric denominators are intentional.** The non-answer contributes to the distribution's four responses but not to the three-value numerical sample. The instructions show both denominators and the sample deviation formula.

**Read a packed field with a checked position.** Position zero is a valid match and `false` means an absent field. The PHP example handles that distinction, distinguishes absent from empty, and uses the CMS's text-output helper.

**An event list needs an explicit order.** Submitted date fields are packed values. The example states that its DAT list is in entry order, and explains how to get a chronological spreadsheet view rather than claiming an unsupported SQL sort on a submitted field.

## Repeat

Use the environment setup in the [laboratory instructions](README.md#repeat-the-independent-exercises), then run:

```sh
python3 tests/documentation-walkthrough.py
```

The walkthrough loads all 23 named tutorial page sources and verifies their [downloadable copies](../examples/README.md) match before inserting them into its disposable site. It calls [the handbook browser checks](../../tests/documentation-handbook.cjs), the existing DAT/form/survey/mail checks, and the other documentation checks. The new cases require no new application switch or migration.

The supporting export join uses Python's standard library and is available at [join-survey.py](../examples/survey/join-survey.py). Application source and release version are unchanged by this handbook expansion.

## Illustrated walkthrough

The [illustrated lessons](../images/handbook/README.md) use captures from the actual exercise states, including the two questionnaire objects created and saved in the backend. Source content is checked in the real save request before the questionnaire is answered. The capture helper trims unused layout space and adds labelled outlines around the controls discussed in the chapter. The PNGs retain the actual field values, counts, previews and saved results.
