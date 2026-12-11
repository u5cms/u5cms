# u5CMS 12.10.44

Protected forms now render their Turnstile widget when the asynchronous provider script loads. Previously the additional call to `turnstile.ready()` could throw before the widget appeared, leaving the submit button hidden. Each form enables submission after its own successful verification and hides the button again on expiry or error. Server-side token verification is unchanged.

[Full changelog](https://github.com/u5cms/u5cms/compare/v12.10.43...v12.10.44)
