# Native form controls and required-field validation

## Question

Release 12.10.22 added server-side checks for required controls and offered SELECT values in protected evidence forms. Could that check reject an ordinary successful browser value, or mistake a disabled control for a missing required answer?

This experiment compares browser serialisation with the shipped PHP save handler. It covers zero values, multiline text, accented text, HTML entities, an option without an explicit value, non-breaking spaces, optional empty text, disabled controls, nested fieldsets, the first-legend exception, radio buttons, checkboxes and readonly values. Missing answers, disabled choices and an unoffered SELECT value are separate negative controls.

## Method and scope

Two oracles are used:

1. Chromium and Firefox load each synthetic HTML fixture from a loopback HTTP server. Native `FormData` must match explicit expected successful controls. The forged-choice case changes the resulting value only after that check.
2. Those browser-derived strings are passed through the unmodified shipped `formsave.php`, using PHP CLI and connection-private MariaDB tables. Accepted submissions must produce one row, six delivery-journal events and three calls to a captured mail transport. Retained header/data bytes must match the database's logical header/data bytes, and the identity comparison must be `match`. Current required-field negative controls must produce no row, journal event or captured mail call.

The PHP worker converts the UTF-8 browser strings to the CMS's Windows-1252 input encoding. This follows the isolated handler fixture used by the regular form-evidence regression test. Rendering helpers, the SAML session/archive input and the mail transport are fixture dependencies. Application files are extracted from exact Git revisions; they are not modified.

This is a browser-serialisation-to-CLI-handler experiment. The browser does not POST to the PHP application. It is not a complete HTTP submission, a form-designer test, a live identity-provider test, an SMTP delivery test or a new independent verification of evidence HMACs. The byte comparison checks retained data against stored data; it does not establish arbitrary form rendering or export correctness.

## Reproduction

The audit branch contains:

- `tests/audit-native-controls.cjs`: 24 explicitly specified HTML cases in each of two browsers.
- `tests/audit-control-handler.py`: isolated invocation of the shipped handler and database/mail oracles.
- `.github/workflows/native-controls-audit.yml`: PHP 8.4, MariaDB 11.4 and Playwright 1.58.2 with Chromium and Firefox.

The workflow pins seven application revisions: 12.10.21, 12.10.22 and all five maintained future lines. The origin revision is a historical comparison reference for the wider test programme; it is not executed in this experiment.

## Results

[Workflow run 46260764920](https://github.com/u5cms/u5cms/actions/runs/46260764920) completed successfully on its first attempt at audit commit `ed43377678e20d0ed69c5dd8f3409643ff22059c`. All seven complete job logs were retrieved and evaluated.

| Application | Exact source | Job | Allowed accepted | Negative controls rejected |
| --- | --- | --- | --- | --- |
| 12.10.21 | `65dd831809fa864f46eb02cc4ad33de9f3e8e5e4` | 141339676935 | 32/32 | 6/16 (legacy diagnostic) |
| 12.10.22 | `6d135ff3944d50e5dae2c34e074bbbdb94529c5d` | 141339677023 | 32/32 | 16/16 |
| V13 | `7f6f4f5d7430f07af76e10070fef551675f80ec2` | 141339676972 | 32/32 | 16/16 |
| V14 | `d7370e47cfdbb76a99af2d1b03ff95b488c63780` | 141339676748 | 32/32 | 16/16 |
| V15 | `f40d0217f0357fdcbf2f6123b8e02257de308f7d` | 141339677007 | 32/32 | 16/16 |
| V16 | `99623346bc6116b5c59545b98fbc1bc3a8366aca` | 141339677037 | 32/32 | 16/16 |
| V17 | `31ea5436ad372fa612d18a632f17e24b587670ec` | 141339676979 | 32/32 | 16/16 |

There are 336 completed handler invocations: 24 cases × two browsers × seven sources. All 224 allowed coordinates were accepted. On 12.10.22 and the five future sources, all 96 negative coordinates were rejected before any row, journal event or captured mail call. The worker observed application status 403 for those rejections; this is a CLI status observation, not an HTTP response assertion.

The 12.10.21 comparison accepted the same 32 allowed coordinates. It rejected six explicitly empty required values but accepted ten negative coordinates: missing radio/checkbox names, omitted disabled SELECT choices and a forged SELECT value, each in both browsers. Those ten do **not** pass the newer required-field contract. This is the measured behavioural difference before that validation was added; it is not a new failure on 12.10.22.

Across all seven sources the fixture captured 702 mail-transport calls. These are stub captures, not SMTP messages. Each source separately repeated the same 48 browser-serialisation coordinates; repeating them does not add distinct HTML cases.

## Fixture failure and correction

The first audit commit `f714efe45c256f521a2d7d47a321aa5cb9e7ba75`, [run 46260416725](https://github.com/u5cms/u5cms/actions/runs/46260416725), failed in all seven jobs before PHP handler cases began. The synthetic HTTP server indexed every request as a numeric case URL and threw a JavaScript TypeError for an out-of-range request. All seven complete failure logs were read. None of those jobs is counted as passed.

The correction bounds the local routing and answers auxiliary requests separately. The corrected run records the auxiliary request as `/favicon.ico`. No application source, assertion, timeout, memory limit or expected form value was changed. The corrected commit was executed as a new workflow run; the failed run was not retried unchanged.

## Limits

The experiment demonstrates admission of the specified ordinary controls and rejection of the specified missing or unoffered values in protected evidence mode. It does not test duplicate same-name multivalue controls, file inputs, multipart uploads, JavaScript-dependent form construction, every Unicode encoding, concurrent saves, an external identity provider or provider mail delivery. The retained-byte comparison is separate from arbitrary export or rendered receipt correctness.

No application change or release is produced by this experiment.
