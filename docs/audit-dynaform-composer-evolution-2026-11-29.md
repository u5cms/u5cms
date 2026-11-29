# Shipped DynaForm composer and existing responses — 29 November 2026

## New coverage and result

**Sixteen complete browser flows passed on eight exact application sources. No application correction or new release is required by this focus.** The same current teaching components were used against origin, direct predecessor 12.10.18, stable 12.10.19 and the five maintained future heads. All eight component Git blobs were freshly compared on V13–V17 and match the stable teaching sources byte for byte.

The hypothesis comes from the actual composer → definition rows → renderer → MF loader → save/version → saved-result/CSV chain. A previous audit changed a simple form definition by SQL; it did not exercise the shipped composer's own forms, a separate designer identity or a previously opened response completing after a non-breaking definition change.

## Reproducible runtime evidence

[Run 46223247946](https://github.com/u5cms/u5cms/actions/runs/46223247946), audit commit `8b7b2ed3b05ee35cafbc5b033e2ae7ce6f08e67b`, ran PHP 8.4, disposable MariaDB 11.4 and pinned Chromium/Firefox through `tests/composer-evolution.py` and `tests/composer-evolution.cjs`. All eight full job logs were fetched and analysed. It passed on the first execution; no failed first matrix was relabelled as a pass and no unchanged-source retry was used.

| Application source | Job | Completed flows |
| --- | --- | --- |
| `9d366253417822c279692767b89dcf1ff0388c5c` | 141222446979 | Chromium + Firefox |
| `ade0955d414e01d9db74ac03f532f425afb388e2` | 141222446914 | Chromium + Firefox |
| `9a262cf7d8df54d01c1ae9592cfe58fccb5dc52e` | 141222447072 | Chromium + Firefox |
| `96e45f4cc051305a3c63349ce6aaef311654bcb0` | 141222447020 | Chromium + Firefox |
| `d6d0d5fdd9785518f9979f2517fb21905ff041de` | 141222447015 | Chromium + Firefox |
| `d84e34bf6c06a6751555d695bb65bbe5df3f7a1a` | 141222446978 | Chromium + Firefox |
| `983bf430831c2e4c18586bbd282d92e654ca812e` | 141222446769 | Chromium + Firefox |
| `7412d22deea0b02bdc740026836bff63a035f887` | 141222447012 | Chromium + Firefox |

The eight unmodified page sources under `docs/dynaform/example/` are installed as their actual named CMS resources. A real backend designer creates three definitions through **Add a question**, then follows the delivered native Edit link to change the condition definition's position, label and translated options. A fourth optional question is added through the same configuration form. The application PHP source comes unchanged from each exact archive. The data factory and current teaching material are pinned lab inputs; these components did not ship with the historical origin.

Two separate page readers, Bob and Clara, are absent from the backend accounts table and authenticate using the actual page-login rules. Their browser contexts and saved answers are separate. The designer and a reader's attempt to open designer pages/the resolved definition-edit URL use the real access checks; the reader requests receive HTTP 401.

Each complete flow performs nine accepted native save actions (five definition writes and four response writes) and two stale POSTs whose complete selected form-data rows remain unchanged: **144 accepted save actions and 32 refused stale POSTs** across the sixteen flows. Each acceptance is observed through its actual HTTP response and destination or independent stored-row check. There is one actual active CSV export per flow, sixteen in total. These are workflow coordinates, not inflated assertion counts.

## Contracts observed

- A first saved empty optional answer remains empty despite a non-empty definition default. The room name includes Genève, CJK and an emoji; later notes include semicolon, apostrophe, ampersand and umlaut.
- Definition-only UI writes leave every selected response column unchanged, checked through full-row byte digests.
- An answer form opened before the non-breaking definition change may still finish. It is not rejected solely because an optional field or translated label changed.
- A definition editor opened before the designer's accepted change cannot overwrite the newer definition under explicit conflict policy `all`. A separately retained old answer likewise cannot overwrite a newer response. Both rejections are verified with unchanged complete selected rows; native conflict wording/status beyond HTTP 200 is not separately claimed.
- French options retain codes `open`, `done`, `later` and labels `Ouvert`, `Terminé`, `Plus tard`. The reordered controls appear in definition-position order. The newly optional key count begins empty and later survives as `2` after fresh German/French opening.
- A locally edited answer discarded without submission leaves storage unchanged and a fresh opening restores the accepted value.
- Clara's result remains her own even with Bob's record ID and username in query parameters. Bob and Clara each retain one active answer; Bob has two historical versions.
- The original Bob head/data bytes, author and time are found unchanged in history. Internal `u5cms_formversion` is absent from stored headers.
- The actual active CSV contains the accepted two identities, stable option code and new field, follows the existing semicolon transport convention, and excludes stale, discarded and default-substitution text.

## Source material and limits

Shared component blobs: library `c21236b7680d482906dab91572d3d9c1d0cebe6f`; edit `67c3a0bd79b9a03b0f0a6cc8c8188681690b3383`; composer `327eaa1b80b51cf5b27394e0c057f982e436c09e`; room edit `183aebe05ef7ad1c2d99ce161048751600ca26de`; design `ab0991294a54cd2104234114b0a44dbfcef296ba`; introduction `60f14a7ad5ab50b0901ccdaa9b3252be7f6bfd64`; answer form `d3d5d2c1da195c181b4feac28f3b9788c119a44a`; saved result `b7e615ed188ec3b755794e24c3ac4faf8d4081a9`.

This is the supplied teaching implementation, not a private Dossier QID composer or its site-specific access integration. The fixture uses a common native standard database, explicitly configured languages and Basic page authentication, with `checksaveversionconflictinfrontendforms='all'`. The allowed same-user overwrite under policy `foreign` is unchanged and is not contradicted. It is sequential, waits over one second for historical timestamp compatibility, and adds no same-second/concurrent-write claim. It covers personal MF; shared MFS was covered separately and is not re-counted here. Upload, deletion/retirement of definitions, historical wording reconstruction, a custom site writer and federated login are not part of these sixteen flows. Browser geometry/painting and concrete responsive site acceptance are not certified by these form observations.

The earlier green maintained-head CI was freshly reread as existing evidence, not executed again for this new coverage. Latest remains 12.10.19. No maintained application head, reference installation, production installation or PR was changed by the audit. The full actual Dossier flow, cumulative future-line final review and three historical browser causes remain open. No deployment approval, deployment message or production rollout follows from this receipt.
