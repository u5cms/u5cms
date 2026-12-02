# u5CMS 12.10.28

Rename now opens existing read-only mutex files on filesystems that support exclusive locks on read-only descriptors. Renames still exclude other writers on the same mutex. A missing mutex is created in `fileversions`. A path that cannot be opened or locked reports the affected file.

The result window shows whether this operation has a saved plan. A damaged checkpoint has its own diagnostic in the recovery overview. Other valid plans remain available. Each nested lock owner can release its handle once.

Named search updates, full indexing and media access provisioning can also use an existing read-only mutex. Full indexing keeps its durable checkpoint and successful watermark in their separate files; updating the legacy hint inside the mutex is optional. An unsupported locking operation is reported separately from a competing process.

The regression cases cover the backend Rename form, the original and renamed database rows, a competing holder, existing read-only mutexes and a failure before the first checkpoint. Native tests run PHP without root privileges, preserve mutex inodes, bytes and permissions, verify exclusion between processes, kill a lock owner and complete full indexing. The same tests identify the five affected entry points on the previous release. See [Rename and recovery](rename.md).
