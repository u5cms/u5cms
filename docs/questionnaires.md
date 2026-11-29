# Build a questionnaire you can analyse

[Handbook](README.md) · [Statistics](statistics.md) · [Two-page survey](forms/multipage-surveys.md)

## Summary

Build a workshop evaluation, submit four known answers and check the saved records. The next chapter calculates their frequencies, mean, sample standard deviation and median. This exercise uses the ordinary form handler and explicit option values, so the same answers work in the chart, CSV export, DAT and a PHP report.

**For** page authors and the person analysing responses. **Version** exercised on stable 12.10.20. **You need** a practice installation, permission to create pages and an administrator who can open **S → form data**.

## 1. Create the two objects

In **P → new**, create the following **page** objects. Wait for **name is available** before creating each one. If a name exists, choose a fresh prefix and change every reference consistently. Open each new page, select English, paste its source and save with **s**. Open the saved result with the **letter P** beside the language controls.

| Page object | Purpose | Readers for the exercise |
| --- | --- | --- |
| `workshopevaluation` | One response per submission | Your test participants |
| `evaluationthanks` | Completion page | The same test participants |

Set the intended login restrictions on both objects before collecting responses. The example contains no name or email question. u5CMS still records submission metadata, including the submitting account when signed in; omitting these questions does not make the stored records anonymous.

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

### `evaluationthanks`

```text
[[[[Evaluation saved]]]]
Thank you. Your evaluation has been saved.
[Enter another practice answer:workshopevaluation]
```

The **Practice reference** identifies the four invented rows below. For a real questionnaire, replace it with a question you need or remove it, and adjust the later DAT/report examples. Keep the notification switches off during this exercise.

## 2. Submit a dataset with a known answer

1. Open `index.php?c=workshopevaluation&l=en`. Leave everything empty and select **Save evaluation**. Required fields must prevent completion.
2. Submit the four rows below, returning through **Enter another practice answer** each time. A normal submission opens **Evaluation saved**. Each submit creates another record; this ordinary form does not enforce one response per person.
3. In **S → special funcs → form data**, find `workshopevaluation`, then open **html**. Select **1) new**, clear any text filter and check that there are four rows.

| Practice reference | Usefulness choice | Stored value | Session | Comment |
| --- | --- | --- | --- | --- |
| Sample A | Strongly disagree | `+1` | Morning | `Map reading; bring a compass` |
| Sample B | Neither agree nor disagree | `+3` | Morning | `Zürich – café` |
| Sample C | Strongly agree | `+5` | Afternoon | `A < B & C > D` |
| Sample D | I do not know | `+9` | Afternoon | Leave empty |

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
