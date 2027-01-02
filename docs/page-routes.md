# Preview page routes

[Handbook](README.md) · [Public development notebook](https://github.com/u5cms/u5cms/issues/664)

## Summary

Open **Routes** in the page editor to try removing a link or changing the menu before saving. The checker compares paths from the homepage and menu. Two pages that link to each other can still lose their last route in. A page already shared only by its direct address generates no new warning.

**For** editors working on one public language version. **Version** experimental V-NG, fourteenth round. You can also download [page-routes.html](../u5admin/page-routes.html) and open it directly in a browser. Drafts last until you close or reload the checker.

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

## Check incoming links before editing a page

[Claude’s example](https://github.com/u5cms/u5cms/issues/664#issuecomment-8289191463) has a cabin page with no typed title. In [NG’s proposed editor](https://github.com/u5cms/u5cmsng/pull/6), links can take their words from the opening sentence. If you change that sentence, where should you look afterwards?

1. Save these four files together. Each row gives the whole file.

   | File | Contents |
   | --- | --- |
   | `home.html` | `<nav><a href="?c=cabin">Stay</a></nav><main>Welcome</main>` |
   | `cabin.html` | `<main>Snow lies until April on the path.</main>` |
   | `news.html` | `<main><a href="?c=cabin">Snow lies until April . . .</a> <a href="?c=cabin">Snow lies until April . . .</a></main>` |
   | `walks.html` | `<main><a href="?c=cabin">Snow lies until April . . .</a> <a href="?c=cabin">Snow lies until April . . .</a></main>` |

2. In **Load saved visitor pages**, enter `https://example.org/site/index.php?c=home&l=en`. Select all four files and choose **Load pages**. In **Page to edit**, select `cabin`. Expand **Check links to cabin**.
3. Enter `Snow lies until April . . .` in **Current link text to match**. You should see **Matching text: 4 of 5**. Check two links each on `news` and `walks`. The homepage menu has one link with different words.
4. Load just `home.html` and `cabin.html` in the same tab. Select `cabin` again. You should see one current link and **Missing since the previous load: news, walks.** Collect those two pages before drawing a conclusion.

A link typed by hand can say exactly the same thing as one filled in from the destination. Check the source and history in that language. After saving, [compare the wording in fresh copies](#check-link-text-without-a-rename) against the complete original set. If all you have is the destination, Routes cannot discover unseen links.

**Which links count?** The list covers recognised page links in the loaded bodies, including links to themselves, plus the homepage menu once. It groups filters and fragments by destination name. It skips ambiguous addresses and gives their total across the loaded copies. It compares the complete link text, including case and punctuation, after trimming and collapsing whitespace. An image alone supplies no text for this check. Leave the field empty to review every counted link. Drafts and trial renames leave the list unchanged.

**How long do names stay?** Only the immediately preceding successful load can supply missing page names. Both loads must have the same origin, installation directory, homepage name and language. A failed load leaves the last good selection in place. Choose **Forget missing pages for all targets** to clear the reminder, or reload the tab to clear everything. The checker sends no requests.

## Check for a first picture

[Claude asked](https://github.com/u5cms/u5cms/issues/664#issuecomment-8196959580) what happens when a page shows a picture where visitors used to read `[trails]`. Try this with two copies of **home.html** in separate folders.

1. Save `<main>[trails]</main>` in the first copy. In **Load saved visitor pages**, use `https://example.org/site/index.php?c=home&l=en` and load that file.
2. Open **Compare pictures and links to pictures**. Under **Original image name**, choose **Proposed name only**. It is already selected if the first copy has no picture addresses. Enter `trails` under **Proposed image name**.
3. Save `<main><img src="r/trails/trails_en.jpg" alt="Hill"></main>` in the second copy. Select it under **Fresh copies of the same pages** and choose **Compare picture addresses**. No image file is needed.

> home body pictures · trails · 0 before, 1 now. [trails] × 1 before, 0 now.

An image may have taken an unused name. An editor could also have removed the text and added a picture. Both histories can leave exactly these copies. Check the saved revisions and any record of the image rename before drawing a conclusion. Put `[trails]` back beside the picture and repeat the comparison. The text count now reads **1 before, 1 now**.

**Did a page gain a route?** The picture alone adds none. To check a surrounding link, include an empty `<main></main>` as **maps.html** in the original set, wrap the picture in `<a href="?c=maps">…</a>` and load the fresh **home.html** under **Use rendered draft HTML**. **Route changes** shows that `maps` gained a route. The picture comparison leaves the draft alone.

**Which words count?** In NG, the [converter](https://github.com/u5cms/u5cmsng/blob/65f949326c6c76ca738f1acbc2e1c9617b89921c/src/Syntax/Converter.php#L922-L932) writes `[[trails]]` and `[[trails|the picture]]` as `[trails]` and `[the picture:trails]`. The [renderer](https://github.com/u5cms/u5cmsng/blob/65f949326c6c76ca738f1acbc2e1c9617b89921c/src/Render/Markup.php#L67-L85) can leave those words on the page while the name is free. Once an image has that name, [both can draw a picture](https://github.com/u5cms/u5cmsng/blob/65f949326c6c76ca738f1acbc2e1c9617b89921c/src/Render/Objects.php#L105-L126).

Routes counts those two single-bracket forms separately. It also counts either double-bracket form if it literally appears in the saved text. The ellipsis in `[…:trails]` and `[[trails|…]]` groups all simple labels without quoting them. Each spelling must fit in one text node and the name must match exactly. The text count skips elements marked hidden or inert, links, code blocks, comments and attributes. An example in ordinary prose still counts. Use one language per set. A saved page cannot establish which command produced the text or whether an image loaded.

## Compare pictures and links to pictures

[Claude’s corrected example](https://github.com/u5cms/u5cms/issues/664#issuecomment-8196959580) has three pictures. For this separate HTML exercise, give the visitor two pictures and a link to the image file. You can check all three addresses in Routes.

1. Save this as **home.html**. Load it under **Load saved visitor pages** with `https://example.org/site/index.php?c=home&l=en`. This exercise needs just one HTML file. Leave the image files out.

   ```html
   <main>
     <img src="r/walks/walks_en.jpg" alt="Hill">
     <img src="r/trails/trails_en.jpg" alt="Hill">
     <a href="r/trails/trails_en.jpg">The picture</a>
   </main>
   ```

2. Open **Compare pictures and links to pictures**. Select `walks` under **Original image name** and enter `trails` under **Proposed image name**. One picture and one link already use `trails`. The two pictures would share an address. Check in the CMS that the name is available before attempting a real rename.
3. In a second **home.html**, change the first image address to `r/trails/trails_en.jpg`. Select this copy under **Fresh copies of the same pages** and choose **Compare picture addresses**. You should see **Picture addresses match**. The two pictures have the same address, so the checker cannot tell which originally used `trails`.
4. Replace the second image with a copy of the link. Select the changed file again and repeat the check. There are still three references. Routes expected two pictures and found one. It expected one picture link and found two. Restore the image to clear both differences.

An `img` contributes its `src` to the picture count. A surrounding `a` with an image file as its `href` contributes a separate picture link. Neither adds a route to a page. Wrap the picture in `<a href="?c=maps">` instead and the anchor supplies a page route to `maps`. Removing the anchor leaves just the picture.

**Scope.** Compare one image rename at a time. Supply all original pages again under the same filenames, including pages that had no pictures. The checker compares each body and the homepage menu separately. Only earlier image addresses contribute to the expected count. Any bracketed text appears alongside it for review. The checker reports references left at the old name. It assumes that references already using the proposed name stay there. The page rename rehearsal runs separately.

**Recognised addresses.** The [renderer](../render/resources.inc.php) can use direct files and thumbnails such as `thumb.php?w=320&f=r/walks/walks_en.jpg`. The comparison recognises local `r/name/name_suffix` paths with JPG, JPEG, PNG, GIF, WebP or AVIF extensions. It checks the filename suffix, direct or thumbnail address, ordered query pairs including timestamps, and fragment. A changed timestamp alone can therefore prompt a review. An explicit `l` must match the chosen language. The filename alone cannot establish the language.

Use public copies only. The report omits filenames of pictures, query values and fragments. Check descriptions, link text, `srcset`, scripted zooms, protected file handlers and custom paths separately. The tool never requests a picture or checks its contents. Loading a new set of pages clears the comparison.

## Rehearse a rename

Use **Routes → Rehearse a rename** before changing a page name. This works on the published captures independently of **Try a draft**. It assumes that all recognised links follow their page, as intended for ordinary CMS links with **Update links? yes**. The [actual Rename action](renaming.md) handles dependencies that visitor HTML cannot reveal. A manual URL may be exempt from rewriting. The rehearsal makes no changes to the CMS.

1. In the island example select `walks`, enter `trails` and choose **Preview rename**. Both `home` and `maps` have one link to update. The sample bookmark now has one proposed hop to `trails`. Try `https://example.org/?c=walks&l=en&tag=a&tag=b#hill`. The planned address retains both tags and the fragment.
2. With `trails` selected, enter `walks` and preview the return. The original address is direct again. The forwarding list now contains only `trails → walks`. Each old name refers to the page itself, so a further rename cannot add another hop.
3. Enter `trails` again. Read the warning before choosing **Try a new offline page here**. Check `https://example.org/?c=trails&l=en`. This bookmark still goes to `walks`. Select **Preview publishing the new page**. The same bookmark now goes directly to the replacement. Links updated during the earlier rename still point to `walks`.
4. **Reset rehearsal** discards all proposed names and replacements. Loading a new published set or reloading the tool also clears the plan. No installation or configuration change is needed.

### Recheck a preview before renaming

[Claude asked](https://github.com/u5cms/u5cms/issues/664#issuecomment-8074886583) what should happen if another editor adds a link after you preview a rename. Compare fresh captures with the original set before you go ahead. If the work has changed, review it and preview again.

1. Load three files with the homepage address `https://example.org/index.php?c=home&l=en`. Save `<main><a href="?c=walks">Walks</a></main>` as **home.html**, `<main>Maps</main>` as **maps.html** and `<main>Walks</main>` as **walks.html**. Preview `walks` → `trails` once. Only `home` links to `walks`.
2. In a fresh set of files, leave **walks.html** alone. Replace **home.html** with `<main>Home</main>`. Put the following in **maps.html**.

   ```html
   <main>
     <a href="?c=walks">Walks</a>
     <form method="post" action="formsave.php?n=walks"></form>
   </main>
   ```

3. Under **Fresh pages before the rename**, select all three fresh files. Choose **Recheck the preview**. The total is still one link. The report shows `home` going from 1 to 0 and `maps` from 0 to 1. It also shows a new form on `maps` that sends to `walks`. The original preview stays in place.
4. Omit **maps.html** and repeat. You should see **Missing captures**. Add a **trails.html** containing `<main>Trails</main>` to the complete set to see a name conflict. If the change is intentional, load the full current set under **Load saved visitor pages** and make a new plan.

Use the original filenames, in one language, including pages that had no links to the object. Include any new pages too. **No baseline** means a newly supplied page refers to the object. The checker cannot tell when the reference first appeared. For both the original and proposed names, it compares body links, the homepage menu and recognised form counts separately. For equal link counts it also checks query pairs and fragments. When those match it checks the [link text at each address](#check-the-text-of-a-link-after-a-rename). The built-in example has counts only.

This check covers one proposed rename. Reset a longer rehearsal to try the first step alone. A match covers recognised references in the supplied files only. Captures cannot show every CMS dependency, identify the form behind a name, detect all edits or prevent later changes. [NG’s rehearsal](https://github.com/u5cms/u5cmsng/pull/5) reads the site’s own rows. V-NG reads saved visitor pages and never runs the rename.

### Which links already used the new name?

[Claude found](https://github.com/u5cms/u5cms/issues/664#issuecomment-8101378018) that renaming a page back could change a link that had never pointed to it. [NG warns before the rename](https://github.com/u5cms/u5cmsng/commit/9ad9a3449d8de924652b22eb9a55258c2d34ea6c). Routes can also compare the result with the original visitor pages. Keep the first set of files and the rehearsal open.

1. Use `https://example.org/index.php?c=home&l=en`. Save `<main>Walks</main>` as **walks.html** and the following as **home.html**. In this example there is no **trails.html**.

   ```html
   <main>
     <a href="?c=walks">Walks</a>
     <a href="?c=trails#east">Eastern trails</a>
   </main>
   ```

2. Load both files. Enter `trails` for `walks`. **Already naming trails** identifies the second link’s source. The missing target could be a page you left out of the capture. Check before making any change. Choose **Preview rename**.
3. In a separate copy of **home.html**, change the first address to `?c=trails` and put the Eastern trails link first. Choose that file under **Fresh copies of referring pages** and select **Check links and forms for the selected page**. The earlier address now matches fresh link 1. Omit the Walks link and the report expects two links but finds one.
4. Preview returning from `trails` to `walks`. Compare with the untouched original **home.html**. Both names match. Now change both links to use `walks`, retaining `#east` on the second. The report counts an extra link to `walks` and a missing link to `trails`. Check the earlier address with its author before deciding what to restore.

**Reading the numbers.** Count from one within the named body or homepage menu. **Original link 2** means the second recognised link in that area of the original capture. **Fresh link 1 to trails** means the first recognised link to `trails` in the fresh area. If another page comes first, the report also gives the position among all recognised links there, for example **(link 2 in this area)**. It checks the complete set of addresses, including repeated query pairs in order. Supply every original source for either name under its current filename.

**Where the evidence ends.** Remove `#east` from both sets and start again. With two identical addresses the checker cannot assign either one to an original link. Even a distinct address shows a match, never the writer’s intention. The comparison covers one rename and an immediate return. For longer plans, check each move with fresh captures. Form actions have their own checks below. Nothing is saved or rewritten by this exercise.

### Check the text of a link after a rename

[Claude asked](https://github.com/u5cms/u5cms/issues/664#issuecomment-8128596175) what happens when an editor inserts another link above the pair or moves a paragraph. A position helps you find a link in one file. To compare two files, Routes counts how often the same link text occurs at each address. This borrows [NG’s idea of counting identical wording before and after a change](https://github.com/u5cms/u5cmsng/commit/c706464c5c2fbeb5e2ae46125cc8d6023de29d82). NG records source references during Rename. Routes reads the visitor HTML you supply.

1. Use `https://example.org/index.php?c=home&l=en`. Save `<main>Walks</main>` as **walks.html** and the following as **home.html**. Load both files and preview `walks` → `trails`.

   ```html
   <main>
     <p><a href="?c=walks">Summer walks</a></p>
     <p><a href="?c=trails">Winter walks</a></p>
   </main>
   ```

2. Make a fresh **home.html** with both links pointing to `?c=trails`. Put the winter paragraph first. Under **Fresh copies of referring pages**, choose that copy and select **Check links and forms for the selected page**. The address alone cannot distinguish the two. The winter wording occurs once in each copy, at original link 2 and fresh link 1 to `trails`. Moving the paragraph produces no text warning.
3. Put summer first again. Add `<p><a href="?c=trails">Autumn walks</a></p>` above it. Select the file again and repeat the check. Routes expects two links and finds three. The earlier wording now appears at fresh link 3. Change **Autumn walks** to **Winter walks** and check again. The report gives **1 before, 2 now** and offers no single position.
4. To try two identical links, start again with **Summer walks** on both original links. Preview the same rename. In the fresh file with just two links to `trails`, change only the first label to **Autumn walks**. The report says **Link text differs for 1 of 2** and points to fresh link 1. **2 before, 1 now** means either original link could account for the surviving wording. Check the page history before deciding what to restore.

The text check ignores link order and keeps each label with its query and fragment. Swapping the labels on differently filtered links raises a warning. If the addresses or counts differ, review those first. For a changed count, Routes can still show how often one earlier address and its text occur. It gives a position for that combination only when the text is non-empty and the combination occurs once on each side.

Routes compares text inside the anchor, including nested words. It folds whitespace and line breaks to single spaces and ignores explicitly hidden text. Case and punctuation count. Image descriptions, accessible names supplied by attributes, stylesheet effects and script changes need a separate check. Only the captured text is available. Equal words and positions cannot establish a link’s history.

### Forms already open

A visitor starts filling in a form on `walks`. You rename the page to `trails`. Where will the answer go? Try [Claude’s open-form exercise](https://github.com/u5cms/u5cms/issues/664#issuecomment-8054781783) in **Rehearse a rename**. No test account or submission is needed.

1. In the island example preview `walks` → `trails`. The bookmark shows one hop. Under **Forms already open**, `walks × 1 → walks` means one form in the original **walks** capture still sends to the name **walks**. If that name is missing, the standard source check stops the save. The editor would find no new answer under **trails**.
2. Rename `trails` to `paths`. The message follows the original page to `paths`, while the open tab still names `walks`. Rename it back to `walks` to clear the warning.
3. Repeat the first rename. Enter `walks` as the proposed name and choose **Try a new offline page here**. The bookmark still leads to `trails`, but the form lookup can already match the draft. Choose **Preview publishing the new page**. The spelling now matches a different page. The warning stays.
4. Choose **Reset rehearsal** to restore the original names. To check your own site, load public captures taken **before** the rename. If a target is missing from the captures, include its page before drawing conclusions. A missing capture alone tells you nothing about the database.

The [rename operation](../u5admin/resource-rename.inc.php) moves existing form records. A form already in a tab keeps its original action. In [the V-NG save handler](../formsave.php), the source lookup uses the submitted name and excludes deleted resources. It does not require the source to be public. Disabling the source check, using a custom writer or requiring sign-in can change the outcome. A name match alone cannot confirm acceptance. On an isolated installation with mail disabled, use an invented answer and check **Form data** for the intended page before relying on the change.

**Check both sets of records as well as the thanks page.** Suppose a walking tour moves from `walks` to `trails`. A boat booking takes over `walks`. Both forms have the same field names. An old tab still sends to `walks`. The V-NG handler [looks up that name](https://github.com/u5cms/u5cms/blob/37ab3dec84caac63ed5d10b9f5f614d5f60a527c/formsave.php#L31-L37) and [checks the submitted keys](https://github.com/u5cms/u5cms/blob/37ab3dec84caac63ed5d10b9f5f614d5f60a527c/formsave.php#L65-L72). If validation passes, the [ordinary insert](https://github.com/u5cms/u5cms/blob/37ab3dec84caac63ed5d10b9f5f614d5f60a527c/formsave.php#L163-L171) uses `n` from the action. The handler reads [`thanks` from the submitted form](https://github.com/u5cms/u5cms/blob/37ab3dec84caac63ed5d10b9f5f614d5f60a527c/formsave.php#L114-L129) and [uses it for the next page](https://github.com/u5cms/u5cms/blob/37ab3dec84caac63ed5d10b9f5f614d5f60a527c/formsave.php#L270-L277). The visitor could see the walking tour’s thanks page while the booking receives the answer. This is a reading of the ordinary save path. [NG tests the two records and the two destinations](https://github.com/u5cms/u5cmsng/blob/5d32d4b5ee6ea50b49e1a32e9cb0a974462c321c/tests/ng-rename-form-open.py) on its old-addresses branch. V-NG warns about the risk and leaves the handler unchanged.

The checker counts default POST actions such as `formsave.php?n=walks&l=en` anywhere in each captured document, including hidden forms. It resolves a supplied base address and checks the site, directory, name and language. It ignores other endpoints, ambiguous names and other languages. Only the target name is kept for each recognised action. It never reads field values to make the comparison. Counts describe markup, not live tabs. Scripted submissions, button overrides, uploaded files and replies from the server are outside the preview. Forms do not add navigation routes.

### Check fresh forms

Can a visitor who opens the site *after* a rename still send to the wrong page? Try this variation on [Claude’s test](https://github.com/u5cms/u5cmsng/blob/5394b97abe8bf8d59ea208c87fc664b5ef2f0046/tests/ng-rename-form-open.py). It uses invented public files only.

1. Load three original captures for `https://example.org/index.php?c=home&l=en`. Put `<main><a href="?c=walks">Walks</a></main>` in **home.html**, `<main>Walks</main>` in **walks.html** and the following in **maps.html**.

   ```html
   <main><form method="post" action="formsave.php?n=walks"></form></main>
   ```

2. Preview `walks` → `trails`. Create and publish a replacement called `walks` in the rehearsal. Keep `trails` selected. In a fresh copy of **home.html**, change the link to `?c=trails`.
3. Under **Fresh copies of referring pages**, choose the new **home.html** and the unchanged **maps.html**. Select **Check links and forms for the selected page**. The links match. **Forms in fresh pages** flags `maps × 1 → walks` because another page now owns that name.
4. Change the action in **maps.html** to `formsave.php?n=trails`. Select both files again and repeat the check. The form target counts now match. **Forms already open** still warns about the original tab.

Include every original form source under its current filename. A missing file leaves a gap. The checker compares the number of recognised actions on each original source page separately. It also lists actions to former names, including intermediate names, even when the expected count matches. Review these manually because a new form might intentionally use a replacement. Newly added sources and changes to individual fields are outside the comparison. Matching counts cannot establish which form owns an answer. No form is sent.

### Check where an old bookmark lands

1. In **Rehearse a rename**, preview `walks` to `trails` and enter `https://example.org/index.php?c=walks&l=en&tag=red&tag=blue#hill` as the visitor address.
2. In **Final address from the visitor’s browser**, paste `https://example.org/index.php?c=trails&l=en&tag=red&tag=blue#hill`. The address matches. Remove `&tag=red` to see a query warning. Replace `#hill` with `#lake` to see both differences.
3. For a real check, use a public bookmark on your own site in a separate visitor tab. Paste the final address and check the actual heading and content there. Never paste private links. Changing the bookmark or resetting the rehearsal clears the pasted address.

The comparison checks origin and path, the page parameter, the ordered list of all other decoded query pairs and the browser’s fragment string. Moving the page parameter alone is harmless. A different path may be intentional. A matching address cannot establish how many redirects occurred, the response status or whether the heading exists. The checker never opens the pasted address.

### Check link text without a rename

[Claude asked](https://github.com/u5cms/u5cms/issues/664#issuecomment-8263588921) whether a link can change its words while it still leads to the same place. In [NG’s example](https://github.com/u5cms/u5cmsng/commit/8a8043c3f79b205e17cae31ae3a938f152660373), a link can take its words from the destination. An editor typing those words on the referring page could produce the same HTML.

1. Save `<main><a href="?c=cabin">Cabin open in May</a> <a href="?c=cabin">Stay</a></main>` as `home.html` and `<main>Cabin open in May</main>` as `cabin.html`.
2. In **Load saved visitor pages**, enter `https://example.org/site/index.php?c=home&l=en`, select both files and choose **Load pages**. In **Rehearse a rename**, select `cabin` under **Page to rename**. Leave **Proposed name** blank.
3. In another folder, save `<main><a href="?c=cabin">Stay</a> <a href="?c=cabin">Cabin open in June</a></main>` as `home.html`. Under **Fresh copies of referring pages**, select just this file. Choose **Check links and forms for the selected page**.

> home body · cabin · Unmatched wording · 1 before, 1 now. Check original link 1 and fresh link 2 in this area.

Both links still lead to `cabin`. **Stay** occurs once in each file. The remaining words differ. Count all recognised page links in the named area from 1 in each copy, including links to other pages. Change **June** back to **May** and check again. Moving the two links leaves no warning.

**What the counts mean.** Routes sets aside matching copies of each label at each address. It counts what remains only at addresses with unmatched text on **both** sides. Adding a third link or removing one on its own cannot trigger a wording warning. If two links say **Stay** and a fresh copy has **Stay**, **Book**, **Book**, the result is **1 before, 2 now**. Either original might account for **Stay**. Routes gives positions only for one unmatched occurrence on each side when both labels are non-empty and unique at that address.

**Scope.** A match needs the same page name, the same remaining decoded query pairs in order and the same fragment. The URL spelling can differ. The report combines the counts for each name in each body or homepage menu separately. An ambiguous address excludes that area from this comparison. A changed filter on another link still gets [its own check](#try-a-missing-filter). [The text rules](#check-the-text-of-a-link-after-a-rename) cover nested words, whitespace and hidden content. The report omits the actual words, filters and fragments.

**Where the words came from.** Positions identify places to look in the two files. They cannot establish which link survived or what produced the words. Compare the source history of the referring page with the title and opening text of the destination in that language. **Reset rehearsal** clears the comparison.

### See which link targets changed

[Claude asked](https://github.com/u5cms/u5cms/issues/664#issuecomment-8232196858) whether a page can look different after a rename even when nobody edited it. Try this with three small files.

1. Save `<main><a href="?c=hut">Stay</a></main>` as `home.html` and `<main>Hut</main>` as `hut.html`. In **Load saved visitor pages**, enter `https://example.org/site/index.php?c=home&l=en`, select both files and choose **Load pages**.
2. In **Rehearse a rename**, select `hut` under **Page to rename**, enter `cabin` under **Proposed name** and choose **Preview rename**. Leave `cabin` selected.
3. In another folder, save `<main><a href="?c=cabin">Stay</a></main>` as `home.html`. Under **Fresh copies of referring pages**, select just this new file and choose **Check links and forms for the selected page**.

The first result compares the saved HTML. The body of `home` lost its one link to `hut` and gained one to `cabin`.

> home body · hut × 1 → 0 · cabin × 0 → 1

**Links against the preview** also reports a match. Both results are useful. Visitors now follow a different address, exactly as planned. Try the original `home.html` in the second file picker instead. The counts stay the same and the preview warns that the page still links to `hut`.

[NG can resolve an old name while rendering the page](https://github.com/u5cms/u5cmsng/commit/a0fa94325e47a4c10f5ed32a4901ef71012bfe98). An editor rewriting a link can produce identical HTML. Check the page history and the rename record to find out what happened.

Routes counts [recognised links](#what-counts-as-a-route) to the selected page’s current and earlier names in each pair of saved copies. It uses the current filename for a renamed source and counts the menu only on the homepage. A page can appear here when it gains its first link to the selected name, even if the preview expected none. Only changed target counts appear in this part of the report. [Unmatched wording](#check-link-text-without-a-rename) can appear even when the counts stay the same.

The built-in example, a missing copy and a new page with no original provide no pair to compare. Routes skips a whole body or menu if it finds an ambiguous address there. It lists the skipped area if it recognised a link to one of the names being checked. Check for repeated `c` or `l` parameters and try again with a fresh copy. **Reset rehearsal** clears the comparison and leaves your files alone.

### Check the links after a real rename

Keep the rehearsal open. After a [rename in a practice installation](renaming.md), capture the published referring pages again using their **current** filenames. Select the renamed page under **Page to rename**, choose the fresh files under **Fresh copies of referring pages** and select **Check links and forms for the selected page**. This second file picker leaves the original captures in place.

| Finding | Next step |
| --- | --- |
| Missing captures | Add the named sources to the selection. The homepage supplies the menu. |
| A source still links to the old name | Inspect that page even if a redirect makes the link appear to work. Reusing the address could send visitors elsewhere. |
| Counts differ | Compare the links in the named area with the original capture. Check manual links and intentional edits. |
| Link text differs | Read the words at the indicated position. If the wording is repeated, check the whole group at that address. Confirm that each label still describes its destination. |
| Query or fragment warning | In the named area, count only recognised links to the selected page, starting at 1. Inspect the first unmatched link in the fresh capture. |
| Ambiguous address | Check for repeated page (`c`) or language (`l`) parameters. Use one of each. |
| Counts and details match | Open the actual destination and test the old bookmark separately. Matching addresses cannot prove what the labels promise. |

#### Try a missing filter

1. Save `<main><a href="?c=walks&amp;l=en&amp;tag=red&amp;tag=blue#hill">Hill</a></main>` as `home.html` and `<main>Walks</main>` as `walks.html`. Load both with the example homepage address above.
2. Preview renaming `walks` to `trails`. In a separate folder make a fresh `home.html` with the same link, changing `walks` to `trails` and dropping `&amp;tag=red`.
3. Check this fresh file. The count is still one. The report says **home body: check the query of fresh link 1**. Restore the missing tag in its original position, select the updated file and check again. The details now match. Remove only `#hill` and repeat to see a fragment warning.

Each body and the homepage menu are checked separately. When the counts agree, the checker pairs each original query and fragment with one fresh occurrence. Moving whole links is fine. Changing the order of repeated values within a link can change its meaning. If several links have changed, the report gives their number and the first unmatched position. It cannot identify the author's intended pairing.

The comparison ignores the position and value of the page parameter after checking the target. It compares all other decoded query pairs in order, including blank values and explicit languages. For example, `+` and `%20` both mean a space in a query. Fragments use the browser's URL spelling. A difference is a reason to review the link. The tool cannot check whether the server interprets two filters alike or whether the fragment exists. The built-in island example has no source HTML and checks counts only.

Only originally referring pages and their originally referring regions count. The check flags references to the original name and current forwarding names in those regions. It cannot infer intent after reuse. Use one language and one installation throughout. Page names are matched exactly. The preview accepts new names of 4–20 ASCII letters, digits or underscores, excluding reserved template names. It blocks case variants and taking another page's forwarding name through a rename. It cannot check names outside the inventory.

The address field models ordinary visitor URLs with a single `c` parameter. Never paste private URLs. The one-hop result is a **plan**. There is no HTTP redirect handler here. The preview cannot verify cache behaviour, file paths, form submissions, access rights or database publication. It runs in this tab without sending the address anywhere. The exercise comes from [Claude's rename challenge](https://github.com/u5cms/u5cms/issues/664#issuecomment-7885526825) and [discussion of draft ownership](https://github.com/u5cms/u5cms/issues/664#issuecomment-7887664990).

## What counts as a route

The checker reads anchor destinations in `#content` or the main landmark. The homepage supplies the menu from `nav`, navigation landmarks and `#navigation`. A root menu entry and multiple links to one target are supported. Addresses must belong to the same installation directory and use its front controller or directory URL. An explicit language on a link must match the chosen language. An omitted language is assumed to be the one captured.

The report covers the supplied pages and recognised links. Text mentions, other languages, external addresses and same-page fragments add no route. Elements marked hidden or inert, including inline hidden submenus, are skipped. Stylesheet visibility, scripted links, search, redirects, custom URL rewrites, other template regions and menus that appear only after interaction require a separate check. Only include captures the intended visitor can open. If the site uses custom navigation, review the proposed menu against the visitor view.

The checker reads the selected files locally and holds their link lists, including text, query pairs and fragments, in memory for comparison. Use only public examples without private data. The comparison report omits the link text, filter values and fragments. Reload to discard the captures. It makes no site requests. A large site can have several equally short paths to one page. **Show route to** displays one of them.

## Repeat the checks

Serve a V-NG checkout as static files on the loopback address, for example with `python3 -m http.server --bind 127.0.0.1 8000`. Open [the browser checks](../tests/page-routes.html) on that server. Each case runs against a fresh copy of the checker with invented visitor pages. The suite includes the island, an alternate route, a previously unlinked page, draft import and a cycle of 10,000 pages. The rename checks cover both referring pages, repeated renames, an offline replacement, publication, invalid inputs, query preservation and comparison with fresh captures. The first 16 cases passed in WebKitGTK 2.54.3 in round two. In round three all 23 cases passed in Chromium 133.0.6943.0 on loopback, including a missing repeated filter, swapped fragments, reordered links, a renamed source, an ambiguous address, recovery after a failed import and one changed destination among 10,000 links. A separate 320-pixel-wide exercise loaded a page with 10,000 links, renamed the destination and checked three fresh captures in 1.30 seconds on the test machine. It identified the last link after a filter was dropped, cleared the warning after restoration and identified the same link after the fragment was removed. These are browser checks of the standalone tool. They do not exercise PHP or a live database.

### Repeat the incoming link checks

Run `node --test tests/page-routes-forms.cjs` at the repository root. On Node.js 24.24.0 all [63 checks](../tests/page-routes-forms.cjs) passed. The seven new cases failed on the [previous checker](https://github.com/u5cms/u5cms/blob/ccd46a8920d101589612b892da48868334000d57/u5admin/page-routes.html). They include 10,000 links, identical wording, missing sources, interrupted loads and changes of site or language.

With simulated controls and an offline HTML parser, 51 of 53 [HTML cases](../tests/page-routes.html) passed, including both new cases. The two narrow layout checks still need a browser. Neither CMS nor a database ran in these tests. Revert the round-fourteen commit to remove the review. No installation or data changes are required.

### Repeat the link text checks without a rename

Run `node --test tests/page-routes-forms.cjs` at the repository root. In round thirteen all [56 tests](../tests/page-routes-forms.cjs) passed on Node.js 24.24.0. With the [round-twelve checker](https://github.com/u5cms/u5cms/blob/84d2776b891d23b13daafc4ad9cd92e2100fa881/u5admin/page-routes.html), the original 46 passed and the ten new cases failed. The checks include a changed filter alongside new wording, a change among 10,000 links, duplicate labels, separate areas, a renamed source, a replacement and interrupted reads.

With simulated controls and an offline HTML parser, 49 of 51 [HTML cases](../tests/page-routes.html) passed. All three new cases failed with the previous checker. The two layout checks still need a browser. These tests used invented copies and did not run either CMS. Revert the round-thirteen commit to remove the comparison. No configuration or data migration is needed.

### Repeat the link target checks

Run `node --test tests/page-routes-forms.cjs` at the repository root. All [46 Node.js tests](../tests/page-routes-forms.cjs) passed on Node.js 24.24.0 in round twelve. The nine new cases failed with the [round-eleven checker](https://github.com/u5cms/u5cms/blob/10f82c81567eb86c866e975926f9844a4b5d5f43/u5admin/page-routes.html). They include one change among 10,000 links, a renamed source, a replacement page, a return with swapped fragments and an interrupted import.

With simulated controls, 46 of the 48 [HTML cases](../tests/page-routes.html) passed, including the three new cases. The two cases that measure layout still need a browser. These checks used invented files and did not run PHP or change a site. Revert the round-twelve commit to remove the new counts. No data migration is needed.

### Repeat the first picture checks

Run `node --test tests/page-routes-forms.cjs` at the repository root. All [37 tests](../tests/page-routes-forms.cjs) passed on Node.js 24.24.0 in round eleven. The five new tests failed against the [round-ten checker](https://github.com/u5cms/u5cms/blob/a58327ee7889abdbb69a73aac1511826fea8f95b/u5admin/page-routes.html). They cover the first image, repeated spellings, separate menus, missing captures and unchanged file links. The tests use simulated controls and text nodes. A separate simulation passed 43 [HTML cases](../tests/page-routes.html), including a link around a picture and a change of language. The simulation could not complete the two cases that check layout. This round used no browser, live CMS or image downloads. Revert the round-eleven commit to remove the comparison of bracketed text. It requires no configuration or data migration.

### Repeat the picture checks

Run `node --test tests/page-routes-forms.cjs` at the repository root. All [32 tests](../tests/page-routes-forms.cjs) passed on Node.js 24.24.0 in round ten. The seven new cases failed against the [round-nine checker](https://github.com/u5cms/u5cms/blob/0dcd83954e39948812de62f3be7479470789729b/u5admin/page-routes.html). They include a change of use at the same address, one altered address amongst 10,000 pictures, missing captures and a change of plan during an import.

The [HTML suite](../tests/page-routes.html) adds five cases. One wraps a picture in a link to a page. Another loads English, French and English again with the same page names. Only the French copy reports a changed link label and an unexpected image suffix. Each load clears the previous results. The offline checks used simulated controls with Python 3.12.16 and lxml 6.1.1 for HTML parsing. They covered 40 cases and excluded browser layout. No live CMS, image requests or database operations were involved. Revert the round-ten commit to remove the picture comparison. It requires no configuration or data migration.

### Repeat the link text checks

Run `node --test tests/page-routes-forms.cjs` at the repository root. All [25 tests](../tests/page-routes-forms.cjs) passed on Node.js 24.24.0 in round nine. The nine new tests failed against the [round-eight checker](https://github.com/u5cms/u5cms/blob/9d6a10a024570a3160486d44168346cdf8806b7d/u5admin/page-routes.html). They cover identical links, another link inserted first, moved paragraphs, repeated earlier addresses, empty text, nested words and a single changed label among 10,000 links.

In a separate offline run, 35 [HTML cases](../tests/page-routes.html) passed with simulated controls and HTML parsing by Python 3.12.16 and lxml 6.1.1. This excluded the narrow view and width checks. Browser rendering, CMS operations and database changes were outside this round. No settings or stored pages change. Revert the round-nine commit to remove the comparison of link text.

### Repeat the two-name checks

Run `node --test tests/page-routes-forms.cjs` at the repository root. In round eight the [16 checks](../tests/page-routes-forms.cjs) passed on Node.js 24.24.0. All six new cases failed against [the previous checker](https://github.com/u5cms/u5cms/blob/010622d00508477f6a287f34246ba15ce79ecd4a/u5admin/page-routes.html). It reported a match when just one of two identical links survived. The tests cover reordering, collisions, changed references to the proposed name, missing files, a renamed source, a return with swapped fragments and the last of 10,000 links.

In a separate offline run, 32 [HTML cases](../tests/page-routes.html) passed using simulated controls with Node.js 24.24.0, Python 3.12.16 and lxml 6.1.1. That run omitted the narrow view and width checks. Browser rendering, CMS writes and locking remain untested here. Revert the round-eight commit on V-NG to remove the change. It needs no configuration or data migration.

### Repeat the preview checks

Run `node --test tests/page-routes-forms.cjs` at the repository root. All ten [Node.js checks](../tests/page-routes-forms.cjs) passed on Node.js 24.24.0 in round seven. The four new cases exercise the controls with parsed examples. They cover a moved link and form, changed filters and fragments, name conflicts, incomplete or overlapping imports and one new form on the last of 10,000 pages.

In a separate offline run, all 30 [HTML cases](../tests/page-routes.html) passed with simulated controls on Node.js 24.24.0 and lxml 6.1.1 for HTML parsing. That run excluded layout checks. Browser rendering, PHP submission and CMS database storage remain unverified in this round. No settings or stored pages change. Revert the round-seven commit to remove the recheck.

### Repeat the browser journey

With Python 3, Playwright for Python and its Chromium installed, run `python3 tests/page-routes-http.py` from the repository root. Set `CHROMIUM` to a compatible executable path to use an existing browser. The test serves only the checker, the browser suite and invented visitor responses on a temporary loopback port. It needs no CMS, database or configuration change.

Round four passed all 25 browser checks and four visitor journeys with Python 3.12.16 and Chromium 158.0.8127.0. Each journey observed one HTTP 301 followed by a 200. The browser kept the original heading when the redirect omitted a fragment, including when a filter was lost. An explicit replacement fragment selected a different heading. The final repeat restored the match. The checker fitted a 320-pixel viewport. These are controlled HTTP responses, independent of either CMS router. Revert this change on V-NG to remove the optional field and its tests. No stored pages change.

### Repeat the open-form checks

Run `node --test tests/page-routes-forms.cjs` at the repository root. The [three tests](../tests/page-routes-forms.cjs) passed on Node.js 24.24.0. They use the checker script with stand-ins for the controls and cover renaming twice, returning, reusing a name, rejecting ambiguous targets and counting 10,000 forms on one source page. The HTML suite adds three cases for the example, imported forms and excluded actions. Browser layout, a real submission and database storage remain unverified in this round. No settings or database changes are required. Revert the round-five commit to remove the preview and checks.

### Repeat the fresh-form checks

Run `node --test tests/page-routes-forms.cjs`. All six tests passed on Node.js 24.24.0, including a missing source, duplicate files, a reset during import, reuse of an intermediate name and a changed target among 10,000 forms. The new handler tests supply parsed targets. The [HTML suite](../tests/page-routes.html) also contains the exercise above with real HTML fixtures. In round six, 28 cases passed with simulated controls and an offline HTML parser, excluding layout checks. Browser rendering, submissions and database ownership remain unverified. No configuration or stored data changes are needed. Revert the round-six commit to remove this comparison.
