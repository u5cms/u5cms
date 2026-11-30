# Check questionnaire statistics against known responses

[Handbook](README.md) · [Create the questionnaire](questionnaires.md)

## Summary

Open the chart for four practice evaluations and verify both the distributions and the numerical summaries. The chart counts all four responses in its percentages, but excludes the deliberately separated **I do not know** value from the numeric scale. Its results depend on the form's option values and on the selected records.

**For** the person analysing responses. **Version** exercised on stable 12.10.20. **You need** the four responses from [the questionnaire exercise](questionnaires.md#2-submit-a-dataset-with-a-known-answer) and access to **Form data**.

## 1. Open the exact selection

1. In **S → special funcs → form data**, find `workshopevaluation`, open **html**, select **1) new** and clear the text filter. Check the four practice references are present.
2. Choose **Chart** from that view. The resulting address contains `n=workshopevaluation`. Keep the selected status/filter while comparing the data view and the chart.
3. The heading should report **n=4**. Locate **The workshop was useful**. Each scale option has a count and a bar; the small adjacent summary contains `n*`, `µ`, `σ` and `µ½`.

![The real chart of the four practice responses: one response at each of scores 1, 3, 5 and 9, with the numerical summary and Morning/Afternoon counts.](images/handbook/07-statistics-four-responses.png)

Read the picture in this order: **n=4** beside the heading, the **1 (25%)** counts next to the chosen options, then the small numerical box beside the bars. Do not start by reading the mean alone: first establish which records and how many answers the chart is describing.

## 2. Compare with the calculated result

| Choice | Count | Percentage of the four selected records |
| --- | --- | --- |
| Strongly disagree (`+1`) | 1 | 25% |
| Disagree (`+2`) | 0 | 0% (the zero percentage may be omitted) |
| Neither agree nor disagree (`+3`) | 1 | 25% |
| Agree (`+4`) | 0 | 0% (the zero percentage may be omitted) |
| Strongly agree (`+5`) | 1 | 25% |
| I do not know (`+9`) | 1 | 25% |

| Display | Expected | Calculation |
| --- | --- | --- |
| Heading `n` | 4 | All selected records |
| Numerical `n*` | 3 | Scores 1, 3 and 5; the 9 is excluded |
| `µ` | 3.00 | `(1 + 3 + 5) / 3` |
| `σ` | 2.00 | Sample standard deviation: `sqrt((4 + 0 + 4) / (3 - 1))` |
| `µ½` | 3.00 | Median of 1, 3 and 5 |
| Small count explanation | `4 − 1` | Four responses, one excluded from the numerical summary |

The **Workshop session** question should show **Morning: 2 (50%)** and **Afternoon: 2 (50%)**. These are categories; their numerical summaries show dashes. The free-text field is available for reading, not for a meaningful numerical average.

## 3. Change the selection and check again

Return to the data view, filter for the single distinctive word `compass`, and open **Chart** again. The heading should now say **n=1** and **Strongly disagree** should be **1 (100%)**. Clear the filter and reopen the chart to return to the four-record result. Use one chart tab during this exercise: chart subframes obtain the current selection from browser cookies, so another chart opened in the same browser profile can change that state.

The chart searches words as substrings across stored answers and metadata. Filtering for `Sample A` is not an exact-reference lookup: `Sample` occurs in every practice reference and the letter `A` also occurs in several answers. Use the distinctive comment word above for this check. Inspect the chart's own count after changing any filter.

To reproduce this picture, return to **Form data → workshopevaluation → html**, type `compass` in **Filter**, select **set**, then select **Chart**. You should see **n=1** and **Strongly disagree: 1 (100%)**. Select **unset** in the data view afterwards to restore the four-response selection.

![The actual chart after filtering for compass, with n=1 and one Strongly disagree answer at 100 percent.](images/handbook/08-statistics-compass-filter.png)

With one valid numerical answer (`n*=1`), the chart displays `σ=0`. This is the routine's fallback for samples smaller than two: the sample standard deviation is undefined in that case. Do not interpret the displayed zero as evidence of agreement or absence of variation. For an empty numerical sample (`n*=0`), the calculation routines also return zero for the mean and median; these fallback values are not estimates. Check `n*` before interpreting any numerical summary.

The ordinary unqualified selection includes statuses below 5. A specific status, such as **1) new** or **4) done**, narrows it. Imported records are status 7 and need that explicit selection. A published DAT table may select a different status from your chart; compare like with like.

## How to design a numerical scale

The numerical code reads the options **in their declared order**. Their values must be integers and have equal steps. It includes the initial equally spaced sequence and stops adding values when that step changes. A deliberately separated final option is therefore suitable for a non-answer.

| Intended scale | Store in the option values |
| --- | --- |
| Five agreement choices, then a non-answer | `+1`, `+2`, `+3`, `+4`, `+5`, `+9` |
| Four agreement choices, then a non-answer | `1`, `2`, `3`, `4`, `9` |
| Amounts of 100, 200 and 300, then a non-answer | `100`, `200`, `300`, `900` |

Put non-answers at the end, beyond the regular interval. A value in the first position cannot be excluded by a later gap. Decimal option values are not supported by this integer statistics routine. Store the actual quantity represented by a label: the average of codes 1, 2 and 3 is not an average amount in pounds when the labels mean 100, 200 and 300.

Prefixing the five values with `+` requests fixed bar colours: 1 red, 2 orange, 3 blue, 4 yellow and 5 green. Counts and labels remain essential for understanding the chart. Numerical summaries of ordinal agreement choices require an interpretation appropriate to the survey; the calculation alone does not establish one.

## Export and check in a spreadsheet

From the same filtered **html** view, download **Excel (CSV)**. Import the file as UTF-8 with `;` as delimiter. Retain the original export, including the non-answer, then create a separate numeric analysis column.

For the exercise values, convert the exported scale code to a number, remove any export protection apostrophe, and exclude 9. If the usefulness column is `G`, put this formula in a spare column on row 2 and fill down. Adjust `G2` to the actual usefulness cell; do not assume a fixed column position.

```excel
=IFERROR(IF(VALUE(SUBSTITUTE(G2,"'",""))=9,"",VALUE(SUBSTITUTE(G2,"'",""))),"")
```

For the resulting four cells, use `COUNT`, `AVERAGE`, `STDEV.S` and `MEDIAN`. Expect 3, 3, 2 and 3 respectively. Some spreadsheet language settings require translated function names and semicolons between formula arguments.

The CSV can repeat its header when the stored field layout changes between records. If you see another `Status;Notes;Authuser;...` line halfway down, separate those layouts before analysis. Do not treat it as a respondent.

## Who can open a chart?

The exercise uses backend access and adds no publication directive. A participant's permission to answer a form does not by itself grant access to the chart.

The legacy chart recognises `ALLOW_CHART_PUBLICATION`, `CHART_LOGINS_SAME_AS_[page]` and `ANONYMIZE_fieldname_VALUES` directives in the form source. Those apply to the chart path, not to every export, DAT page or custom report. Before publishing an aggregate, check its complete chart, the text fields and every linked view with an intended reader. A private analyst chart is the starting point here.

## Troubleshooting

| Symptom | Action |
| --- | --- |
| `DATA INCONSISTENT DO NOT USE CHARTS` | The selected records have differing stored field layouts. Separate the versions and analyse comparable records. |
| `n=4` but `n*=3` | Expected here: the non-answer counts in percentages and is excluded from the scale summary. |
| Numerical `n*` is 0 or 1 | Treat zero fallback values as unavailable estimates; sample standard deviation needs at least two valid numerical answers. |
| A numerical summary shows `-` | One or more declared option values are non-numeric. Use category counts or a properly specified numerical scale. |
| A numeric `n*` is unexpectedly small | Check option order and the first change of interval. The routine stops accumulating the numerical sample there. |
| The chart differs after opening another chart | Close the other tab, return to the desired form/status/filter and reopen. |
| The source form has been deleted | Restore the actual form source; the chart needs its select definitions as well as stored responses. |

Implementation reference: [chart.php](../chart.php), [chart2.php](../chart2.php), [mean.php](../mean.php) and [chart access rules](../chartreadrights.inc.php). The [repeatable handbook exercise](labs/questionnaires-2026-11-29.md) records the validation scope.
