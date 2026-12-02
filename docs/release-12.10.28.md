# u5CMS 12.10.28

Rename now opens existing read-only mutex files on filesystems that support exclusive locks on read-only descriptors. Renames still exclude other writers on the same mutex. A missing mutex is created in `fileversions`. A path that cannot be opened or locked reports the affected file.

The result window shows whether this operation has a saved plan. A damaged checkpoint has its own diagnostic in the recovery overview. Other valid plans remain available. Each nested lock owner can release its handle once.

Named search updates and media access provisioning can also use an existing read-only mutex. Full indexing still opens its run marker for writing because it records progress for older installations. An unsupported locking operation is reported separately from a competing process.

The regression cases cover the backend Rename form, the original and renamed database rows, a competing holder, existing read-only mutexes and a failure before the first checkpoint. See [Rename and recovery](rename.md).
