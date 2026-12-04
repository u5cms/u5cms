# u5CMS 12.10.35

During the upgrade from the three-language schema, the updater converts complete legacy column names in page content, form-field headers and stored form values. For example, `title_d` becomes `title_1` and `title_d_mandatory` becomes `title_1_mandatory`. Longer identifiers such as `title_deutsch` and `content_delivery` retain their spelling. The conversion also covers archived form rows.

Sites that already use numbered language columns skip this conversion. To verify content from a previously completed three-language migration, compare the affected records with their pre-upgrade backup.
