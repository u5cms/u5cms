# u5CMS 12.10.37

The backend exporter skips HTML link parsing for code resources without a `<link` tag. Existing asset URL substitutions still run. The update regression test now reads the exported template from disk and checks local cache timestamps, query parameters, fragments and an external stylesheet URL.

[Full Changelog](https://github.com/u5cms/u5cms/compare/v12.10.36...v12.10.37)
