# u5CMS 12.10.49

An accented link label could cause a page save to interrupt requests for unrelated public images. The editor now distinguishes the label from the resource name. An ambiguous resource name still receives conservative access checks.

Adding a reference to an image that is already public on another page no longer places a temporary denial marker on that image during an ordinary public addition. Access is still recalculated. A private image remains protected until its public grant takes effect. Removing access or changing a page's access policy can still interrupt requests while permissions are updated.

No database or configuration change is required. Restore the previous application files to roll back. Preserve local customisations when replacing files.
