# u5CMS 12.10.24

Field validation now selects the first control that can receive focus, including on forms with collapsed panels or disabled fieldsets. Templates can use a control named `elements` and still show feedback for all invalid inputs. Saving, editing and deleting form entries use the same field feedback. A submit button named `submit` now leads to the configured confirmation page after a successful save.

For authenticated forms, an optional contact address containing only spaces is treated as empty. Two invalid contact addresses are marked together. An invalid address gets field feedback even when the login has expired. A complete entry still requires a current login and a verified original sender record.

Install the maintenance update over the previous release. Include the new root file `form-field-feedback.inc.php` together with the three form handlers. The update uses the existing database schema and configuration.
