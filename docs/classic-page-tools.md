# Classic mobile and desktop controls

Classic layouts use vector icons for closing navigation, switching to desktop,
searching, and returning from desktop to the mobile view. The four controls use
44-pixel targets, restrained corners and visible keyboard focus. The return
switch fits inside the viewport instead of displaying a partly clipped phone
character. Accessible names are available in German, French, Italian, Romansh
and English, including the older one-letter language identifiers.

The enhancement is part of `js/u5_scripts.js`, so replacing the application
files also updates existing custom mobile objects. Their existing controls,
click actions, search destinations, cookies and layout decisions are retained.
The enhancement changes only the control contents and their presentation. It
retains form nodes, entered values and event handlers. Delayed construction and
replacement of the toolbar are supported without repeatedly rewriting page
content. Earlier migrated three-control addenda defer to the core enhancement.

Pages without classic controls receive no additional stylesheet. `nevermobile`
and the separate `design2026` frontend are excluded. Responsive layouts that do
not create the classic controls continue to use their own navigation.

Sites can adjust the small controls through CSS custom properties on the menu
or return switch: `--u5-tool-color`, `--u5-tool-background`, `--u5-tool-border`,
`--u5-tool-radius`, `--u5-tool-hover`, `--u5-tool-focus`,
`--u5-tool-close-background`, `--u5-tool-close-color` and
`--u5-tool-close-hover`. Existing close-button background colours are retained.

For a feature-only rollout, `scripts/classic-page-tools-rollout.py` extracts
the guarded addendum from the chosen release and appends it to each explicitly
listed site's existing `js/u5_scripts.js`. Run without `--apply` first. It
retains the complete previous core prefix, backs up changed sources outside the
web root, checks for concurrent edits, retains ownership and permissions, writes
atomically and verifies the result. A complete normal application update is
also supported; no database migration or template reset is required.

`node tests/classic-page-tools.cjs` exercises five languages, four viewport
widths, actual target geometry, mouse and keyboard activation, both view
switches, preserved URLs/draft values, delayed controls, toolbar replacement,
duplicate loading and excluded layouts. The fixture uses the existing classic
control IDs, inline handlers and cookie contract; it does not simulate the
database or claim to test a full CMS installation. The dedicated workflow runs
the checks in Chromium and Firefox. Installed custom layouts also need visual
and functional verification on their real pages.
