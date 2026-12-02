# u5CMS 12.10.32

In **S → Special funcs → public files**, the list is sorted by modification time, newest first. Uploading or replacing a file puts it among the most recent entries. Files changed in the same second are ordered naturally by name, so `File 2.pdf` comes before `File 10.pdf`. Filtering retains that order.

The list shows who published the current version and when, and identifies the original upload after a replacement when recorded. Earlier tracked publications can be matched to their recorded time. Unattributed files show their modification time and an unknown uploader.

Upload, replacement and deletion are separate entries in the standard transaction log. Each successful upload or replacement saves one copy per filename and local calendar day in **File versions**. The last publication of that day supplies the retained bytes. Removing a public file leaves its daily versions available in the existing File versions manager.

The manager opens at the available screen height. Each file row has compact controls for Open, Localize (L), Links, Download and Delete. Their full names remain available to assistive technology and on hover.
