# u5CMS 12.10.27

The classic desktop view now shows a white phone outline on an anthracite
return-to-mobile tab (`#222`). Hovering keeps the icon white and lightens the
background to `#383838`. The tab follows its configured screen edge and has a
44 × 44 CSS-pixel target. The classic menu tabs sit flush with the left edge.

The browser regression covers the computed fill and icon stroke for the desktop
and return tabs, both phone positions, hover, target geometry and keyboard
activation. See [classic page tools](classic-page-tools.md) for the theme
properties and the procedure for updating existing installations. This release
requires no database migration.
