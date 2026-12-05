# u5CMS 12.10.36

The backend updater preserves stylesheet query parameters and numeric query prefixes in stored code. Older HTML templates retain their custom head when missing standard dependencies are added. The exporter refreshes local stylesheet links and preserves their parameters and fragments.

On previously upgraded installations the updater rejoins the identifiable split href in the active HTML template, including an intact query on an external stylesheet. Compare other code, page text and any missing numeric values with a pre-upgrade backup. Values already removed from the database cannot be reconstructed from the damaged URL alone.
