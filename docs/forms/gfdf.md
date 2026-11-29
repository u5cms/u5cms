# Read a saved form field with PHP (`gfdf`)

[Handbook](../README.md) · [Questionnaire](../questionnaires.md) · [DAT without PHP](../dat.md)

## Summary

`gfdf` means “get form data field” in the original example: a small helper you define to read a value from a record's paired `headcsv` and `datacsv` columns. Build a private report from the four workshop evaluations and try an absent field. The helper decodes a field; your SQL selects the records and your page's login rules decide who may read the report.

**For** authors permitted to run PHP on CMS pages. **Version** exercised on stable 12.10.20 with the normal CMS database connection and encoding. **You need** the [four questionnaire responses](../questionnaires.md), an administrator and a practice installation that permits PHP page execution.

For an ordinary list or table, use [DAT](../dat.md). Use this pattern when you need a calculation or another operation that requires PHP. `gfdf` is example code, not a built-in function that appears merely by entering its name.

## 1. Prepare one private report page

1. Have the administrator check `$executephp` in the private `config.php`. This exercise requires the existing assignment to be `$executephp = 'onallpages';`. Keep other settings. Enabling page PHP lets page authors execute server code; use an installation where that author permission is intended.
2. Create a new **P** object named `evaluationreport`. Set its **Logins** to your test analyst accounts. Test signed-out access before adding data. The report shows every new evaluation selected below, regardless of the reader's own submissions.
3. Paste the following complete source in English and save it. If your installation already defines `gfdf`, inspect that function first. Do not combine two different helper implementations under the same name.

### `evaluationreport`

```text
[[[[Evaluation report]]]]
[h:]
<?php
if (!function_exists('gfdf')) {
    function gfdf($fieldname, $headcsv, $datacsv) {
        $names = explode(';', $headcsv);
        $values = explode(';', $datacsv);
        foreach ($names as &$name) {
            $name = substr($name, 1);
        }
        unset($name);
        $position = array_search($fieldname, $names, true);
        if ($position === false || !array_key_exists($position, $values)) {
            return null;
        }
        return str_replace(',.', ';', substr($values[$position], 1));
    }
}
$result = mysql_query(
    "SELECT id, headcsv, datacsv FROM formdata " .
    "WHERE formname='workshopevaluation' AND status=1 ORDER BY id ASC"
);
if ($result === false) {
    echo '<p>The report could not be read.</p>';
} else {
    echo '<table id="evaluation-report">';
    echo '<caption>New practice evaluations</caption>';
    echo '<thead><tr><th>Reference</th><th>Score</th><th>Comment</th><th>Missing field</th></tr></thead><tbody>';
    while ($row = mysql_fetch_assoc($result)) {
        $reference = gfdf('reference_mandatory', $row['headcsv'], $row['datacsv']);
        $score = gfdf('useful_mandatory', $row['headcsv'], $row['datacsv']);
        $comment = gfdf('comments', $row['headcsv'], $row['datacsv']);
        $missing = gfdf('not_a_question', $row['headcsv'], $row['datacsv']);
        echo '<tr><td>' . ehtml($reference) . '</td><td>' . ehtml($score);
        echo '</td><td>' . ehtml($comment) . '</td><td>';
        echo $missing === null ? 'Not present' : ehtml($missing);
        echo '</td></tr>';
    }
    echo '</tbody></table>';
}
?>
[:h]
```

## 2. Check the report against the form

Open `index.php?c=evaluationreport&l=en` as the analyst. Expect four rows in the submission order. The first has **Sample A**, **+1**, **Map reading; bring a compass** and **Not present**. The second preserves **Zürich – café**. The third displays **A < B & C > D** as text. The fourth has an empty comment and **Not present** in the last column.

![The actual PHP report displaying four evaluations, the recovered semicolon and comparison signs, an empty comment and Not present for the absent field.](../images/handbook/15-gfdf-report.png)

Use the fourth row as a deliberate check: its **Comment** cell is empty because the question exists but the respondent left it blank. Its **Missing field** cell says **Not present** because `not_a_question` does not exist at all. A helper which shows Sample D's reference in that last cell has confused “not found” with position zero.

Open the same address signed out: it must ask for login. A missing field returns `null`; a present but empty comment returns an empty string. In particular, an absent name must not accidentally return the record's first value.

## Understand the five operations

| Operation | Why it is needed |
| --- | --- |
| Split each column on `;` | Header cells and value cells occupy matching positions. |
| Remove the first byte of each header/value cell | The normal CMS connection reads the internal leading marker in its legacy encoding. It is not part of the field name/value. |
| Search with strict comparison | Position zero is a valid match. `false` means no match. |
| Replace `,.` with `;` in the value | The internal representation escapes a semicolon that occurred in an answer. |
| Display using the CMS's `ehtml` helper | Preserve its character representation while escaping ordinary HTML markup for text output. |

The helper accepts the full stored field name `useful_mandatory`. The `useful*` shorthand belongs to DAT and export headings; this helper does not expand it. Query both columns from the **same record**. Do not run `str_getcsv` on the packed columns as though they were the downloadable export.

The snippet uses the CMS-provided `mysql_*` compatibility functions on the existing connection. It needs no database password in the page source. A separate UTF-8 database client can receive a different representation of the leading marker; this byte-oriented helper is specifically for the normal CMS connection. For an external analysis, use the finished CSV export.

## Adapt one part at a time

To report reviewed responses, change the fixed SQL status to `4` after moving the intended practice rows to **4) done**. To display a different question, replace the exact field name in one `gfdf` call and its heading. Leave the query fixed while learning.

This SQL does not apply DAT's `SELF` selection automatically. A custom report needs its own deliberate record selection and reader permissions. Keep incoming URL text out of this fixed example. A function that reads one packed field does not implement record ownership.

## Troubleshooting

| Symptom | Action |
| --- | --- |
| PHP source appears or no table appears | Check `$executephp`, the `[h:]` boundaries and whether the page has been saved. |
| A requested field is `Not present` | Use the actual stored machine name, including `_mandatory` and case. |
| The first answer appears for a nonexistent field | Replace the older unchecked `array_search` example; preserve the `=== false` check above. |
| Accents or the leading marker look wrong | Use the normal CMS connection/encoding and `ehtml`; use CSV for a separate database client. |
| The report exposes another person's response | Review the fixed selection and the page's **Logins**. Add the intended access rules before sharing it. |

The original [field-reading example](https://yuba.ch/index.php?c=u5egetformdatafield&l=en) identifies the technique. This exercise adds strict missing-field handling, a complete report, escaped output and a repeatable dataset.
