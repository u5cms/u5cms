# u5CMS 12.10.20

Saving the native media-caption forms meta.php or metai.php could erase search keys that these forms do not contain. The stable handler treated missing POST fields as empty values and also recorded those empty values in text history. Actual Chromium and Firefox submissions reproduce this on 12.10.19 and its direct predecessor.

The metadata handler now changes optional search keys and access fields only when explicitly posted. Unposted database columns are copied directly into history, retaining original bytes and SQL NULL. Existing caption trimming, conflict handling and deliberately posted empty values remain supported. Media access continues to follow the established referring-page provisioning policy.

No schema or configuration change is required. r/runonce.php is unchanged. V13–V17 already use their own conditional-field metadata writer; their own versions, functions and established history representation are retained.

The regression uses both shipped caption forms in Chromium and Firefox. It checks multilingual captions, empty and NULL legacy fields, a protected referring page, independent reopening, rejected stale saves and permitted explicit clearing of a search key. Full release acceptance and exact maintained-head checks are required before publication.
