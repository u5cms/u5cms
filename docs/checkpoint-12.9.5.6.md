# u5CMS 12.9.5.6 save and index verification

This correction coordinates saved-resource invalidation with named and full
indexing. Server-side dirty markers no longer depend on a confirmation iframe
remaining open. Index work uses the existing mutation locks and bounded SQL
waits while preserving each release line's renderer and migration APIs.

The save/index regression reproduces the missing dirty marker on unchanged
12.9.5.5. The corrected source passed the expanded 26-assertion regression.
Final stable application candidate `88dab36c2ff3c422f4c6421df4652e9656a6622d`
passed PHP 8.3/8.4 with Chromium in
[run 44483223585](https://github.com/u5cms/u5cms/actions/runs/44483223585).

See the [release notes](release-12.9.5.6.md) and
[branch verification inventory](release-12.9.5.6-backports.json) for the
implementation, exact source revisions, validation scope and update guidance.
