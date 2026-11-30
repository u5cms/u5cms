# u5CMS 12.10.25

Classic navigation now has consistent vector icons for Close, Desktop and
Search, together with a matching return-to-mobile switch. The controls have
44-pixel targets, keyboard activation, visible focus and accessible names in
five languages. The small phone control fits inside the viewport.

The common enhancement keeps the existing controls, actions, search URLs,
cookies and form values. It supports delayed construction and toolbar
replacement. It also applies to customised classic mobile scripts without
resetting them. Pages without these controls, `nevermobile` pages and the
separate `design2026` frontend retain their own presentation.

Install the normal application update, including `js/u5_scripts.js`. No
configuration change, database migration or template reset is required.
The existing `r/runonce.php` is included unchanged. See
[classic page tools](classic-page-tools.md) for customisation and feature-only
deployment.

The dedicated browser regression covers five languages and four viewport
widths, both view switches, retained URLs/draft values, keyboard operation,
delayed controls, replacement, duplicate loading and excluded layouts.
