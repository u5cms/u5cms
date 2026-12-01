# u5CMS 12.10.26

Classic Close, Desktop and Search controls again appear as tabs attached to the
left screen edge, with the earlier palette and rounded outer corners. The
return-to-mobile switch uses a matching phone tab and retains its original
side. Each tab has a fully visible 44-pixel target; navigation text stays clear
of the controls. Existing actions, cookies, URLs and entered form values are
retained.

The independent design2026 frontend and explicitly marked responsive layouts
are excluded. The V17 responsive default keeps its own navigation. Retained
classic templates use the corrected tabs.

The browser regression checks the docked geometry, outward corners, navigation
clearance, both return-tab sides, keyboard/focus behaviour, five languages,
four widths, asynchronous controls, duplicate loading and excluded layouts.
It runs in Chromium and Firefox. Existing release and branch-specific checks
continue to apply.

Include `js/u5_scripts.js` in the normal application update. No new database
migration or template reset is needed, and the current `r/runonce.php` remains
unchanged. See [classic page tools](classic-page-tools.md) for styling variables
and feature-only deployment.
