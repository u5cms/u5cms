# DAT recipes you can check against four records

[Handbook](../README.md) · [DAT tutorial](../dat.md) · [All fourteen parameters](parameters.md)

## Summary

Use the questionnaire's four saved evaluations to build a table, limit a result, display line breaks and format different field boundaries. Each example has a visible expected result. None needs page PHP or a full SQL clause.

**For** authors who completed the [questionnaire exercise](../questionnaires.md). **Version** exercised on stable 12.10.20. **You need** its four new responses and a fresh page object named `evaluationdat`, restricted to your practice analysts.

## 1. Paste the complete recipe page

Save the following in `evaluationdat`'s English source. The `<table>` and `<ul>` sit **outside** DAT because they occur once. DAT's positions **f**, **g** and **h** generate the row/item and its field separators for each selected record.

### `evaluationdat`

```text
[[[[Practice evaluation views]]]]
[h:]
<h2>New responses</h2>
<table id="evaluation-dat">
<thead><tr><th>Reference</th><th>Score</th><th>Session</th><th>Comment</th></tr></thead>
<tbody>
[reference*,useful*,session*,comments|workshopevaluation|ALL||1|<tr><td>|</td></tr>|</td><td>|id ASC|<br>:dat]
</tbody>
</table>
<h2>Most recently entered response</h2>
<p id="evaluation-latest">[reference*|workshopevaluation|ALL||1||||id DESC LIMIT 1:dat]</p>
<h2>Different separators within one record</h2>
<ul id="evaluation-sentences">
[reference*,session*,useful*|workshopevaluation|ALL||1|<li>|</li>| attended @@; score |id ASC:dat]
</ul>
<h2>Show a label only for non-answers</h2>
<p id="evaluation-nonanswers">[useful*|workshopevaluation|ALL||1|||||||+9|No numerical answer|0:dat]</p>
<h2>Staff-reviewed rows</h2>
<ul id="evaluation-reviewed">
[reference*|workshopevaluation|ALL|publish-summary|4|<li>|</li>||id ASC:dat]
</ul>
[:h]
```

## 2. Check the first result

| Region | Expected before staff review |
| --- | --- |
| `evaluation-dat` | Four rows, Sample A through Sample D |
| Latest response | `Sample D` |
| First sentence | `Sample A attended Morning; score +1` |
| Non-answer label | Exactly one `No numerical answer` |
| Staff-reviewed list | Empty |

![The actual DAT recipe page showing the four response rows, newest reference, different field separators and one non-answer label.](../images/handbook/14-dat-recipes.png)

Compare one region at a time with the table above. In particular, **No numerical answer** appears once even though four records are selected: the replacement applies only to the stored `+9` value.

Sample A's comment retains its semicolon; Sample B retains its accents; Sample C's comparison signs appear as text. Leave DAT's output mode at zero/default for these visitor-supplied comments.

The `@@` separates successive **between-field** snippets: the first gap gets ` attended `, the second gets `; score `. The final closing `</li>` belongs in **g**, after the last field. Conditional replacement in positions **l/m** changes field output; it does not remove a record's wrappers. This conditional example therefore uses no per-record wrappers.

## 3. Combine a staff note with a status

1. In **Form data → workshopevaluation → html**, open **1) new**. On **Sample A** type `publish-summary` in the **Notes** field, then click outside it. Notes save automatically as you type/change them; the small row indicator briefly turns green after saving. Change that same row to **4) done**.
2. Refresh `index.php?c=evaluationdat&l=en`. The new-response table now has three rows and the staff-reviewed list has one item: **Sample A**.
3. Move Sample A back to **1) new**. The reviewed list becomes empty and the table returns to four rows. The note can remain; the selection requires **both** its matching note and status `4`.

![The actual record review controls, with the status selector marked 1 and the publish-summary note marked 2.](../images/handbook/16-review-note-and-status.png)

Enter `publish-summary` in **2** and choose **4) done** in **1**. These controls are on Sample A's own row. Changing another row's status will publish that other row instead.

This picture captures the change before refreshing the data view. The row can remain visible under the previous **1) new** selection until you refresh; the separate DAT result already applies its current saved status.

![The actual DAT result after review: three rows remain new and Sample A appears in the staff-reviewed list.](../images/handbook/17-reviewed-dat-result.png)

Notes matching is a substring match. It is an editorial selection mechanism, not a separate account permission. Anyone allowed to read `evaluationdat` receives the rows its commands select. For personal records, use [SELF on both list and detail pages](../dat.md#show-each-contributor-their-own-courses).

## 4. Learn the positions by changing one

| Change | Exact edit | Effect |
| --- | --- | --- |
| Latest two instead of one | `id DESC LIMIT 1` → `id DESC LIMIT 2` | Two newest selected records |
| Only reviewed records | Status position `1` → `4` | Newly submitted rows disappear until reviewed |
| Plain text instead of HTML line breaks | Position **j** `<br>` → ` / ` | A line break inside one answer becomes a slash |
| Include the record ID as a column | Add `?id,` before `reference*` and add its table heading | Displays the system ID, distinct from a respondent's reference |
| Different form | `workshopevaluation` → the actual source object | Reads that form's saved records; update field names too |

Do not sort with `eventdate_mandatory ASC` or `useful_mandatory DESC`: submitted fields live inside the packed record, not as standalone database columns. A fixed `id`, `time` or `lastmut` sort is supported. Use a [PHP report](../forms/gfdf.md) or the final CSV when sorting/calculating on a submitted value is necessary.

## Next recipes

| Task | Complete example |
| --- | --- |
| Link each row to a detail page | [Course directory](../dat.md#enter-and-display-two-courses) |
| Display only the current person's rows | [Personal course pages](../dat.md#show-each-contributor-their-own-courses) |
| Display a user-uploaded image or file link | [Upload result pages](../forms/uploads.md) |
| Let contributors edit/delete their entries | [Equipment list](../forms/manage-entries.md) |
| Run code over a packed field | [`gfdf` report](../forms/gfdf.md) |

The parameter reference covers positions **a–n**, including optional request-driven selection. The recipe page keeps the query in its saved source so it is easy to reproduce and review.
