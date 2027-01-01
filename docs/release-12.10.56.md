# u5CMS 12.10.56

## Standard image controls after an upgrade

A browser could keep using the previous script after the server had started
rendering the new image buttons. The picture still opened, but the dialogue
could have no accessible name and keyboard focus could miss Close.

u5CMS now derives the local script URL from the installed file when rendering
a page. This covers the standard script path with no query string or with
a single legacy `u5tools` or `u5v` revision. The stored template stays intact.
The same file keeps its URL across requests. Restoring the previous file
restores its revision. External URLs and custom query strings remain unchanged.

If a template defers jQuery and Fancybox until after the core script runs,
the image controls can now initialise when the document is ready.

Deploy the application files together, including `core-script.inc.php`.
No template edit or additional script is required. Check an existing browser
session and a fresh visit. Open the picture with Enter, check focus on Close,
use Tab to reach Zoom and press Escape to return to the original picture.
Custom viewers and albums retain their own controls.
