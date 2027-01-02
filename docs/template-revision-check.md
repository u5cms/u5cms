# Check a saved HTML template revision

[Handbook](README.md) · [Trusted browsers](trusted-device/reference.md)

## Summary

A local PHP service can check whether an independently recorded save of
`htmltemplate!html` still matches the current template and a single history entry.
The check returns a boolean. It never runs the template, exposes its source,
changes an attribution or writes a record.

**For** PHP developers integrating a local service with one installation.

**Version** Development version containing [the template include](../template-revision-check.inc.php).

## Before you start

Use the [trusted identity check](trusted-device/reference.md#check-identity-in-a-separate-php-application)
on the same HTTPS installation with a current trusted account and higher
administration rights (HIADRI). Your service must independently enforce site,
operation, template and history permissions, including any local restrictions.
The include does not run backend hooks.

Only the standard [typed HTML template](12.11.0-code-assets.md) is supported.
If the installation uses a different template name after migration or a
rename, or still selects the legacy export, leave the check unresolved.
Never substitute one name for another in the saved record.

## Call the check

1. Load one protected record captured independently at save time. Bind it to
   this installation, operation and revision. Use the [saved record format](revision-check.md#saved-record-format)
   with `object_id` set to `htmltemplate!html`, metadata type `c` and the exact
   two-letter language of the first slot. Use integer slot `1` for both
   digests. Preserve `title_1`, `desc_1`, `key_1` and `content_1` in that order,
   including nulls and empty strings. This template is shared across languages.
2. Obtain the fixed site authority, normalised account and current permissions
   from the service. Keep these and the saved record independent of request
   parameters. Grant `template.current` and `template.history` separately.
   Page permissions are insufficient.
3. For an entry point one directory below the site root, call the function
   with that record and your live permissions object.

```php
require_once dirname(__DIR__) . '/template-revision-check.inc.php';
$checkRight = static function ($right, $site, $actor, $object, $language, $revision) use ($permissions) {
    return in_array($right, ['template.current', 'template.history'], true)
        && $permissions->allows($right, $site, $actor, $object, $language, $revision) === true;
};
$confirmed = u5CheckTemplateRevision('cms.example.test', $expectedActor, $savedRecord, $checkRight);
```

## Interpret the result

Both observations must find one resource named `htmltemplate!html` of type `c`
with archive state `deleted=2` and one matching history row. Each observation
checks the original metadata, language mapping, text and permissions. A second
resource with the same name makes the result ambiguous even if its state differs.

| Result | Action |
| --- | --- |
| `true` | Use the result only for this observation. Recheck at the point of use. It establishes neither authorship nor a lock on the row. |
| `false` | Leave the case unresolved. Check the original evidence, current identity and rights, language mapping and revision. Never recreate missing evidence from current data. |

Keep the result private. Do not expose a lookup route, probe candidate values
or fall back to the [page check](revision-check.md). Disable the consumer
before removing the include.

The [disposable database tests](../tests/template-revision-check-regression.php)
cover a matching save, conflicting copies, permission withdrawal, loss of trust
and a concurrent edit. Run them through the [Trusted database suite](../tests/trusted-device-database-regression.php)
on isolated data.
