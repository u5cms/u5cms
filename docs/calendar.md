# Add a date picker and publish workshop dates

[Handbook](README.md) · [Forms](forms.md) · [DAT](dat.md)

## Summary

Use the calendar scripts shipped with u5CMS to choose a date in a form, save it, and display the new event in a small list. The popup chooses a date; DAT displays the stored events. This example creates an event list with fixed `YYYY-MM-DD` values, rather than implying that the date picker supplies booking, recurrence or a calendar subscription.

**For** page authors. **Version** exercised on stable 12.10.20. **You need** a practice installation with its shipped `calendar/` directory, page creation rights and **Form data** access for inspection.

## What you will build

An organiser enters **Map reading**, chooses **18 February 2027** in the popup, saves the form and sees that date in the event list. A second entry demonstrates the list's order. The pictures below come from that exact example.

## 1. Create three page objects

| Object | Purpose |
| --- | --- |
| `evententry` | Title, date picker and venue |
| `eventsaved` | Saved confirmation |
| `events` | Event list |

Create each in **P → new**, put its complete source below into the English field and save. Restrict the entry and confirmation pages to your test organisers. Give the list its intended readers. The list shows **1) new** records; for reviewed publication, change its status position to `4` and use the [review workflow](forms/survey-results.md).

### `evententry`

```text
[[[[Add a workshop date]]]]
[fo:]
[fi:]
[le:]Workshop details[:le]
[h:]
<input type="hidden" name="thanks" value="eventsaved">
<input type="hidden" name="in2my" value="off">
<input type="hidden" name="em2cu" value="off">
<input type="hidden" name="em2me" value="off">
<label>Workshop title*
<input type="text" name="eventtitle_mandatory" required>
</label>
<label for="eventdate_mandatory">Date* (YYYY-MM-DD)</label>
<input type="text" name="eventdate_mandatory" id="eventdate_mandatory"
       required pattern="[0-9]{4}-[0-9]{2}-[0-9]{2}" placeholder="2027-02-16">
<button type="button" id="choose-event-date">Choose date</button>
<label>Venue*
<input type="text" name="venue_mandatory" required>
</label>
<button type="submit">Save workshop date</button>
<link rel="stylesheet" href="calendar/calendar-win2k-1.css">
<script src="calendar/calendar.js"></script>
<script src="calendar/lang/calendar-en.js"></script>
<script src="calendar/calendar-setup.js"></script>
<script>
Calendar.setup({
    inputField: 'eventdate_mandatory',
    ifFormat: '%Y-%m-%d',
    button: 'choose-event-date',
    singleClick: true,
    firstDay: 1,
    showOthers: true
});
</script>
[:h]
[:fi]
[:fo]
```

### `eventsaved`

```text
[[[[Workshop date saved]]]]
[View workshop dates:events]
[Add another workshop:evententry]
```

### `events`

```text
[[[[Workshop dates]]]]
[h:]
<table id="workshop-dates">
<caption>Saved workshop dates, in entry order</caption>
<thead><tr><th scope="col">Workshop</th><th scope="col">Date</th><th scope="col">Venue</th></tr></thead>
<tbody>
[eventtitle*,eventdate*,venue*|evententry|ALL||1|<tr><td>|</td></tr>|</td><td>|id ASC:dat]
</tbody>
</table>
[:h]
```

## 2. Choose, save and reopen

1. Open `index.php?c=evententry&l=en`. Enter **Map reading**, type **2027-02-16** in the date field, then select **Choose date**. The popup should open at February 2027 with Monday first.
2. Select **18** in that month. Check the input now reads **2027-02-18**. Choosing a date must not reset the title or submit the form; the trigger is a `type="button"` button.
3. Enter **Library**, then select **Save workshop date**. On the confirmation page choose **View workshop dates**. Expect **Map reading | 2027-02-18 | Library**.
4. Add **Bookbinding**, **2027-01-12**, **Studio**. The list shows the two rows in **entry order**, so January is second here. Refresh the direct `events` address: both saved dates remain.
5. In **Form data → evententry → html**, inspect `eventdate*`. The stored values are ISO-style date strings. Export the data and sort that date column ascending in a spreadsheet to put January first.

![The actual calendar popup open at February 2027, with the date field marked 1 and day 18 marked 2.](images/handbook/18-calendar-date-picker.png)

**1** is the field that will be saved. **2** is the day to select. After clicking **2**, check **1** contains `2027-02-18` before submitting. The popup's month heading matters: selecting an 18 in another month would store another date.

![The actual saved workshop list showing Map reading on 2027-02-18 at Library, followed by Bookbinding on 2027-01-12 at Studio.](images/handbook/19-calendar-saved-dates.png)

Your first saved row must match the first row in this picture. Then add the second row. The earlier January date deliberately appears second because this list orders by entry ID. This gives you a visible check of what `id ASC` actually does.

The text field remains available for keyboard entry. Its browser pattern checks the shape, not the existence of a calendar date. The CMS's mandatory check rejects empty values; it does not add business rules such as “must be in the future”. A booking or date-critical application needs those rules in its own validation before relying on a manually entered date.

## Use the right kind of date field

| Need | Implementation |
| --- | --- |
| Existing u5CMS date picker | The shipped scripts and complete example above |
| Browser's own date control | Replace the date input with `<input type="date" name="eventdate_mandatory" required>` and remove the popup button, stylesheet and all three calendar scripts plus `Calendar.setup`. The browser supplies the control. |
| A list of saved dates | DAT, as on `events` |
| Chronological sorting by a submitted field | Sort the exported column or write a deliberately scoped PHP report; a submitted date is not a standalone SQL column |
| A downloadable calendar file | Upload an actual `.ics` document object and link that document; the file's author owns its events and updates |
| A live subscription, booking capacity or recurring-event engine | Supply that application separately; the popup and list above provide date entry and display |

All paths are relative to the CMS installation, so they also work in an installation directory. To translate the popup, use a language file that actually exists under `calendar/lang/`, for example `calendar-de.js`, and translate the labels separately. Do not assume every configured CMS language has a corresponding popup translation.

Keep one calendar library load per rendered page. Multiple date inputs can each have their own unique input ID, trigger ID and `Calendar.setup` call. If a revisable MF/MFS form needs to perform additional initialisation after prefilling, use the documented [starterscript hook](forms/mf-mfs.md#run-scripts-after-prefilling).

## Troubleshooting

| Symptom | Action |
| --- | --- |
| Button does nothing | Check the three script requests and `Calendar.setup` in the browser console. Verify exact input/trigger IDs. |
| Clicking the calendar clears the title | Change the trigger to `type="button"`; a reset button clears a form. |
| Popup is unstyled | Check `calendar/calendar-win2k-1.css` loads from the CMS installation. |
| Date is displayed as a different format | Keep `ifFormat: '%Y-%m-%d'`, the field hint and your exported-date interpretation consistent. |
| List is empty | Check source name `evententry` and record status `1`. |
| January appears after February | The example orders by record ID. Follow the explicit chronological sorting option above. |

The original [date-picker guide](https://yuba.ch/index.php?c=u5edatepicker&l=en) shows a larger day/month/year arrangement. This exercise uses the same shipped picker with one stored date field and tests the complete save-to-list path.
