# u5CMS 12.10.43

Switching between classic mobile and desktop views now scrolls the bookmarked section into view after the new layout loads. In 12.10.42 the address kept its fragment, but the browser could restore the scroll position of the previous layout. Both controls retain the page, language and other query parameters.

The browser test switches in both directions and checks the position of a section below the fold. For a feature-only rollout, refresh the active template’s cache token for `js/u5_scripts.js` after deploying the classic control change.

[Full changelog](https://github.com/u5cms/u5cms/compare/v12.10.42...v12.10.43)
