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

**126 complete sequences pass, with 378 locally accepted SMTP messages.** The regression also requires the accepted recipients to equal the database cursor's exact prefix after every cron response. The final delivery order is first, second, third, without omissions or duplicates. Subject, MIME recipient, plain and HTML personalisation, actual SMTP recipient envelope and database recipient audit list are checked separately. A further call reports nothing to send and leaves the database unchanged.

| Line | Application pinned by the independent matrix | Final candidate with regular-CI metadata fallback |
| --- | --- | --- |
| Stable candidate | `da1015073124094f1b40f561d47537d6e5bfb227` | `3f221c3eba79abdc0b8c47e80c308f17c0f4d610` |
| V13 | `3be7c0b14231545f779421e89e5534a08ab3fa9c` | `8bdce2870bbddfd7e9ac0553b6aa8700017c8858` |
| V14 | `8760cf98e0b358bd2a0541ab69c187194a4be36e` | `2d3fc7e7c29078b05afdd342d8f5a85e761a6dd0` |
| V15 | `34064f4950f6fb5d4f9afbe5b0c37c02d5eb0a5d` | `74e417a77a7a66d46bbe3992218c557453e38c8b` |
| V16 | `5b2ff42f4d8ac4c330b2a2e413a9641d45ca7d90` | `329195908220fd893cc61e592027a316d41a6036` |
| V17 | `9163b6f56b1fca82b610f574d42632edec13699f` | `de2750bb94780c95ff9e6758d4ad11d6714a5d59` |

Application bytes are identical between the two columns. The later candidates add the test's source-label fallback and, on V15–V17, the port-allocation fixture correction described below. The first regular-CI integration attempts lacked the optional U5_AUDIT_REVISION variable and stopped with KeyError. Those failed jobs are retained as failed evidence. The fixture now uses GITHUB_SHA, or working-tree outside CI, when the optional label is absent. No application assertion, work limit or timeout is relaxed.

The regression is included in each line's ordinary PHP 8.3/8.4 acceptance workflow. Existing mail concurrency, updater, form, editor, export and browser checks remain enabled. The future lines retain their own versions and application differences.

## Integrated sources and regular CI

All 28 final candidate/fixbranch workflows complete successfully on their pinned heads. All 66 complete job logs were retrieved and reviewed. The actual integrated heads below each have successful push workflows: 11 runs and 27 complete job logs, covering PHP 8.3/8.4 acceptance and the future lines' PHP 8.3/8.4/8.5 feature contracts.

| Line | Integrated source | Successful actual push runs |
| --- | --- | --- |
| Stable/main | `65dd831809fa864f46eb02cc4ad33de9f3e8e5e4` | [46247646128](https://github.com/u5cms/u5cms/actions/runs/46247646128) |
| V13 | `b2918f4a777129836315715865a546f7be7e126e` | [46247497018](https://github.com/u5cms/u5cms/actions/runs/46247497018) / [46247497020](https://github.com/u5cms/u5cms/actions/runs/46247497020) |
| V14 | `bc21319c7c3930fb891a6806fd08bdee3259a80c` | [46247425474](https://github.com/u5cms/u5cms/actions/runs/46247425474) / [46247425500](https://github.com/u5cms/u5cms/actions/runs/46247425500) |
| V15 | `dd44610b2bbbc67096f77576d16e90d122cd4042` | [46248704073](https://github.com/u5cms/u5cms/actions/runs/46248704073) / [46248704050](https://github.com/u5cms/u5cms/actions/runs/46248704050) |
| V16 | `0ab0cf27df033f9443713b3be3431c74cbe7ffad` | [46249099753](https://github.com/u5cms/u5cms/actions/runs/46249099753) / [46249099854](https://github.com/u5cms/u5cms/actions/runs/46249099854) |
| V17 | `ced6f3d66fcdb6623ff5daf7766bf68fa229c5c1` | [46249130352](https://github.com/u5cms/u5cms/actions/runs/46249130352) / [46249130341](https://github.com/u5cms/u5cms/actions/runs/46249130341) |

Each acceptance job completes all 21 SMTP recovery cases. Each future feature job completes both declared groups, including the unchanged OIDC HTTP/browser assertions where present. Existing updater, editor, form, export, backup, search, index, Rename, image, design and responsive contracts remain enabled as appropriate to the line. Re-executing the same scenarios in candidate and push CI is a cross-check, not extra scenario coverage.

The stable merge also includes the separately changed handbook and documentation-test files from `4ba833faaa5cb1acbd4d75cbf279c29d14b79726`. These 44 README/docs/tests paths explain why its complete tree differs from its earlier candidate tree; application correction bytes are unchanged. The actual combined main push above tests both sets of changes. Its superseded documentation-only push 46247279049 was cancelled and is not a pass.

Versions are 12.10.21 on stable and 13.0.0–17.0.0 on the future lines. Their existing updater blobs are unchanged: stable/V13 `f3b8ce6e5571b599d1c667160b53a56f1b7f252f`; V14 `43c416349aeee6aea5a1d5ac12eecb648b5cfb55`; V15–V17 `8e2bdff8c26bd9d690b0d1d58c3f7437d4794c98`.

## Separately reproduced OIDC fixture startup collision

V16 fixbranch push [46246509025](https://github.com/u5cms/u5cms/actions/runs/46246509025), PHP 8.3 job 141294823572, fails before its first OIDC HTTP assertion completes. PHP reports that it cannot bind the backend port because that exact number is already used by the fixture's HTTPS proxy. The client then receives a reset instead of the expected response. PHP 8.4/8.5 complete successfully. The failed job remains failed evidence.

The fixture chose three ports by opening and closing a separate bind(0) probe for each role. The OS can return a previously released number. The correction holds all three probe sockets open together during allocation, then closes them before starting the unchanged servers. It is applied to the identical V15/V16/V17 fixture, with no application, assertion or timeout change.

The [actual-source fault-injection script](../tests/audit-oidc-port-allocation.py) extracts the old and corrected allocator functions directly from their Python syntax trees. A native preferred-port injection produces three identical numbers with the old allocator and three distinct numbers with the corrected allocator. Thirty-two ordinary native allocation controls also pass. This is one fixture-cause reproduction with controls, not 33 new CMS scenarios.

From a clone with the audit and candidate refs fetched:

```sh
git show audit/mail-rejection-receipt-20261129:tests/audit-oidc-port-allocation.py > /tmp/u5-oidc-port-proof.py
git show 563bd07b02c366c281b30eabce38fed0de86b95d:tests/oidc-web-regression.py > /tmp/u5-oidc-before.py
git show 329195908220fd893cc61e592027a316d41a6036:tests/oidc-web-regression.py > /tmp/u5-oidc-after.py
python3 /tmp/u5-oidc-port-proof.py /tmp/u5-oidc-before.py /tmp/u5-oidc-after.py
```

The final feature runs on the three corrected lines complete the real TLS provider suite, 249 HTTP assertions and 73 Chromium assertions per PHP job. This evidence accompanies the allocator reproduction; a green retry alone is not the cause explanation. Probe sockets are released before server launch, so unrelated later port contention remains an environmental limit.


## Reproduction and scope

Run `python3 tests/mail-failure-regression.py` from a corrected source with the existing U5CMS_TEST_* database environment and PHP dependencies. Its database factory creates and removes an isolated installation. U5_AUDIT_APPLICATION and U5_AUDIT_REVISION can pin another application directory and label. The test uses real mailingcron.php requests and a loopback SMTP server; it never delivers externally. SQL seed values follow the native job/queue contract, including empty recipient-audit strings.

This matrix uses one job, three recipients, no pacing delay and explicit 451 rejection with known non-acceptance. It is server-side validation, not new browser interaction coverage. It does not prove failure recovery for international recipient addresses, external providers, arbitrary batch sizes, ambiguous SMTP acknowledgements, process loss after SMTP acceptance but before the cursor update, or production load. A continuously rejected recipient remains pending until the transport problem is resolved. Earlier concurrency, multiple-job and browser results are separate evidence and are not added to this matrix's case count.
