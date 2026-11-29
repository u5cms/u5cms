# u5CMS 12.10.19

Concurrent requests to `mailingcron.php` could read the same queue position before either SMTP delivery completed. Both workers could then deliver the same recipient and record just one progress step. This inherited defect is reproduced on 12.9.5, 12.10.17, 12.10.18 and V13–V17 with two independent PHP workers and an external SMTP acknowledgement barrier.

Cron dispatch now takes a non-waiting advisory lock specific to the selected database before reading the queue. A competing cron returns `Mail queue busy; try again later.` without sending or advancing the queue. The lock is released on shutdown, including ordinary early returns. The next scheduled call can continue normally. Direct mail delivery, editing, message formatting and existing waiting intervals are unchanged. No database schema or configuration change is required; `r/runonce.php` is unchanged.

The regression test uses the actual endpoint, two independent HTTP servers and a local SMTP receiver. It checks the competing response, personalised recipients, final queue state, minimum waiting interval and completed-queue lock release. Existing server and browser acceptance remains required on stable and all five maintained future lines.

This repair prevents overlapping workers from dispatching the same queue position. It does not guarantee exactly-once delivery after a process dies between SMTP acceptance and recording progress, or after an ambiguous SMTP acknowledgement. Site-specific acceptance and the cumulative future-branch review remain separate requirements.
