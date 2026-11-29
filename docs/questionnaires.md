# Build a questionnaire you can analyse

[Handbook](README.md) · [Statistics](statistics.md) · [Two-page survey](forms/multipage-surveys.md)

## Summary

Build a workshop evaluation, submit four known answers and check the saved records. The next chapter calculates their frequencies, mean, sample standard deviation and median. This exercise uses the ordinary form handler and explicit option values, so the same answers work in the chart, CSV export, DAT and a PHP report.

**For** page authors and the person analysing responses. **Version** exercised on stable 12.10.20. **You need** a practice installation, permission to create pages and an administrator who can open **S → form data**.

## What you will build

You run workshops at a library and want to know whether participants found them useful. You will create the form below, submit four invented evaluations and open their statistics. Start with **Sample A** exactly as pictured. This gives you a known result to compare with your own installation.

![The actual workshop evaluation filled with Sample A, Strongly disagree, Morning and the compass comment.](images/handbook/04-questionnaire-filled.png)

The pictures in this lesson show a disposable practice site. The numbered circles identify controls in the real interface; they are teaching labels, not additional CMS buttons.

## 1. Create the two objects

1. Sign in to your practice site's backend at `/u5admin/`. Find the column on the **far right**, headed by the letters **P I D V E S A**.
2. Click the round control beside **P** (**1** in the picture), then **new** (**2**). You are creating a page object, so the new window must say **New item of type p**.

![The Pages controls in the right-hand backend column, with P marked 1 and new marked 2.](images/handbook/01-pages-new.png)

3. Create `evaluationthanks` first. Type that exact name in the new-item field, wait for **name is available**, leave **automatically go to the new page** ticked and click **insert new item**. Paste the `evaluationthanks` source printed below in its **English** field and save it.
4. Use **P → new** again. This time enter `workshopevaluation`, as pictured. **1** is the object name, **2** keeps the new page selected after creation and **3** creates it. Wait for the availability message before choosing **3**.

![The real new-page dialog with workshopevaluation entered, name is available, automatic navigation selected and the insert button marked.](images/handbook/02-new-questionnaire.png)

If either name exists already, stop before inserting and choose a fresh prefix for the whole exercise. Change the form's `thanks` value and all later form-name references to match it. The following sources use the exact names in this table:

If the middle editor remains on its empty page selector after insertion, choose the new object from that selector. Check its name there before pasting any source.

| Page object | Purpose | Readers for the exercise |
| --- | --- | --- |
| `workshopevaluation` | One response per submission | Your test participants |
| `evaluationthanks` | Completion page | The same test participants |

Set the intended login restrictions on both objects before collecting responses. The example contains no name or email question. u5CMS still records submission metadata, including the submitting account when signed in; omitting these questions does not make the stored records anonymous.

### `evaluationthanks`

```text
[[[[Evaluation saved]]]]
Thank you. Your evaluation has been saved.
[Enter another practice answer:workshopevaluation]
```

### `workshopevaluation`

```text
[[[[Workshop evaluation]]]]
Please evaluate the workshop you have just attended.
[fo:]
[fi:]
[le:]Your answers[:le]
[h:]
<input type="hidden" name="thanks" value="evaluationthanks">
<input type="hidden" name="in2my" value="off">
<input type="hidden" name="em2cu" value="off">
<input type="hidden" name="em2me" value="off">
<label>Practice reference*
<input type="text" name="reference_mandatory" required>
</label>
<label>The workshop was useful*
<select name="useful_mandatory">
<option value="">Please choose</option>
<option value="+1">Strongly disagree</option>
<option value="+2">Disagree</option>
<option value="+3">Neither agree nor disagree</option>
<option value="+4">Agree</option>
<option value="+5">Strongly agree</option>
<option value="+9">I do not know</option>
</select>
</label>
<label>Workshop session*
<select name="session_mandatory">
<option value="">Please choose</option>
<option value="Morning">Morning</option>
<option value="Afternoon">Afternoon</option>
</select>
</label>
<label>What should we improve?
<textarea name="comments" rows="3"></textarea>
</label>
<button type="submit">Save evaluation</button>
[:h]
[:fi]
[:fo]
```

The **Practice reference** identifies the four invented rows below. For a real questionnaire, replace it with a question you need or remove it, and adjust the later DAT/report examples. Keep the notification switches off during this exercise.

### Save the source and open the actual form

In the middle editor, follow the four marked controls in order:

| Mark | Click or enter | Check before continuing |
| --- | --- | --- |
| **1** | Choose `workshopevaluation` in the page selector | You are editing the new questionnaire, not another page. |
| **2** | Select the English radio button and paste the complete `workshopevaluation` source | The source starts with `[[[[Workshop evaluation]]]]` and ends with `[:fo]`. |
| **3** | Click the small **s** | The save strip above the right column says **saved workshopevaluation**. |
| **4** | Click the **letter P** | A new browser tab shows the form. The round P control next to it is the editor preview. |

![The actual questionnaire source in the English editor, with the object selector, English control, save button and letter P marked.](images/handbook/03-questionnaire-editor.png)

Repeat the save/open check for `evaluationthanks`. It should show **Evaluation saved** and a link back to the questionnaire. This confirms that the form's completion destination exists before the first submission.

## 2. Submit a dataset with a known answer

1. In the form tab, check the address contains `c=workshopevaluation&l=en`. Leave everything empty and select **Save evaluation**. Required fields must prevent completion.
2. Enter the **Sample A** row below: type the reference, select **Strongly disagree**, select **Morning** and type `Map reading; bring a compass`. Compare your form with the first picture, then select **Save evaluation**.
3. Expect the completion page pictured below. It is `evaluationthanks`; seeing its heading is your first check that the form completed. Select **Enter another practice answer** to return.

![The actual completion page headed Evaluation saved with the link Enter another practice answer.](images/handbook/05-questionnaire-saved.png)

4. Submit Sample B, C and D from the table. Keep the option **captions** and **stored values** distinct: you choose the caption; the form saves its code. Each submit creates another record. This ordinary form does not enforce one response per person.

| Practice reference | Usefulness choice | Stored value | Session | Comment |
| --- | --- | --- | --- | --- |
| Sample A | Strongly disagree | `+1` | Morning | `Map reading; bring a compass` |
| Sample B | Neither agree nor disagree | `+3` | Morning | `Zürich – café` |
| Sample C | Strongly agree | `+5` | Afternoon | `A < B & C > D` |
| Sample D | I do not know | `+9` | Afternoon | Leave empty |

### Find the four saved rows

1. Return to the backend tab. In its far-right column choose **S**, open **special funcs** if necessary and choose **form data**.
2. Find the row named **workshopevaluation**. Choose **html** on that row. Do not choose a similarly named form from another exercise.
3. In the status selector choose **1) new**. Clear the **Filter** field with **unset**. Look across the four rows for **Sample A**, **Sample B**, **Sample C** and **Sample D**. You may need to scroll the wide data table horizontally.

![The actual saved evaluation rows in Form data, showing the form name, status selection and the four practice responses.](images/handbook/06-four-evaluation-records.png)

Your visible captions and page design may differ from the practice site. Match the form name, four references and their answers. If you see eight rows, you submitted the four answers twice; choose a fresh form name or remove only your extra practice rows before comparing statistics.

The pictured run submits the four invented answers with one test account, so the **Authuser** value repeats. Pink repeated-value highlights are the data view's duplicate hints; they do not mean that one of the four required practice rows should be removed.

Choose **Excel (CSV)** in the data view. Import as UTF-8 with a semicolon separator. Mandatory fields appear as `reference*`, `useful*` and `session*`; `comments` has no star. The exporter protects values beginning with formula-like characters, so an exported `+1` can have a leading apostrophe. See [Statistics](statistics.md#export-and-check-in-a-spreadsheet) before treating such a column as numbers.

## 3. Choose the next operation

| Goal | Continue with |
| --- | --- |
| Check counts, percentages and numerical summaries | [Statistics with the four practice responses](statistics.md) |
| Publish only reviewed suggestions | [Review, publish and withdraw rows](forms/survey-results.md) |
| Format records without PHP | [DAT](dat.md) and [DAT recipes](dat/recipes.md) |
| Read individual values in PHP | [The `gfdf` exercise](forms/gfdf.md) |
| Split a questionnaire into steps | [Multipage surveys and matching their exports](forms/multipage-surveys.md) |
| Let one person revise a response | [MF and MFS](forms/mf-mfs.md) |

## Field rules that affect the result

Use a unique machine name for every field. Start with a letter, use letters/digits/underscores, and retain `_mandatory` when a question is required. An HTML `required` attribute helps the browser; the suffix also requests the CMS's mandatory-field validation. Use explicit `value="..."` on every non-empty option.

Keep machine names and stored option values the same in every language. Translate the visible questions and option captions. Changing an existing question's meaning or scale requires a new field name or a new form object, otherwise old and new answers become misleading when analysed together.

The chart analyses select fields. For several independent yes/no questions, give each its own select and name, for example `maps_mandatory` and `compasses_mandatory`. Repeated checkbox names are not a substitute for those separately stored answers.

## Troubleshooting

| Symptom | Action |
| --- | --- |
| A mandatory answer is missing | Check the saved input name ends in `_mandatory`, and that the initial option has `value=""`. |
| The chart has no useful counts | Check explicit option values, the selected form/status/filter and the original form's existence. |
| More than four records | Repeated submissions create new rows. Remove only your extra practice rows through the data view or use a fresh form name. |
| The completion page is blank | Create `evaluationthanks` and check the exact hidden `thanks` value. |

The original [user manual](https://yuba.ch/index.php?c=u5cmsmanual&l=en), chapters 20–21, explains the form/chart relationship. The instructions here use a separate worked dataset and are checked against the current handler and chart.
