# u5CMS 12.10.51

A local PHP service can now [check one recorded page revision](revision-check.md) against the current page and its history. The check requires a trusted administrator, independent evidence of the save and separate permission for each source. It returns only a boolean and leaves the original records unchanged.

Ambiguous or stale records remain unconfirmed. The comparison runs twice to detect intervening edits. There is no schema migration or new sign-in method. Before reverting, disable applications that require the include or ensure they deny the operation if it is missing.
