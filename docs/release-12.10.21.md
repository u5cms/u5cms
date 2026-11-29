# u5CMS 12.10.21

A temporary SMTP rejection inside a cron batch of several recipients could leave a gap before the queue cursor. A later cron call would then repeat an already accepted recipient while the rejected recipient was omitted. The defect is reproduced on 12.10.19, 12.10.20 and all five maintained future lines.

Cron dispatch now stops the current batch when the mail transport throws. Earlier confirmed recipients retain their progress; the rejected recipient remains the next one to retry. Direct sending retains its existing error behaviour. The database lock from 12.10.19 still serialises competing cron workers.

No schema or configuration change is required. The updater and the future lines' own versions and functions are retained. The regression exercises batches of 1, 2 and 4 with three recipients, a single explicit SMTP 451 at RCPT or after DATA at each recipient position, and an ordinary success control for each batch. It checks actual envelopes, MIME personalisation, queue cursors, audit lists, recovery and completed-queue replay.

This change does not resolve ambiguous SMTP acknowledgements or process loss after SMTP acceptance and before the database update. A continuously rejecting recipient remains pending; operators must resolve the transport failure before progress can resume.
