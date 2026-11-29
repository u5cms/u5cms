# Mail queue recovery after explicit SMTP rejection

## Reproduced behaviour

A cron batch can contain several recipients. In 12.10.19, 12.10.20 and the five maintained future lines, a caught transport exception continues with the next row. If that later row is accepted, the shared queue cursor advances across a gap. Another cron invocation then omits the originally rejected recipient and repeats a later delivery.

For example, with a batch of two and a single temporary rejection of the first recipient, the actual accepted sequence is `second, second, third` instead of `first, second, third`. The final queue nevertheless reports nextmail=3 and done=1.

The correction adds a cron-only break at the existing exception handler. It retains the cursor at the failed recipient, preserves earlier confirmed progress and lets a subsequent invocation retry that recipient. Direct sending keeps its existing error behaviour. The database-scoped advisory lock continues to serialise overlapping cron requests. There is no schema, configuration or updater change.

## Before the correction

[Diagnostic run 46245710624](https://github.com/u5cms/u5cms/actions/runs/46245710624), test source `60969339996feaa6d53f11f33b2e5767b438ddfd`, PHP 8.4 and MariaDB 11.4.

The seven modern sources each complete 21 independent seeded queue sequences: batch sizes 1, 2 and 4; three ordinary ASCII recipients; one explicit SMTP 451 at RCPT or after DATA at each recipient position; and an ordinary success control for each batch. Across these sources, 105 sequences retain the expected delivery contract and **42 reproduce omissions and duplicate deliveries**. The negative cases are not passes merely because the diagnostic job completes.

| Source | Exact application |
| --- | --- |
| 12.10.19 | `9a262cf7d8df54d01c1ae9592cfe58fccb5dc52e` |
| 12.10.20 | `d09c87b8b2889f4c58eef9d0df4796c8bb7f8588` |
| V13 | `66e0e6deb4583e6e7a665afcb5eab508d9cdaea0` |
| V14 | `513a86609ef3144a918ee3bbbc3adf9555f876b4` |
| V15 | `874f7901b9a9f52329803696f9e33c3192248ba6` |
| V16 | `1be40b3c2e0ee8aefd277189bc42e3494d62dbcc` |
| V17 | `c93830b369d3817afab9b2013409e23c1343c5e5` |

The v12.9.5 origin behaves differently. Its first diagnostic job stops after one ordinary control because the rejection produces HTTP 500. [Targeted historical diagnosis 46245942751](https://github.com/u5cms/u5cms/actions/runs/46245942751), source `958398e6889a4b417cea25d744147f175f7687b7`, completes all 21 coordinates against `9d366253417822c279692767b89dcf1ff0388c5c`: three ordinary controls pass; all 18 rejection cases have an uncaught Laminas protocol exception and are not passes. Their cursors remain correct and subsequent requests deliver each recipient once. This is not evidence of the modern cursor defect on v12.9.5. The reused first control is not extra coverage.

Source review of `8a1486834c6cf805974444d6e970922deca0b598` identifies the later change to the broader catch(Throwable)/continue path.

## Independent corrected-source matrix

[Run 46246282945](https://github.com/u5cms/u5cms/actions/runs/46246282945), test source `09e749f3eafa9ebceeb8a95084695adcb4f31796`, completes all six jobs successfully on PHP 8.4/MariaDB 11.4. All six full job logs were retrieved and checked.

**126 complete sequences pass, with 378 locally accepted SMTP messages.** The regression also requires the accepted recipients to equal the database cursor's exact prefix after every cron response. The final delivery order is first, second, third, without omissions or duplicates. Subject, MIME recipient, plain and HTML personalisation, actual SMTP envelope and database recipient audit list are checked separately. A further call reports nothing to send and leaves the database unchanged.

| Line | Application pinned by the independent matrix | Final candidate with regular-CI metadata fallback |
| --- | --- | --- |
| Stable candidate | `da1015073124094f1b40f561d47537d6e5bfb227` | `3f221c3eba79abdc0b8c47e80c308f17c0f4d610` |
| V13 | `3be7c0b14231545f779421e89e5534a08ab3fa9c` | `8bdce2870bbddfd7e9ac0553b6aa8700017c8858` |
| V14 | `8760cf98e0b358bd2a0541ab69c187194a4be36e` | `2d3fc7e7c29078b05afdd342d8f5a85e761a6dd0` |
| V15 | `34064f4950f6fb5d4f9afbe5b0c37c02d5eb0a5d` | `e8aabcef4ba489c301d0086f1ddc8bab242f5398` |
| V16 | `5b2ff42f4d8ac4c330b2a2e413a9641d45ca7d90` | `563bd07b02c366c281b30eabce38fed0de86b95d` |
| V17 | `9163b6f56b1fca82b610f574d42632edec13699f` | `56f05fcdb2e66115b0a61ad1d29fae94b111ad2a` |

Between the two columns only the test's source-label fallback changes; application bytes are identical. The first regular-CI integration attempts lacked the optional U5_AUDIT_REVISION variable and stopped with KeyError. Those failed jobs are retained as failed evidence. The fixture now uses GITHUB_SHA, or working-tree outside CI, when the optional label is absent. No application assertion, work limit or timeout is relaxed.

The regression is included in each line's ordinary PHP 8.3/8.4 acceptance workflow. Existing mail concurrency, updater, form, editor, export and browser checks remain enabled. The future lines retain their own versions and application differences.

## Reproduction and scope

Run `python3 tests/mail-failure-regression.py` from a corrected source with the existing U5CMS_TEST_* database environment and PHP dependencies. Its database factory creates and removes an isolated installation. U5_AUDIT_APPLICATION and U5_AUDIT_REVISION can pin another application directory and label. The test uses real mailingcron.php requests and a loopback SMTP server; it never delivers externally. SQL seed values follow the native job/queue contract, including empty recipient-audit strings.

This matrix uses one job, three recipients, no pacing delay and explicit 451 rejection with known non-acceptance. It is server-side validation, not new browser interaction coverage. It does not prove failure recovery for international recipient addresses, external providers, arbitrary batch sizes, ambiguous SMTP acknowledgements, process loss after SMTP acceptance but before the cursor update, or production load. A continuously rejected recipient remains pending until the transport problem is resolved. Earlier concurrency, multiple-job and browser results are separate evidence and are not added to this matrix's case count.
