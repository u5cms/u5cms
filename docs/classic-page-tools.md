# Classic mobile and desktop controls

Classic layouts use vector icons for closing navigation, switching to desktop,
searching, and returning from desktop to the mobile view. The four controls use
44-pixel targets attached to the screen edge, outward rounded corners and
visible keyboard focus. The menu tabs meet the left edge. The return tab uses
its original side, including right-side variants. Its white phone outline sits
on an anthracite background (`#222`). The desktop and search tabs use dark icons
on a light background. The tabs have nine-pixel outer corners and leave the
navigation text clear. Accessible names are available in German, French, Italian, Romansh
and English, including the older one-letter language identifiers.

## Choosing the initial view

The supplied classic mobile object reads an explicit `mobile=on` or `mobile=off`
query field before loading the mobile helper. That choice takes precedence
over screen width and the saved preference. Without an explicit choice the
saved preference takes precedence over the automatic width threshold. A
fragment or a value such as `note=mobile=on` does not select a view.

For new installations check that both initial databases contain the same
mobile object as the template before release.
Existing installations must compare their own mobile object with
`r/jsmobilespecific.tpl` and retain local layout changes. Updating the core
script alone does not replace that object. Check a narrow screen with
`mobile=off` on the first visit and after navigating back. Both visits should
show the desktop view with a working mobile return control.

## Switching views

The enhancement is part of `js/u5_scripts.js`, so replacing the application
files also updates existing custom mobile objects. The two standard view switches keep the existing cookie assignment and reload
the document when the address stays the same. If an explicit opposing view
parameter is present, the switch removes that parameter and navigates to the
same section. Other query fields retain their original encoding and order.
Decorating the controls preserves form nodes, entered values and custom actions. Delayed construction and
replacement of the toolbar are supported without repeatedly rewriting page
content. Earlier migrated three-control addenda defer to the core enhancement.

Pages without classic controls receive no additional stylesheet. `nevermobile`
and the separate `design2026` frontend are excluded. A responsive body marked
with `data-u5-layout="responsive"` or `u5-responsive` is also excluded, even if
embedded content contains legacy IDs. V17 uses its own responsive navigation
for new standard templates; retained classic templates still use these tabs.

Sites can adjust the small controls through CSS custom properties on the menu
or return switch: `--u5-tool-color`, `--u5-tool-background`, `--u5-tool-border`,
`--u5-tool-radius`, `--u5-tool-hover`, `--u5-tool-focus`,
`--u5-tool-close-background`, `--u5-tool-close-color` and
`--u5-tool-close-hover`. The phone tab uses `--u5-tool-color` for its background
and `--u5-tool-background` for its icon. Set `--u5-tool-return-hover` to change
its hover background (default `#383838`). Existing close-button background colours are retained.

For a feature-only rollout, `scripts/classic-page-tools-rollout.py` extracts
the guarded addendum from the chosen release and appends it to each explicitly
listed site's existing `js/u5_scripts.js`. Run without `--apply` first. It
retains the complete previous core prefix, backs up changed sources outside the
web root, checks for concurrent edits, retains ownership and permissions, writes
atomically and verifies the result. A complete normal application update is
also supported; no database migration or template reset is required. Refresh
the core-script URL cache token in the active template and its export when
existing browser caches must pick up a feature-only deployment immediately.
Preserve the surrounding template and its native revision history.

`node tests/classic-page-tools.cjs` exercises five languages, four viewport
widths, actual target geometry, mouse and keyboard activation, both view
switches, preserved URLs/draft values, delayed controls, toolbar replacement,
duplicate loading and excluded layouts. The fixture uses the existing classic
control IDs, inline handlers and cookie contract; it does not simulate the
database or claim to test a full CMS installation. The dedicated workflow runs
the checks in Chromium and Firefox. Installed custom layouts also need visual
and functional verification on their real pages.
