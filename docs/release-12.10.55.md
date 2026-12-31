# u5CMS 12.10.55

## Standard image zoom

All six standard image layouts now use a keyboard-accessible button. Press
Enter or Space to open the picture in Fancybox. Focus moves to Close. Tab to
Zoom to switch between fitting the window and full size when the image is
large enough. Use the arrow keys to move around the enlarged picture. Escape
or Close returns focus to the exact picture you opened, even on pages that
repeat it. The controls stay available while you read. Album links are unchanged.

Single pictures, including those opened separately, no longer have invisible
gallery arrows in their tab order. The standard dialogue stays above the
classic view switch. Custom viewers retain their own toolbar and shortcuts.

The new zoom controls apply only to standard images. If a custom template selects
`dt[data-fancybox]` or `dt > img`, check its selectors. The trigger is now
`dt > button.u5-image-zoom` and carries the picture URL in `data-src`.

## Backend filter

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
