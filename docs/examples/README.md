# Copyable handbook examples

[Handbook](../README.md)

## Summary

Use these complete page sources with their linked exercises. Each text file is the content of one named **P** object, including any CMS/HTML/PHP boundaries. It is not a database dump or an automatic site installer.

**For** authors following the handbook. **Version** exercises checked on stable 12.10.20. **You need** a practice installation and the reading/editing permissions stated in the linked tutorial.

## Put a source into a new object

1. Open the linked instructions first. Check the full object list, dependencies and intended readers.
2. In **P → new**, create the exact object name, or use a consistent fresh prefix if it already exists. Do not paste over an unrelated existing page.
3. Open the new page in English and paste the entire text file into its content field. Save with **s** and open with the **letter P**. PHP examples also need the explicitly described PHP permission.
4. Complete the tutorial's submission and result checks. A fragment such as `youremail` belongs inside its parent form and is not a standalone form.

| Page object | Complete source | Worked procedure |
| --- | --- | --- |
| `courseentry` | [Page source](pages/courseentry.txt) | [Instructions](../dat.md) |
| `courses` | [Page source](pages/courses.txt) | [Instructions](../dat.md) |
| `coursedetail` | [Page source](pages/coursedetail.txt) | [Instructions](../dat.md) |
| `mycourses` | [Page source](pages/mycourses.txt) | [Instructions](../dat.md) |
| `mycourse` | [Page source](pages/mycourse.txt) | [Instructions](../dat.md) |
| `datcheck` | [Page source](pages/datcheck.txt) | [Instructions](../dat/parameters.md) |
| `workshoppoll` | [Page source](pages/workshoppoll.txt) | [Instructions](../forms/survey-results.md) |
| `pollresults` | [Page source](pages/pollresults.txt) | [Instructions](../forms/survey-results.md) |
| `polltitles` | [Page source](pages/polltitles.txt) | [Instructions](../forms/survey-results.md) |
| `loanentry` | [Page source](pages/loanentry.txt) | [Instructions](../forms/manage-entries.md) |
| `myloans` | [Page source](pages/myloans.txt) | [Instructions](../forms/manage-entries.md) |
| `timepreference` | [Page source](pages/timepreference.txt) | [Instructions](../forms/manage-entries.md) |
| `youremail` | [Page source](pages/youremail.txt) | [Instructions](../forms/multipage-surveys.md) |
| `workshopchoice` | [Page source](pages/workshopchoice.txt) | [Instructions](../forms/multipage-surveys.md) |
| `workshopformat` | [Page source](pages/workshopformat.txt) | [Instructions](../forms/multipage-surveys.md) |
| `workshopthanks` | [Page source](pages/workshopthanks.txt) | [Instructions](../forms/multipage-surveys.md) |
| `workshopevaluation` | [Page source](pages/workshopevaluation.txt) | [Instructions](../questionnaires.md) |
| `evaluationthanks` | [Page source](pages/evaluationthanks.txt) | [Instructions](../questionnaires.md) |
| `evaluationreport` | [Page source](pages/evaluationreport.txt) | [Instructions](../forms/gfdf.md) |
| `evententry` | [Page source](pages/evententry.txt) | [Instructions](../calendar.md) |
| `eventsaved` | [Page source](pages/eventsaved.txt) | [Instructions](../calendar.md) |
| `events` | [Page source](pages/events.txt) | [Instructions](../calendar.md) |
| `evaluationdat` | [Page source](pages/evaluationdat.txt) | [Instructions](../dat/recipes.md) |

## Other complete examples

| Example | Source and instructions |
| --- | --- |
| Join the two survey exports | [Python 3 script](survey/join-survey.py) · [Inputs, command and expected output](../forms/multipage-surveys.md#4-reproduce-the-join-without-manual-row-matching) |
| Personalised mail from final-step survey records | [Field values and message](../serial-mail.md#2-compose-the-job) |
| Personalised mail from imported spreadsheet rows | [Tab-separated data and matching template](../serial-mail.md#copy-a-concrete-spreadsheet-example) |
| DynaForm room handover | [All eight builder components](../dynaform/example/README.md) |
| Two form attachments | [Complete entry/list/detail sources](../forms/uploads.md#build-a-two-attachment-example) |

The browser exercises load the named sources from their tutorial text. Recheck the downloadable copies whenever a tutorial changes so readers receive the same example from either route.
