# Evidence reader: key rotation and metadata binding

## Purpose

A saved evidence envelope may be read long after its signing key changes. This experiment checks explicit old-key retention, removal of an old key, invalid current configuration, envelope damage and the binding of the summary to its form and account metadata.

The experiment uses synthetic records and keys. Python independently creates JSON records and HMAC-SHA256 values with the documented domain prefix. The shipped PHP `u5EvidenceRead` and `u5EvidenceSummary` functions are then invoked unchanged. CSV output is parsed independently and its seven summary columns compared with explicit expected values; HTML summary status is checked separately.

## Runtime result

[Run 46265516591](https://github.com/u5cms/u5cms/actions/runs/46265516591), audit commit `b0ae123ebb722e27d5ecb57265aca7dff525c0b5`, completed successfully on its first attempt. The complete job log 141354489374 was retrieved and evaluated. PHP 8.4.28 executed the seven exact sources below.

| Application | Exact source | Completed vectors |
| --- | --- | --- |
| 12.10.21 | `65dd831809fa864f46eb02cc4ad33de9f3e8e5e4` | 2160 |
| 12.10.22 | `6d135ff3944d50e5dae2c34e074bbbdb94529c5d` | 2160 |
| V13 | `7f6f4f5d7430f07af76e10070fef551675f80ec2` | 2160 |
| V14 | `d7370e47cfdbb76a99af2d1b03ff95b488c63780` | 2160 |
| V15 | `f40d0217f0357fdcbf2f6123b8e02257de308f7d` | 2160 |
| V16 | `99623346bc6116b5c59545b98fbc1bc3a8366aca` | 2160 |
| V17 | `31ea5436ad372fa612d18a632f17e24b587670ec` | 2160 |

There are **15,120 completed vectors** across seven sources. Each source has 24 synthetic records with 90 configurations or mutations per record. This is parameter coverage of a limited number of behavioural hypotheses, not 15,120 distinct application workflows.

Per record the test includes:

- Eight current/old/unrelated/short/missing-key configurations, including a new signature and an explicitly retained previous key.
- Two correctly signed envelopes presented with a different form or account. The envelope reader still recognises the signature, while the displayed summary is unverified.
- Eight record-member changes without recomputing the MAC.
- A change at each of the 64 hexadecimal MAC positions.
- Six malformed or unsupported JSON/envelope inputs.
- Null and empty legacy evidence values, which remain unrecorded.

All specified expectations passed on all seven sources. Each source reported 144 signature-verified reads and 48 unrecorded reads. The remaining 1968 reads were unverified. Of the 144 signature-verified reads, 48 deliberately mismatched form/account metadata and therefore produced an unverified summary. A missing or too-short current signing key remains fail-closed even if a previous verification key is present.

The ordinary controls include accented form names, apostrophes in an address and an address beginning with `+`. CSV verification checks the formula-protection apostrophe for the latter, the exact remaining fields and empty metadata columns for unverified/unrecorded summaries. HTML checks cover the status only, plus absence of a script element in the benign verified samples; they are not an HTML injection test.

## Reproduction and limits

The audit branch contains `tests/audit-evidence-reader.py` and `.github/workflows/evidence-reader-audit.yml`. The workflow extracts each application from its exact Git revision and runs the same independent test generator. No application function is replaced. There was no failed first run or unchanged retry.

These are PHP CLI function-level checks, with no database, browser, live SAML service, mail transport or operational key. They do not prove the original creation of a retained record, external signature validity, whole-database integrity, arbitrary export content or legal evidential status. The summary tests bind the signed record to form/account metadata; they do not test comparison with separate database CSV payload bytes. The origin revision is not executed in this feature-specific experiment.

No application change, version change or release is produced.
