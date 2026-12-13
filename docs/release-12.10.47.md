# u5CMS 12.10.47

File redirects retain the cache timestamp when it is encoded inside the file parameter. A separate timestamp still takes precedence. This lets browsers refresh replaced images at the same address.

In the supplied classic layout, an explicit `mobile=off` or `mobile=on` takes precedence over a saved preference and screen width. Adding the return control preserves existing footer fields. Both installation databases include the corrected mobile object.

Existing sites should compare their mobile object with [the supplied template](../r/jsmobilespecific.tpl) and retain local changes. See [classic view controls](classic-page-tools.md). No schema change is required. Keep site configuration and content when updating. To roll back, restore the previous files and any mobile object changed during the update.
