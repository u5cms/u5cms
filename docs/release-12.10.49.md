# u5CMS 12.10.49

An accented link label could cause a page save to interrupt requests for unrelated public images. The editor now distinguishes the label from the resource name. An ambiguous resource name still receives conservative access checks.

Adding a reference to an image that is already public on another page no longer places a temporary denial marker on that image during an ordinary public addition. Access is still recalculated. A private image remains protected until its public grant takes effect. Removing access or changing a page's access policy can still interrupt requests while permissions are updated.

The sitemap now uses the correct search field for the fifth language. Large lists no longer load every page body, and an empty list displays the heading without retrying the search.

If the editor receives no save confirmation within eight seconds, it advises you to keep your draft and check the stored version. The notice does not trigger another save. A delayed confirmation clears the notice.

No database or configuration change is required. Restore the previous application files to roll back. Preserve local customisations when replacing files.

Cumulative archive notifications now carry a protected HTTPS download link instead of a ZIP attachment. The original encrypted ZIP stays on the server. Verify the fileversions permissions, direct static denial and private journal before enabling delivery. Keep the reader, recipients, existing archives and delivery markers intact. A missing or invalid private mail template falls back to the English standard notice; archive integrity and access checks remain mandatory. See [protected delivery](authenticated-messaging/einrichten.md#protected-delivery) for private templates and upgrade checks. On rollback, suspend archive mail until attachment delivery has been reviewed.
