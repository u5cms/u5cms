# Collect a workshop survey over two pages

[Documentation home](../README.md) · [Forms and exports](../forms.md)

## Summary

Use one form per step. Its hidden `thanks` field opens the next page after u5CMS saves the answer. This exercise asks participants to choose a workshop, then give their name and attendance preference. Both forms record the same email address so the organiser can match the two exports and see who stopped after the first step.

**For** form authors and editors with access to **Form data**. **Version** checked on u5CMS 12.10.4 and rechecked on 12.10.20. **You need** a test installation, four page objects and separate browser profiles. The exercise uses a named survey with one response per email address as its working assumption.

## What Alex will see

Alex chooses **Map reading** on the first page, then supplies **Alex / Online** on the second. The same email address appears on both. You will create these two real screens from the four page sources below.

![The actual first survey step with Alex's plus address, Map reading selected and Save and continue.](../images/handbook/09-survey-step-one.png)

![The actual second survey step with the same prefilled address, Alex, Online and Finish survey.](../images/handbook/10-survey-step-two.png)

## 1. Create the four pages

In the backend, create the page objects below and paste each example into its English content field. Give them the same reading permissions and keep the object and field names identical in each language. If a page called `youremail` already exists, inspect it before using it. Other forms may include it. A separate exercise can use another fragment name if both includes are updated to match.

| Create this exact object | What to paste | How it is reached |
| --- | --- | --- |
| `youremail` | The shared email-field source | Included inside each form with `[$$$:youremail]` |
| `workshopthanks` | The completion heading | The final form's `thanks` value |
| `workshopformat` | The second-step form | The first form's `thanks` value |
| `workshopchoice` | The first-step form | Your starting browser address |

Create the objects in that order so that each destination already exists when you try the step leading to it. For every object use **P → new → name is available → insert new item**, select **English**, paste the complete matching source and choose **s**. The [pictured page-creation procedure](../questionnaires.md#1-create-the-two-objects) shows these controls.

### `youremail`

```text
[h:]
<label for="youremail_mandatory">Email address</label>
<input type="email" required name="youremail_mandatory" id="youremail_mandatory"
       onchange="document.getElementById('survey-email-store').src='saveyouremail.php?youremail='+encodeURIComponent(this.value)">
<iframe hidden id="survey-email-store" title="Remember the address"></iframe>
<iframe hidden src="writeyouremail.php" title="Restore the address"></iframe>
[:h]
```

The first helper remembers the entered address in the site's `youremail` cookie when the field changes. The second fills the next page's field. Keep the input ID and name as shown. The cookie is persistent and is shared by visits in the same browser profile. For a shared kiosk, keep just the label and input, remove `onchange` and both iframes, and ask for the address on each step.

### `workshopchoice`

```text
[fo:]
[fi:]
[le:]1 of 2. Choose a workshop[:le]
[$$$:youremail]
[h:]
<input type="hidden" name="thanks" value="workshopformat">
<input type="hidden" name="in2my" value="off">
<input type="hidden" name="em2cu" value="off">
<input type="hidden" name="em2me" value="off">
<label for="survey-topic">Workshop</label>
<select id="survey-topic" name="topic_mandatory">
  <option>Map reading</option><option>Bookbinding</option>
</select>
<button type="submit">Save and continue</button>
[:h]
[:fi]
[:fo]
```

### `workshopformat`

```text
[fo:]
[fi:]
[le:]2 of 2. How will you attend?[:le]
[$$$:youremail]
[h:]
<input type="hidden" name="thanks" value="workshopthanks">
<input type="hidden" name="in2my" value="off">
<input type="hidden" name="em2cu" value="off">
<input type="hidden" name="em2me" value="off">
<label>First name <input name="firstname_mandatory" required></label>
<label for="survey-attendance">Attendance</label>
<select id="survey-attendance" name="attendance_mandatory">
  <option>Online</option><option>In person</option>
</select>
<button type="submit">Finish survey</button>
[:h]
[:fi]
[:fo]
```

### `workshopthanks`

```text
[[[Survey complete]]]
Thank you. Your attendance preference has been saved.
```

The first two pages each contain a separate form and one copy of the shared field. The final page contains the confirmation. The three mail switches suppress the automatic notifications for each step of this exercise.

## 2. Walk through as a participant

1. Open `index.php?c=workshopchoice&l=en`. Enter `alex+workshop@example.org`, choose **Map reading**, then **Save and continue**.
2. On page two, check the prefilled address, enter **Alex**, choose **Online** and select **Finish survey**. The **Survey complete** heading appears.
3. In another browser profile, enter `jo@example.org`, choose **Bookbinding**, then finish as **Jo**, **In person**. In a fresh profile, start one more survey as `lee@example.org` and close it after the first step.

## 3. Match the two exports

Open **S → special functions → form data**. On the `workshopchoice` row select **xls** to download its CSV. Repeat for `workshopformat`. Import both files as UTF-8 with a semicolon delimiter. Keep the first export as the list of starts. Match each `youremail*` in that list to the same column in the second export and bring across `firstname*` and `attendance*`. Keep unmatched starts visible.

![The actual Form data list, with the xls links for workshopchoice and workshopformat marked.](../images/handbook/11-survey-export-links.png)

In the picture, **1** downloads the starts from `workshopchoice`; **2** downloads the finishes from `workshopformat`. Save them as `workshopchoice.csv` and `workshopformat.csv` so the command in the next section can use those exact filenames. Do not join the records by their database IDs: each step creates its own IDs.

| Address from step one | Workshop | First name from step two | Attendance |
| --- | --- | --- | --- |
| alex+workshop@example.org | Map reading | Alex | Online |
| jo@example.org | Bookbinding | Jo | In person |
| lee@example.org | Map reading | — | — |

An empty match shows a start without a corresponding finish. Each step has its own record ID and submission time. If an address occurs twice in either export, or appears only in step two, set those rows aside for review before counting people. A shared mailbox or a corrected address can make a one-to-one match ambiguous. For a survey that permits repeat participation, choose a distinct response identifier for each run.

## 4. Reproduce the join without manual row matching

Download [join-survey.py](../examples/survey/join-survey.py). It uses Python 3's standard library. Rename the two exported files to `workshopchoice.csv` and `workshopformat.csv`, put them beside the script and run:

```sh
python3 join-survey.py workshopchoice.csv workshopformat.csv workshop-joined.csv
```

Expect **3 starts; 2 finishes; 1 incomplete**. Open `workshop-joined.csv` as UTF-8 with a semicolon delimiter. Alex and Jo have `Complete=yes`; Lee has `Complete=no` and empty final-step answers. The script writes a new file and refuses to overwrite an existing one.

It checks the actual header names, preserves the plus sign in Alex's address, keeps incomplete starts and rejects repeated addresses, repeated layout headers and finishes without starts. It matches the trimmed address exactly; it does not merge different case/spelling or remove plus-address tags. Resolve an ambiguity in your source selection before joining. The script is for this named one-response-per-address exercise, not for arbitrary repeated participation.

## Add a third page

Create a new page such as `workshopaccess` with its own native `[fo:]` form and include `[$$$:youremail]` **inside** it. Give its `thanks` field the value `workshopthanks`. Change only `workshopformat`'s existing `thanks` value from `workshopthanks` to `workshopaccess`, then walk the entire sequence again. Each step saves immediately and has its own export. Extend the matching by the same deliberately chosen identifier; the two-input script above still joins only its two named steps.

The email cookie prefill improves convenience. It neither proves ownership of the address nor makes the steps one transaction. If someone changes the address on step two, the first record still has the original address. Use the export check to detect the unmatched pair.

## If the result differs

| Observation | What to check |
| --- | --- |
| Page two opens with an empty or unexpected address | Check the visible address before submitting. Use the same browser profile, check the fragment is inside each form, or type the address again. |
| Step one is present after a participant closed the survey | Each submit saves immediately. Use the matching step-two row when counting completions. |
| The thank-you page opens after the first question | Check the first page's `thanks` value is `workshopformat` and the second's is `workshopthanks`. |

The same final-step records can provide the recipients for a [personalised serial mail](../serial-mail.md). The [original multipage survey guide](https://yuba.ch/index.php?c=u5emultiquest&l=en) describes the supplied email helpers.
