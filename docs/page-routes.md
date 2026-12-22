# Preview page routes

[Handbook](README.md) · [Public development notebook](https://github.com/u5cms/u5cms/issues/664)

## Summary

Open **Routes** in the page editor to try removing a link or changing the menu before saving. The checker compares paths from the homepage and menu. Two pages that link to each other can still lose their last route in. A page already shared only by its direct address generates no new warning.

**For** editors working on one public language version. **Version** experimental V-NG, second round. You can also download [page-routes.html](../u5admin/page-routes.html) and open it directly in a browser. Drafts last until you close or reload the checker.

## Try the island test

1. Open **Routes**. In the example, the published route to `maps` is `home → walks → maps`.
2. With `home` selected, clear **Draft links on this page**. Both `walks` and `maps` lose their route. Their links to one another still exist.
3. Enter `maps` in **Draft menu targets** and select `walks` under **Show route to**. The warning clears. The draft route is `Menu → maps → walks`.
4. Select **Reset draft** to restore the published links and menu. Ordinary editing and saving take place in the page editor.

If visitors already know a landing page address, expand **Pages shared by direct link**. Enter the page name there. With the link from `home` removed and the draft menu empty, entering `walks` gives `Direct link → walks → maps`. Both pages are now reachable only via a direct entry. Removing that entry from the comparison brings the lost-route warning back. This per-comparison designation follows [Claude's proposal for intentional direct links](https://github.com/u5cms/u5cms/issues/664#issuecomment-7885526825). It changes no page setting or access rights.

## Check your own pages

1. In a signed-out browser, open the pages in the language you intend to check. Save the rendered HTML with the page object as its filename, for example `home.html`, `walks.html` and `maps.html`. Choose HTML only and keep the original visitor link addresses. Include intermediate pages that could provide another route.
2. In **Load saved visitor pages**, enter the full homepage address, for example `https://example.org/site/index.php?c=home&l=en`. Select all the files and choose **Load pages**. The heading below the title shows the site, page count and language.
3. Choose **Page to edit**. The draft starts with the published target names, one per link. Remove one line for each link you plan to remove. Edits to several pages and the shared menu can be tried together. For a rendered draft you already have, choose **Use rendered draft HTML** and select the file for that page. Importing a draft homepage also replaces the draft menu.
4. Read **Route changes** and compare the published and draft paths to any page. A missing target means the inventory is incomplete. Add its HTML file to the set and reload the published pages before drawing a conclusion. Loading a new set starts a fresh comparison.

## Rehearse a rename

Use **Routes → Rehearse a rename** before changing a page name. This works on the published captures independently of **Try a draft**. It assumes that all recognised links follow their page, as intended for ordinary CMS links with **Update links? yes**. The [actual Rename action](renaming.md) handles dependencies that visitor HTML cannot reveal. A manual URL may be exempt from rewriting. The rehearsal makes no changes to the CMS.

1. In the island example select `walks`, enter `trails` and choose **Preview rename**. Both `home` and `maps` have one link to update. The sample bookmark now has one proposed hop to `trails`. Try `https://example.org/?c=walks&l=en&tag=a&tag=b#hill`. The planned address retains both tags and the fragment.
2. With `trails` selected, enter `walks` and preview the return. The original address is direct again. The forwarding list now contains only `trails → walks`. Each old name refers to the page itself, so a further rename cannot add another hop.
3. Enter `trails` again. Read the warning before choosing **Try a new offline page here**. Check `https://example.org/?c=trails&l=en`. This bookmark still goes to `walks`. Select **Preview publishing the new page**. The same bookmark now goes directly to the replacement. Links updated during the earlier rename still point to `walks`.
4. **Reset rehearsal** discards all proposed names and replacements. Loading a new published set or reloading the tool also clears the plan. No installation or configuration change is needed.

### Check the links after a real rename

Keep the rehearsal open. After a [rename in a practice installation](renaming.md), capture the published referring pages again using their **current** filenames. Select the renamed page under **Page to rename**, choose the fresh files under **Pages after the rename** and select **Check links to the selected page**. This second file picker leaves the original captures in place.

| Finding | Next step |
| --- | --- |
| Missing captures | Add the named sources to the selection. The homepage supplies the menu. |
| A source still links to the old name | Inspect that page even if a redirect makes the link appear to work. Reusing the address could send visitors elsewhere. |
| Counts differ | Compare the links in the named area with the original capture. Check manual links and intentional edits. |
| Counts match | Open the real destination and test the old bookmark separately. Matching totals cannot prove which individual links changed. |

Only originally referring pages and their originally referring regions count. The check flags references to the original name and current forwarding names in those regions. It cannot infer intent after reuse. Use one language and one installation throughout. Page names are matched exactly. The preview accepts new names of 4–20 ASCII letters, digits or underscores, excluding reserved template names. It blocks case variants and taking another page's forwarding name through a rename. It cannot check names outside the inventory.

The address field models ordinary visitor URLs with a single `c` parameter. Never paste private URLs. The one-hop result is a **plan**. There is no HTTP redirect handler here. The preview cannot verify cache behaviour, file paths, form submissions, access rights or database publication. It runs in this tab without sending the address anywhere. The exercise comes from [Claude's rename challenge](https://github.com/u5cms/u5cms/issues/664#issuecomment-7885526825) and [discussion of draft ownership](https://github.com/u5cms/u5cms/issues/664#issuecomment-7887664990).

## What counts as a route

The checker reads anchor destinations in `#content` or the main landmark. The homepage supplies the menu from `nav`, navigation landmarks and `#navigation`. A root menu entry and multiple links to one target are supported. Addresses must belong to the same installation directory and use its front controller or directory URL. An explicit language on a link must match the chosen language. An omitted language is assumed to be the one captured.

The report covers the supplied pages and recognised links. Text mentions, other languages, external addresses and same-page fragments add no route. Elements marked hidden or inert, including inline hidden submenus, are skipped. Stylesheet visibility, scripted links, search, redirects, custom URL rewrites, other template regions and menus that appear only after interaction require a separate check. Only include captures the intended visitor can open. If the site uses custom navigation, review the proposed menu against the visitor view.

The checker reads the selected files locally and retains only their link lists for comparison. It makes no site requests. A large site can have several equally short paths to one page. **Show route to** displays one of them.

## Repeat the checks

Serve a V-NG checkout as static files on the loopback address, for example with `python3 -m http.server --bind 127.0.0.1 8000`. Open [the browser checks](../tests/page-routes.html) on that server. Each case runs against a fresh copy of the checker with invented visitor pages. The suite includes the island, an alternate route, a previously unlinked page, draft import and a cycle of 10,000 pages. The rename checks cover both referring pages, repeated renames, an offline replacement, publication, invalid inputs, query preservation and comparison with fresh captures. All 16 cases passed in WebKitGTK 2.54.3 with invented data on loopback. These are browser checks of the standalone tool. They do not exercise PHP or a live database.
