# Preview page routes

[Handbook](README.md) · [Public development notebook](https://github.com/u5cms/u5cms/issues/664)

## Summary

Open **Routes** in the page editor to try removing a link or changing the menu before saving. The checker compares paths from the homepage and menu. Two pages that link to each other can still lose their last route in. A page already shared only by its direct address generates no new warning.

**For** editors working on one public language version. **Version** experimental V-NG, first round. You can also download [page-routes.html](../u5admin/page-routes.html) and open it directly in a browser. Drafts last until you close or reload the checker.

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

## What counts as a route

The checker reads anchor destinations in `#content` or the main landmark. The homepage supplies the menu from `nav`, navigation landmarks and `#navigation`. A root menu entry and multiple links to one target are supported. Addresses must belong to the same installation directory and use its front controller or directory URL. An explicit language on a link must match the chosen language. An omitted language is assumed to be the one captured.

The report covers the supplied pages and recognised links. Text mentions, other languages, external addresses and same-page fragments add no route. Elements marked hidden or inert, including inline hidden submenus, are skipped. Stylesheet visibility, scripted links, search, redirects, custom URL rewrites, other template regions and menus that appear only after interaction require a separate check. Only include captures the intended visitor can open. If the site uses custom navigation, review the proposed menu against the visitor view.

The checker reads the selected files locally and retains only their link lists for comparison. It makes no site requests. A large site can have several equally short paths to one page. **Show route to** displays one of them.

## Repeat the checks

Serve a V-NG checkout as static files on the loopback address, for example with `python3 -m http.server --bind 127.0.0.1 8000`. Open [the browser checks](../tests/page-routes.html) on that server. Each case runs against a fresh copy of the checker with invented visitor pages. The suite includes the island, an alternate route, a previously unlinked page, draft import and a cycle of 10,000 pages.
