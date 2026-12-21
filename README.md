# Flagship SEO

Flagship SEO helps WordPress site owners manage search results, social previews, sitemaps, redirects and image descriptions. The dashboard highlights issues and explains how to fix them.

**Requirements** WordPress 6.5 or later and PHP 8.1 or later.

## Installation

1. Download the plugin ZIP. If you use GitHub's **Download ZIP**, extract it and rename the extracted directory to `flagship-seo`. Compress that directory as `flagship-seo.zip` so the plugin keeps the same folder name across updates.
2. In WordPress, open **Plugins → Add New Plugin → Upload Plugin**. Select the ZIP and choose **Install Now**.
3. Activate Flagship SEO and open **Flagship SEO → Dashboard**.

For a manual installation, place this repository's plugin files in `wp-content/plugins/flagship-seo/`.

On first activation, the plugin reads your WordPress site name, short description, icon and whether several writers have published posts. It uses your live WordPress details and keeps the original values to suggest missing information later. One dismissible notice lists the features turned on for you. Turn off any you do not need. Reactivation respects your choices.

In Simple view, **Dashboard** shows the latest health score when a check has finished, up to three priorities and your ten latest changes. Choose **Fix it** to review the exact proposal before confirming. **Review** takes you to a setting or page that needs your judgment. Turning on page lists never changes your site privacy. A more specific page move can be removed only when the general rule already sends those visitors to the same place in the same way.

Picture suggestions come from recent page checks. Check the wording against the picture before you confirm. Only missing descriptions on recognized local media can be filled. Blank descriptions saved for decorative pictures are protected. A library change cannot rewrite a description embedded in page content. Run another check after editing the page.

**Dashboard > Activity** records changes to saved settings and content. Cleanup and automatic picture display choices are recorded when applied, without a separate entry for each visitor. Undo checks for later edits first. Imports and settings groups with more than 2 MB of previous data have a history entry without an undo copy. For bulk pictures, undo starts a background job. See picture history for progress.

The Settings menu shortcut and old bookmarks still work. A new installation uses the recommended settings immediately. The first visit opens the dashboard. Setup is optional under **Tools > Setup wizard**. Choose **Advanced** in the header and press **Change view** for more controls. Your view and notice dismissals apply only to your account on this site. Resetting a field changes its value in the form. Save the form to keep it.

| Screen | Where to look |
| --- | --- |
| Dashboard | Health, checklist and the last 500 activity entries. Undo appears for changes with a registered handler. |
| Content | Editor overview and image settings. |
| Appearance | Search appearance, sharing, site identity and advanced title templates. |
| Technical | Page lists, page moves and recommended cleanup. |
| Links | Link totals, missing pages and saved moves. |
| Tools | Modules and setup wizard. Advanced also shows diagnostics, who can change settings, the uninstall preference under Modules, and copying settings to another site. |

Export saves JSON on your device. Import replaces matching settings including redirect rules. Use a trusted backup from the same settings schema and check media IDs on the destination site. Health preferences, the uninstall choice, account preferences, activity and post data stay on the site.

Use **Tools > Modules** to enable or disable site details for search engines, SEO metadata, the SEO editor, Search Appearance, Social, Sitemaps, Redirects, Cleanup, Image SEO, Content analysis, Health, and conflict warnings. All twelve modules are enabled by default. Recommended cleanup starts on for new sites. **Diagnostics** shows the active plugins detected for the current site. Checks cover Yoast SEO, Rank Math, All in One SEO, SEOPress, Slim SEO, and The SEO Framework under their standard plugin paths, including network activations. On multisite, settings are saved per site. Enable **Delete data on uninstall** for each site whose Flagship SEO settings and metadata should be removed when you delete the plugin.

Uninstall always clears scheduled plugin jobs. With data deletion enabled it also removes database-backed rendered HTML transients, their timeouts and tracked external-cache entries. Older untracked external-cache entries expire on their original schedule, at most one day after creation.

## Moving from another SEO plugin

In Tools, preview titles, descriptions, social settings, search phrases, page moves and templates from Yoast SEO, Rank Math, AIOSEO or SEOPress. Existing values are kept unless you choose to replace them. Review the report before switching off the old plugin. You can undo the last source import, including a stopped import.

Advanced view adds CSV downloads and uploads. Upload at most 500 rows and 1 MiB per file. Rows with existing settings are skipped by default. If you allow replacement, blank cells clear values. Save a download first because CSV changes cannot be undone here.

## Tell search engines who you are

Under **Appearance > Tell search engines who you are**, edit your site name and short description. These are the same WordPress settings used by the optional wizard. Your theme may also display them. They stay in WordPress if Flagship SEO is deleted.

The site details module uses those public values and the home address to describe a WebSite on your public home page. It skips private or protected home pages, previews, later pages, sites discouraging search engines, detected conflicting providers and pages with existing JSON-LD visible in the shared head buffer. It never guesses a business or personal identity.

## Health and optional setup

Open **Tools > Setup wizard** to resume or rerun setup. **Do it for me** uses activation defaults and keeps previous choices. It asks about your site and, when needed, search visibility. **Walk me through it** explains all ten steps. Next saves your answers. Back and Skip leave saved choices unchanged. Use recommended saves the suggested choices for that step. Progress belongs to each administrator. Saved settings apply to everyone.

Only a separate confirmation changes the WordPress request to discourage search engines. Refresh the page after background checks finish. Without JavaScript, enter picture numbers from the Media Library. The logo describes your site to search engines and does not change your theme.

Health schedules a first scan on an administrator visit and a recurring weekly WP-Cron event. **Run site checks** queues a manual scan. The dashboard shows the last complete result while work is pending. Use **Refresh results** if WP-Cron finishes after polling ends. Disabling Health cancels scheduled checks and keeps the previous report. Re-enable it under Modules.

The score is the rounded percentage of eight technical checks that passed. Unverified checks earn no points. These checks cover search visibility, title and tagline, HTTPS configuration for both site addresses, homepage reachability, duplicate singleton tags, homepage canonical alignment, the core sitemap index and robots.txt. A failed homepage request leaves the duplicate and canonical checks unverified. Duplicate tags are identified from the rendered head. The report cannot identify which theme or plugin emitted each tag.

Local requests never follow redirects. HTTPS checks compare the configured schemes and canonical URL, without performing a certificate audit. The sitemap check validates the index. Open Sitemaps to check individual sitemap documents. The robots.txt check samples the homepage, sitemap, uploads path and up to five recent public posts and five pages. It checks general, Googlebot and Bingbot rules including wildcards and allow exceptions. A missing robots.txt (404 or 410) imposes no restrictions.

The checklist orders critical fixes first and links to the relevant WordPress controls, plugin settings or robots file. Automatic checks reflect the latest scan. Mark manual reviews complete and choose **Save progress and email preference** to persist them in the shared option. Content warnings are summarized separately from saved analysis reports in batches of 25. The totals exclude ignored checks, pending reports and nonpublic or password-protected content. Unavailable reports are counted separately. Each warning includes links to up to three editable examples.

Weekly email is disabled by default. Opting in sends the score, outstanding technical tasks and content warning totals to the WordPress administration email address through wp_mail after a weekly scan finishes. Manual scans never initiate email. Delivery depends on the site's mail configuration.

## SEO metadata

The Meta and Social modules inspect markup printed during the first `wp_head` call. An existing description or canonical suppresses only the corresponding output. Tags outside the hook or printed after inspection cannot be detected.

Search Appearance and Sitemaps continue to honor stored indexing restrictions when the Meta module is disabled. Stricter existing preview limits are preserved. The output toolbar inspects tags visible during `wp_head`.

In Advanced, use **Appearance > Search titles** to set title templates for the homepage, search results, 404 page, archives, and public content types. A post or term title override takes priority. `%page%` expands on later pages, and `%cf_{key}%` reads the named public scalar custom field. Missing variables are removed along with separators they leave empty.

Edit overrides through the existing post and term REST endpoints using the `meta` object in edit context. The keys are `_mrqseo_title`, `_mrqseo_description`, `_mrqseo_canonical`, `_mrqseo_noindex`, and `_mrqseo_nofollow`. An empty text value clears an override. Canonical overrides accept absolute HTTP(S) URLs. Custom post types need WordPress's `custom-fields` support for registered post meta to appear in REST.

Descriptions use a manual override, a saved excerpt, or a snippet generated by a one-post WP-Cron job after save. To process existing content without resaving it, use **Flagship SEO → Tools → Diagnostics → Update descriptions** with SEO metadata enabled. The front end reads the cached value. Administrators can use **SEO output** in the front-end toolbar to inspect the values emitted in the head. When a supported SEO plugin is active, Flagship SEO leaves front-end SEO output to that plugin.

### Description regeneration

Only an administrator with `manage_options` can start, resume or cancel a run. The tool processes published, unprotected posts, pages and viewable public custom types, excluding attachments. Each WP-Cron event handles up to five posts and stops starting new posts after eight seconds. The job uses an ID cursor stored separately from plugin settings. Manual descriptions are skipped and saved excerpts take precedence. If a source is unavailable, the job preserves the previous cached value and reports it as unavailable.

Diagnostics refreshes active counts every ten seconds. A three-minute WP-Cron recovery check can replace a missing description event. The `mrqseo_description_batch_size` filter accepts one to five posts per batch. If an event is missing, **Resume regeneration** requeues work from the last completed batch. Canceling leaves completed descriptions intact. Sites with automatic WP-Cron disabled need an external cron runner.

## Editing a page

The Flagship SEO panel shows computer and phone previews. Leave the title or description blank to use the suggested text. Enter one topic phrase per line. The first phrase is the main one unless you choose another in Advanced. Simple keeps your saved choice while it stays on the list. Hiding a page from search engines does not restrict access to the page.

The length labels are writing guides. A title up to 60 characters or a description up to 155 receives **Good length**. Longer text shows **A bit long**, then **Too long** above 69 or 179 characters respectively. Blank previews have no length label. Search engines choose how much text actually appears.

Switch to Advanced for preferred addresses, link instructions, priority, individual preview limits and custom sharing text. Editors can change their view under **Users > Profile > Flagship SEO view**. Save work before reloading the editor. Saving in Simple keeps hidden Advanced choices.

## Search appearance

Open **Flagship SEO → Appearance → Search previews** and choose **Show everything**, **Show shorter previews** or **Show no previews**. Short previews allow 100 characters, five seconds of video and a small picture. These choices keep the separate image search setting and per-page overrides. Use Advanced for individual limits and page visibility. Override snippet settings on the post or term edit screen. The default image preview is large and search results use noindex by default. Select other routes and individual taxonomies to apply noindex to them. Author archives can stay available, use noindex, or redirect permanently to the homepage. When author archives are left available, Flagship SEO applies noindex to single-author archives. The plugin primes WordPress’s author cache in the background. If the cache is empty, the archive and sitemap both use WordPress’s cached `is_multi_author()` check immediately.

`nosnippet` and `max-snippet` also limit regular search snippets. Google documents both as controls for content shown in AI Overviews and AI Mode. [Google Search Central](https://developers.google.com/search/docs/crawling-indexing/robots-meta-tag)

## Social sharing

Open **Flagship SEO → Appearance → Sharing** to choose the default sharing image. In Advanced, choose the picture size on X. The post editor's social panel lets you override the title, description, and sharing image and preview your changes. Images fall back from the post override to the featured image, the first image in rendered content, and then the site default. WP-Cron extracts and caches content images. The social preview uses the SEO title template and follows unsaved title and description edits until you enter a separate social override. If no description is available, it shows the site tagline. A failed content read retries after six minutes. If the retry fails, the next request that needs the content image after an hour queues a new check. A confirmed image-free result stays cached until the post changes. Flagship SEO includes image dimensions when they are available from the Media Library or the rendered image markup.

## Image SEO

Replacement history stays on this site until an administrator removes it or opts into data deletion at uninstall. Removing a preview or completed run keeps the current pictures and permanently removes the undo history for that run. If saving progress fails, open the run and resume it to check the interrupted field before continuing.

Open **Flagship SEO > Content > Picture descriptions** to choose automatic descriptions. Advanced also offers titles, captions and wording patterns. All three start off. Each template accepts a cleaned filename (%filename%), the current post title (%title%), site name (%sitename%) and first category (%category%). The Media editor uses the readable parent post for context and falls back to the attachment title. Review generated text for accessibility.

Rendering only affects images missing alt. Explicit alt values, including empty attributes and saved empty alt metadata, take precedence. WordPress supplies an empty default even when a caller omits alt. The module checks the original call before WordPress merges defaults, retaining only an omission flag. Existing title attributes and figure captions are preserved. A standalone caption appears after the image, link or picture. A single-image figure can receive a figcaption. The module leaves stored post HTML and attachment metadata untouched during rendering.

Use **Media > Library** in list view for the **Description status** column and **Only pictures missing descriptions** filter. Missing means the alt metadata key is absent. Saving an empty value explicitly marks an image decorative. In **Media > Picture descriptions**, review up to 20 images per page. **Use suggestion** fills the input. **Save** updates that image after permission and revision checks. Existing alt attributes in post content remain unchanged.

Administrators using Advanced can open **Replace words or undo changes**, select alt, title or caption, and request a dry run. Matching is literal and case-sensitive. The editor accepts plain text, trims surrounding whitespace and skips fields containing a less-than sign or exceeding 16 KiB before or after replacement. An empty replacement removes matches. Preview all pages before applying. Each run retains before and after values in non-autoloaded database options. The log supports undo for completed runs. Both operations skip changed or inaccessible fields. Undo covers replacements only. Inline saves are individual edits.

WP-Cron scans, applies and undoes in batches of up to 20 images. Refresh status to see progress. Resume a paused job from its log after re-enabling the module. Deleting the plugin with data removal enabled clears journals and settings. Saved WordPress media edits remain.

## Cleanup

Open **Flagship SEO → Technical → Page cleanup** to switch recommended cleanup on or off. It hides the WordPress version and short-link tags and headers. Advanced lets you adjust those choices separately. The master switch leaves all other choices alone. The Modules tab pauses all cleanup without losing the saved values. Updating from schema 6 preserves existing settings. The Settings API processes the form with its group nonce and `manage_options` capability. Cleanup creates no separate tables, files or jobs.

### URLs and search

- Remove `replytocom` with a permanent redirect while keeping the other query parameters. Test threaded replies with JavaScript disabled before enabling.
- Redirect public attachment pages to a public parent or directly to the file. Parent mode uses the file for unattached media. The module skips protected content, disallowed redirect hosts and known redirect sources as destinations. WordPress may already redirect attachments on sites with attachment pages disabled.
- Disable comment feed discovery and return HTTP 410 on comment feeds. Ordinary post feeds remain available.
- Return HTTP 410 Gone for matching site searches. Each line matches a case-insensitive substring. An asterisk separates ordered literal fragments. For example, `buy*casino` matches “buy online casino”. Other punctuation is literal. Wildcard-only lines are ignored. Use narrow terms to avoid blocking genuine searches. Entries are limited to 200 lines and 200 characters per line. Unicode case folding requires mbstring.
- Automatic cleanup redirects apply to public GET and HEAD requests after manual rules. They use 301, which clients may cache. Disabling a redirect cannot clear a visitor’s cache.

### Metadata and syndication

Individually disable core generator tags, shortlink discovery in HTML and HTTP headers, RSD, the legacy wlwmanifest callback, or front-end emoji scripts and fallback styles. Some WordPress installations omit these links already.

RSS attribution appends a plain-text template to post feeds, including excerpt mode. Use `%post_link%` for the linked post title and `%site_name%` for the site name. The default template includes both. The maximum template length is 500 characters. Markup is stripped and dynamic values are escaped. This adds credit when an item is copied but cannot prevent scraping.

### External links

The link controls run through `the_content` using WP_HTML_Tag_Processor. The new-tab option sets target to _blank, removes conflicting opener and adds noopener. Enable nofollow, sponsored and ugc independently with separate lists of up to 200 bare domains each. List entries include subdomains. Enter shop.example.org without a protocol or path. Use ASCII or punycode domains. Overlapping lists combine and existing relationship tokens are retained without duplicates.

Only absolute HTTP(S) and protocol-relative anchors are eligible. Both site and installation hosts, their subdomains and www aliases are treated as internal. Relative references, fragment links, non-web schemes and ambiguous addresses are left alone. No link destination is fetched.

Full-page filtering is optional. It applies the same link rules to buffered front-end HTML, including navigation and footer links outside the content filter. Reprocessing is idempotent. Streaming, downloads, encoded responses and non-HTML output are skipped. Test compatibility with caching and compression because buffering requires memory proportional to the page size.

## Redirects

Use **Links > Missing pages** to repair a broken address you know about. This creates a rule in the same list of moves. There is no visitor history. A new move starts as temporary (302) so you can test it. Advanced offers 307 and 308 as well. Existing rules keep their saved codes in either view.

Open **Flagship SEO → Links → Page moves**. Filter saved rules by source, destination and response code, 20 per page. The module starts with no rules. Enter a source such as `/old-page/` and a destination such as `/new-page/`. Use paths relative to the public site home, including on subdirectory installations, or paste a URL beginning with the displayed home URL. Only same-site moves are supported. Choose 301 or 308 for a permanent move, 302 or 307 for a temporary move, or 410 Gone to remove a page without a destination. Test moves with a temporary code first because permanent redirects may be cached by browsers.

Expand a saved rule to edit, pause or delete it. Paused rules stay saved and have no effect. Disabling the module pauses all rules. The Settings API checks the administrator capability and nonce. Rules are stored in the existing site option under schema version 9. Changes invalidate both sitemap caches.

Only public GET and HEAD requests that reach WordPress are eligible. Matching is case-sensitive and ignores a trailing slash. Exact query rules such as `/?p=42` take priority over path rules. Query order matters and request parameters are never appended to the destination. To include a parameter, put it in the destination explicitly. The bare homepage, WordPress service paths, previews, feeds, REST and admin requests are excluded. The editor rejects duplicate sources, loops and chains between active rules. Redirects configured by the server, themes or other plugins are outside this check.

Flagship SEO logs no visitors or redirect hits. It issues redirects through WordPress without writing server configuration files. Existing XML and HTML sitemaps omit active redirect sources and removed pages. WordPress’s default canonical redirects still apply to unmatched URLs.

## Sitemaps

Open **Flagship SEO → Technical → Page lists for search engines** to review the list. In Advanced, select public post types, taxonomies and author archives. Enter one absolute URL per line to exclude it. A trailing slash or fragment is ignored. Query strings are preserved for sites using plain permalinks. Save before checking the index.

The module uses the built-in WordPress XML providers, their post modification dates for `lastmod`, and core's robots.txt handling. It adds no image entries. Password-protected posts and Flagship SEO noindex posts and terms are excluded from provider queries. Search Appearance can also exclude entire taxonomies and single-author, redirected or noindex author archives. Core retains control of site-wide sitemap availability.

The plugin resolves up to 25 saved post permalinks per request and verifies the canonical permalink before excluding the corresponding IDs from core queries. All remaining URLs are checked against the final entries. The native sitemap index extension checks potentially empty pages in batches of about 100 rows. Large checks continue through WP-Cron. Pages remain listed until confirmed empty. Exclusions apply even during verification.

The Redirects module uses both sitemap exclusion filters. Other modules can append known IDs through `mrqseo_sitemap_excluded_ids`. Its arguments are the existing ID array, the provider name (`posts`, `taxonomies`, or `users`) and the native query arguments. For URL-only rules, filter `mrqseo_sitemap_is_redirected` with the current boolean and the absolute URL. Fire `mrqseo_sitemap_changed` when redirect rules change to invalidate both sitemap caches.

Directories paginate after ten batches of up to 100 entries. Add `[mrqseo_sitemap]` to a page for a grouped HTML directory. The first visit queues WP-Cron and displays a preparation message. The job reads one group page of up to 100 items per run and stores each batch separately. Missing or stale batches trigger a rebuild. The result is cached for a day and invalidated on content, noindex or settings changes. The site needs working WP-Cron.

**Check the list** fetches the local index and follows its local WordPress sitemap paths one file per authenticated AJAX request. Each tab has an independent check. The report lists the first 20 errors and counts all failures. Keep the tab open until the remaining count reaches zero. The report counts URL entries in successfully parsed child files and reports HTTP and XML errors. Redirects are disabled, responses are limited to 8 MiB per file and XML parsing requires SimpleXML.

## SEO editor

The **Flagship SEO** metabox works on public post types in both the block and classic editors. The same fields appear on full term edit screens. Enter a manual title, description, or canonical URL to override its generated value. Desktop and mobile previews use the generated placeholders as defaults and update as you type. The length labels are writing guides.

Under **Main topic words**, enter up to ten phrases, one per line. In Advanced, use **Most important phrase** to choose which one to check. If you enter a new phrase there, saving adds it to the list. If you remove the selected phrase in Simple, the first remaining phrase takes its place. The editor warns you if another public post or a post you can edit uses the same main phrase.

Daily background maintenance removes up to 25 unused keyphrase hashes per batch, including old entries. It keeps hashes linked to drafts or other unpublished posts.

Content analysis renders the saved post report in `#mrqseo-editor-analysis` through the `mrqseo_editor_analysis` action, which receives the authorized `WP_Post` or `WP_Term`. The editor assets in `assets/` are loaded directly by WordPress.

## Content analysis

The summary counts warnings you have not ignored. Expand a group to see the finding, why it matters and what to do. Suggestions and skipped checks do not count as warnings. If an older saved report lacks measurements, run **Analyze now** for the current details. The site dashboard and weekly email use the same site check explanations.

Enable **Page checks** and **Search preview in the editor** under Modules. Open the Flagship SEO post metabox in the classic or block editor. Save your changes first. Each save queues one WP-Cron job per post, including changes signaled by the shared rendered content service. **Analyze now** asks for a fresh background read. The panel polls for a short time. Use **Refresh results** after a delayed cron run. The controls use a post-specific nonce and check the current user's editing permission.

Published posts use Content_Source, including its same-site rendered permalink cache and filtered fallback. A saved draft or pending post can use filtered content when the editor who queued it still has permission. Drafts never trigger a public request. A filtered fragment may omit theme elements like the H1. Empty, private, password-protected and unavailable pages show **Content unavailable** with no findings. A newer save supersedes an in-flight report.

The panel stores observations, severity, stable check IDs and fix hints per post. **Ignore** moves a check to **Ignored on this post**. **Restore** re-enables it. These choices survive another analysis. The module never rewrites content. Saved reports reflect the last completed snapshot. Reanalyze after changing a template, site language or related posts.

- SEO checks cover title and description lengths, whole primary keyphrase matches in six locations, density and repetition, H1 and heading order, missing alt attributes, internal and external link counts, HTTP resources on HTTPS pages, short content, featured width and duplicate metadata. Empty alt attributes are respected. The suggested ranges of 30 to 60 title characters, 120 to 160 description characters and 300 words are editorial heuristics. Repetition is flagged at four or more matches and over three matches per hundred words.
- English readability estimates cover Flesch reading ease, average sentence length, long paragraphs, possible passive constructions, transition phrases, repeated starts, fillers and section length. The page language takes precedence over the site locale. Other languages receive a skip note. Profiles live in data/language-profiles.php.
- Structure hints, not ranking factors, look for a concise opening answer, question headings, lists or tables, visible author and date markup, and citations or external links. These signals cannot verify meaning, source quality or visual layout.

A private taxonomy indexes hashes of published titles and descriptions. Existing posts are seeded from saved metadata in batches of 20 after an administrator visits the dashboard. This job makes no permalink requests. A full analysis replaces the estimated metadata with rendered values, respecting manual overrides. A duplicate check reflects the index at analysis time, so results may be incomplete during initial indexing. The module switch uses the existing settings schema. Opt-in uninstall removes analysis reports, ignored checks, queue state and the private index.

## Blocks

Flagship SEO adds nine blocks to the WordPress block editor. Find them under the Flagship SEO group or search for their names:

- **Quick Answer** gives visitors a short direct answer near the top of a page.
- **Key Facts** lists the main points in one short list.
- **Questions and Answers** shows common questions with answers that open and close.
- **Sources** lists links to where the information came from.
- **Reviewed Date** shows a date you choose by hand. It is never filled in automatically.
- **Table of Contents** builds a clickable list from the headings on the page.
- **Hide From Previews** wraps other blocks so search results may show a shorter preview without those words. It adds the data-nosnippet attribute.
- **Breadcrumbs** shows where the current page sits on your site.
- **Page List** shows public pages using your sitemap exclusions. It builds in the background, up to 100 pages per event. The first visit after a change may show a waiting message until WordPress runs its scheduled tasks. A child whose parent is outside its batch appears at the top level.

Two of these also work as shortcodes for page builders that do not use the block editor: `[mrqseo_toc]` for the contents list and `[mrqseo_nosnippet]hidden words[/mrqseo_nosnippet]` for Hide From Previews. Place the contents shortcode on its own line. Builders that bypass the WordPress content filter use a small script to find headings in the rendered page. Headings inside Hide From Previews stay out of the list.

Advanced view adds a Blocks tab under Content with an optional switch that adds hidden search labels to pages using Questions and Answers or Key Facts. It is off by default.

## AI tools and robot visits

Technical > AI tools asks one plain question: "Do you want AI tools to use your content?" It offers three answers: let AI search tools find the site without training on it (recommended), allow everything, or block AI tools. Advanced view lets you tick individual known tools, shows a live preview of the rules added to the virtual robots.txt file, and warns when a real robots.txt file exists. The setup wizard asks the same question.

An optional guide file at /llms.txt lists the pages you marked as important. It is off by default because no major search engine requires it. Enable it in Advanced view. WordPress builds the guide in the background in batches of 100. While it rebuilds, requests receive HTTP 503 with a 60-second retry interval. Password-protected, noindex, excluded and redirected pages are omitted. The guide requires working WordPress cron.

Each day the plugin counts visits from known AI tools by user agent name only. No addresses are stored. Signed-in users, admin requests and cron runs are not counted, and counts older than 90 days are removed. The dashboard card "Which robots visited your site" shows the last seven days as simple bars with a note that cached pages may be undercounted and that names can be faked.

## Links between pages

The internal links module reads the links on each published page automatically, on save and through a background pass over existing pages. It stores up to 200 internal links per page, including destination addresses, link text and destination IDs. Reports flag incomplete coverage. The CSV download streams the indexed links.

The Dashboard card "Links between your pages" shows two plain counts: pages that no other page links to, and pages with very few links to them. Links opens the report with those pages and a signed spreadsheet download. Advanced view adds reports for link words used for more than one page, links to moved addresses, and links to pages hidden from search.

In the editor, a "You could link to these pages" section suggests related pages ranked locally from titles, topics and keyphrases, with priority pages boosted. On large sites the editor checks recent pages plus a selection of priority pages and title matches. Each suggestion has a copy-link button. No wizard step is needed. The Help page explains why links between pages matter.

## Links that lead nowhere

The broken links module checks the stored link index in the background. It checks internal addresses against WordPress posts and forwarding rules. If the internal links module is paused, it reads rendered pages in the background. Custom routes may need manual verification. External checking is off by default and appears only in Advanced view with a plain warning that it contacts other websites and can be slow. It checks up to 50 distinct outside links per page, five requests per batch, and reports HTTP 404 and 410 responses. It does not follow external redirects. Results are cached for 12 hours.

The Dashboard card "Links that lead nowhere" shows the current count. Links opens the report for links that no longer reach a working page. Each row offers "Fix it" with a preview before saving: add a forwarding rule or replace matching link addresses in the page editor. Bulk replacement changes only normal post content; pages whose text is stored somewhere else stay report-only. Every replacement stores the page ID, the exact original and replacement strings, a revision id and content hashes, and is logged in Activity so you can undo one change or a whole batch. Forwarding rule fixes are logged and undoable too.

When you change the address of a published page, the Links report offers one confirmation to update pages that still point at the old address. The background scan finds matching links. Confirmation edits only matching anchor addresses in the WordPress editor. Undo checks the saved page for later edits before restoring the original markup.

## Page details and reusable entries

The schema module adds twelve page detail templates stored as JSON in `data/schema-templates`: Event, Job, How-to guide, Course, Book, Podcast, Data set, Recipe, Video, Service, Product and App or tool. In the editor, choosing a template adds plain questions instead of custom field mapping. Required questions show a friendly prompt to add what search engines need, never an error. Missing required answers simply keep incomplete data off the page. Product is offered only when WooCommerce is not active, and prices appear only when both a real price and currency are supplied. Ratings and reviews are never invented.

Advanced view maps answers to public custom fields or ACF keys. A valid custom JSON-LD entry takes precedence over generated details. The editor checks for typed objects, lists and graphs, escapes script delimiters, and warns about repeated top-level types. An invalid edit preserves the previous valid entry. Choosing No extra details suppresses both forms of output.

In Advanced view, administrators can enable reusable records under Appearance > Page details. Publish a person, place, product, service or topic, then select its title from a mapping field or enter `entity:123` with the record ID. The picker lists the 100 most recently modified records. Only the selected title becomes public. Draft and password-protected records supply no value. Each template keeps its own answers and mappings.

The setup wizard asks "What do you publish?" with checkboxes for blog posts, events, recipes, courses, jobs, videos, products and services. Chosen topics enable automatic template matching by category, tag, page type or address, and the step explains what extra details will be asked for.

## WooCommerce

When WooCommerce is active, the WooCommerce module turns on by itself and adds one plain notice. It uses the product data WooCommerce already publishes instead of adding a second product description. It copies only the SKU and barcode values WooCommerce stores into WooCommerce's own product data. No codes are guessed or invented.

The cart, checkout and account pages are hidden from search. Products marked Hidden in WooCommerce stay out of the sitemap. Shop-only and search-only products remain eligible. Product category pages get a sensible title pattern, `%term% - Site name`, unless you set your own pattern under Appearance > Search titles or write a title for that category.

In Advanced view, use Technical > WooCommerce to choose which features to use, or Tools > Modules to pause the integration. One dashboard card lists the active choices. The module adds no tables or options of its own and changing or turning it off never changes WooCommerce data. It loads only while WooCommerce is active.

## Markdown copies

An optional Markdown module is off by default. It is for site owners who were asked for Markdown files or want a text-only copy of each page that some AI tools can read more easily. Most sites do not need it. Switch it on in Advanced view under Technical > Markdown.

When enabled, a public page can be read as Markdown by adding `.md` to its web address, for example `https://example.com/about.md`. Plain permalinks use a `mrqseo_markdown=1` query parameter instead. The copy has four front matter lines: title, url, updated and description, followed by the page content converted to Markdown. Headings, paragraphs, lists, tables, links, images with alt text, code and quotes are kept. Scripts, navigation and theme furniture are removed.

Advanced view also has an optional switch to answer requests that ask for Markdown in their request header. Turn it on only if your site caching keeps versions apart. When it is on, the module adds `Accept` to the `Vary` header. The client must explicitly request Markdown with at least the same preference as HTML. The page head also gains an alternate link tag pointing at the `.md` address.

Site-wide search privacy disables Markdown. Hidden pages (marked Noindex), private pages, drafts, password-protected pages and WooCommerce cart, checkout and account pages have no Markdown copy. Signed-in requests and requests with cookies bypass the shared Markdown cache. A missing or hidden page returns the normal missing page response. Markdown is generated from the same rendered content the rest of the plugin uses, cached against the page's last modified time and cleared when the page changes. Nothing is written to disk.

## Automatic links

An optional Automatic links module is off by default and lives in Advanced view under Technical > Automatic links. Most sites do not need it. It turns chosen words or phrases into links to pages on your own site while a page is shown. The saved page content is never changed.

Write one rule per line, such as `fresh bread = /bread/`. The target can be a page address on this site or a page number. External addresses are ignored. Set the most links allowed on one page and the most times one phrase may link on the same page. Both limits are capped, and the total number of links added per page can never exceed the per-page limit. Add words or phrases to the skip list when they should never become links.

The feature only filters rendered content. Text inside links, headings, code blocks, preformatted blocks, scripts and buttons is skipped. Matching is UTF-8 safe, honours whole words and phrases, and ignores case and repeated spaces. Results are cached per post and refresh when the post or the rules change.

A preview form on the settings page shows where each saved rule would add a link on a chosen page, with a short piece of nearby text and the destination page. Nothing is changed by a preview.

## Who can change SEO settings

Advanced view adds **Tools > Who can change SEO settings?** with three choices: **Only administrators** (the default), **Administrators and editors**, or **Custom**. Choosing Custom reveals a checkbox for each role. Administrators always keep access. Delegates can save SEO settings, run checks and copy settings. Changing access, uninstall preferences, site identity and search visibility still requires the WordPress manage_options capability. Access is checked through one plugin capability, `mrqseo_manage`, without changing stored WordPress roles, so uninstalling leaves roles untouched.

## Copying settings to another site

Advanced view shows **Tools > Copy your settings to another site**. Tick the parts to include, then download a versioned JSON file containing the selected settings. The export checks for email addresses and common secret fields. Review custom text and links for other private details before sharing. Paste a file into the box and tick the parts to replace when importing. Values are checked and sanitized before anything changes, and the import is recorded as one undo entry in Activity. Choices that belong to a single site or person, such as health preferences, the uninstall switch, the social image ID and access roles, are never included. The same import and export form works on sites without WP-CLI.

## WP-CLI

Commands load only when WP-CLI is present:

- `wp flagship-seo health` runs the local health checks and prints each result and score.
- `wp flagship-seo analyze <id>...` or `wp flagship-seo analyze --all [--limit=50]` analyzes posts now.
- `wp flagship-seo scan` lists data available from other SEO plugins.
- `wp flagship-seo import <source> [--replace] [--yes]` runs a migration import to completion.
- `wp flagship-seo redirects export [<file>] [--format=csv|json]` writes redirect rules to standard output or a file.
- `wp flagship-seo redirects import <file> [--format=csv|json] [--replace] [--yes]` validates and imports redirect rules. With --replace, empty files or invalid rows leave all existing redirects intact. CSV files use the source,target,code,enabled header and 1 or 0 for enabled.

## Business locations

In guided setup, answer “Do customers visit a physical place?” to publish your first location. Administrators can also open **Locations → Add New**. Publishing the first unprotected location turns on the module. Pause it under **Flagship SEO → Tools → Modules** without deleting your records. Later edits respect that choice.

Add the **Locations** block or `[mrqseo_locations]` to show published locations in alphabetical order. Each entry can include an address, phone, email, service area and opening hours. Enter local times for each weekday. A closing time earlier than the opening time means the next morning. Use special dates for holiday hours or closures. Leave unknown times blank. Advanced view lets you enter both coordinates manually. No lookup service is used.

Published details are public, including contact information. With site details enabled, the homepage also includes each location in its search data. Drafts and password-protected locations stay private.

## Reading content

Use `FlagshipSEO\Content_Source::get_html( $post_id )` for rendered HTML or `get_text( $post_id )` for plain text. Treat `null` as **content unavailable** and skip content-based findings until the content can be read.

Content analysis temporarily suspends core automatic embeds and blocks WordPress HTTP API calls while running content filters. The local permalink request runs separately. The sitemap shortcode contributes no text to generated descriptions. A page consisting solely of the directory can use a manual description or excerpt.

The shared text and image parser prefers semantic article-body markup and standard WordPress content containers, then the main landmark. With no main landmark, a primary article or surrounding body content supplies the text and image. Recognized related-post lists are skipped. Navigation, sidebar and footer markup are excluded from full-page text and image selection. The plugin relies on semantic HTML and cannot identify every theme-specific layout.

The service first applies `the_content`. A normal request returns usable filtered content or an existing rendered result. An empty uncached result queues a single-post job. No front-end or admin request performs a loopback.

A background worker checks the same-origin public permalink on a cache miss, even when a filter returned a nonempty fragment. This catches partial layouts without reading another product's metadata. Redirects are disabled. A successful page is cached by post ID and modified time for a day. Failed reads are cached for five minutes and use usable filtered content when available. Private, password-protected and sitemap-shortcode content stays on the filtered path.

Post saves, public taxonomy assignments and metadata edits invalidate generated descriptions, extracted images and the rendered page. Manual values are preserved. Internal SEO writes, WordPress edit locks, embed caches and anonymous page-view counters are ignored. Existing generated values refresh on subsequent edits or regeneration.

- Use the filter `mrqseo_content_meta_affects_render` (boolean, key, post ID) to exclude unrelated metadata writes or include a field updated on anonymous reads.
- Use the action `mrqseo_invalidate_content` (post ID) when custom storage changes outside WordPress save hooks.
- Use the filter `mrqseo_verify_rendered_content` (boolean, post ID, filtered HTML) to skip the background check on a cache miss where the filtered fragment is known to be complete.

## License

Flagship SEO is licensed under the [GNU General Public License v2.0 or later](https://www.gnu.org/licenses/old-licenses/gpl-2.0.html). See the [changelog](CHANGELOG.md) for release notes.
