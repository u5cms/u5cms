# u5CMS 12.10.52

[Rename backups](rename.md#manage-rename-backups) now share a protected
directory. The recovery overview shows age, status and storage use for both
old and new locations. Scheduled maintenance removes verified completed
operations after 30 full days. Unfinished, unassigned or conflicting data stay
available for recovery. Check the overview before upgrading or reverting.

Existing mail cron calls also run maintenance. For installations without mail
scheduling, use the separate maintenance-only CLI option described in the guide.
No database migration is required.
