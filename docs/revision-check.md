# Check one saved page revision

[Trusted browsers](trusted-device/reference.md) · Page checks from 12.10.51 · Standard image text checks in the development version

A local PHP service can check whether a previously recorded save still matches the current page and exactly one history entry. The check returns a boolean for the current request. It has no HTTP route, creates no session and writes no records.

## Before calling

Use the same installation and HTTPS entry point as the [trusted identity check](trusted-device/reference.md#check-identity-in-a-separate-php-application). Use a current trusted account with higher administration rights (HIADRI). The service must separately enforce its site, operation, page and history permissions. The page check accepts only active pages of type `p`. Use the [separate image text check](#check-one-standard-image-text-revision) for standard images.

Load a single authorised record from an independent protected source that captured the save. Bind it to this installation and operation. Never take the expected values, identity, site authority or policy from form fields. Keep the evidence private. Do not expose a lookup route or try candidate values until one matches.

## Call the check

For a PHP entry point one directory below the site root, the service provides a fixed site authority, the expected normalised account, the saved record and a server-side permissions object.

```php
require_once dirname(__DIR__) . '/revision-check.inc.php';
$checkRight = static function ($right, $site, $actor, $page, $language, $revision) use ($permissions) {
    return $permissions->allows($right, $site, $actor, $page, $language, $revision) === true;
};
$confirmed = u5CheckPageRevision('cms.example.test', $expectedActor, $savedRecord, $checkRight);
```

The closure must check both `current` and `history` separately against live permissions. It receives only the supplied scope and must return the boolean `true` for each right. Apply local restrictions, including any backend-specific policies. If the service cannot establish those rights, stop. The include does not run backend hooks.

## Saved record format

| Field | Required value |
| --- | --- |
| `object_id` | Exact page name |
| `lang` | Two lower-case letters matching one configured language slot |
| `revision` | Positive decimal string containing the saved revision timestamp |
| `saved_at` | The same timestamp as a PHP integer |
| `content_hash` | Lower-case SHA-256 of the serialised language, slot and text |
| `source_hash` | Lower-case SHA-256 also covering the original attribution and timestamp |

At capture, use UTF-8 database values, preserve nulls and empty strings, and use the integer slot from 1 to 5. Use ordered PHP associative arrays. The metadata keys in order are `name`, `typ`, `operator`, `ip`. The text keys are `title`, `desc`, `key`, `content` using the selected slot. Keep source values inside the authorised service.

```php
$contentHash = hash('sha256', serialize([$language, $slot, $text]));
$sourceHash = hash('sha256', serialize([$metadata, $savedAt, $language, $slot, $text]));
```

## Interpret the result

The check reads both sources together and repeats the observation after checking permissions again. A changed revision, different text, mismatched metadata, ambiguous language, missing or duplicate history, withdrawn permission or database failure results in `false`. Leave that case unresolved. Never change the original records to make a check pass.

A positive result applies only at the time of observation. It neither proves authorship on its own nor reserves a row for a later write. Recheck at the point of use. Do not cache the result. There is no schema change. Before reverting, disable consumers or make them deny the operation when the include is missing.

The disposable database suite runs [the regression cases](../tests/revision-check-regression.php), including a concurrent edit between observations.

## Check one standard image text revision

For PHP developers using the development version. A separate include checks the saved text for one active standard image of type `i`. It does not read an image file or verify an upload. The same Trusted identity, site, administration and [saved record requirements](#saved-record-format) apply. Use the exact image name and type `i` when capturing the metadata. Preserve the four text fields in the same order, including null and empty values.

The calling service must grant `image-text-current` and `image-text-history` independently for the exact image, language and revision. Deny unknown rights. Page permissions confer neither image permission. Use an independently recorded image save and an up-to-date permissions object as in the page example.

```php
require_once dirname(__DIR__) . '/image-text-revision-check.inc.php';
$checkImageRight = static function ($right, $site, $actor, $image, $language, $revision) use ($permissions) {
    return in_array($right, ['image-text-current', 'image-text-history'], true)
        && $permissions->allows($right, $site, $actor, $image, $language, $revision) === true;
};
$confirmed = u5CheckImageTextRevision('cms.example.test', $expectedActor, $savedImageRecord, $checkImageRight);
```

Only a matching text revision with both permissions on both observations returns `true`. The [image text regression cases](../tests/image-text-revision-check-regression.php) exercise the two checks together in a disposable installation. A page record, a missing image right or a concurrent edit must return `false`.
