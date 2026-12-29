# u5CMS 12.10.55

The top-right backend filter now removes unsupported characters as soon as text
is typed, pasted, dropped or replaced. Uppercase letters become lowercase.
Supported characters are `a` to `z`, `0` to `9`, `!` and the `*` wildcard.

Editing in the middle of a filter keeps the caret and selection at their logical
positions after characters have been removed. An unfinished input-method
composition is preserved and normalised when it finishes. Initial and recalled
filter values use the same character rules. Enter/Tab and double-click reset and
recall keep their existing behaviour.

The browser regression fixture exercises input without keyboard events, typing,
clipboard paste in Chromium, replacement, drop-style input, undo/redo input,
caret placement, composition, resizing, navigation and recall. It also confirms
the original input defect on the previous stable release using the same fixture.
