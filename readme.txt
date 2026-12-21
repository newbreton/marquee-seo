=== Flagship SEO ===
Contributors: newbreton
Tags: seo, sitemaps, structured data, markdown, woocommerce
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.9.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A completely free SEO and GEO toolkit that does as much as possible automatically, in plain words.

== Description ==

Flagship SEO helps you manage how your site appears in search results, sharing previews, page lists, moved pages and picture descriptions. It explains each choice in everyday words and works well on a fresh install without changing anything.

The plugin has these parts:

* Site details for search engines, using your existing WordPress name, tagline and icon.
* Search titles, descriptions and hiding choices for pages, posts and groups of posts.
* Sharing details for social sites, with a picture picker.
* Page lists for search engines and visitors.
* Forwarding for moved pages and missing pages.
* Cleanup of extra WordPress output, with every change off by default.
* Picture descriptions for missing alt text, with previews and undo.
* A plain health dashboard with checks you can run now or weekly.
* A simple editor panel with topic words, length advice and short page checks.
* Ready-made blocks for quick answers, key facts, questions, sources, reviewed dates, contents lists, breadcrumbs and page lists.
* Tools to bring over settings from Yoast SEO, Rank Math, All in One SEO or SEOPress, plus spreadsheet import and export.
* Optional AI search and training rules, a virtual llms.txt guide and daily bot visit counts without storing visitor addresses.
* Link reports for pages with no or few links to them, and for links that lead nowhere, with previewable fixes and undo.
* Page detail templates for events, jobs, recipes, courses, books, podcasts, videos, products and more, stored as JSON in the plugin data folder.
* Business locations with opening hours, special dates, a Locations block and a shortcode.
* Optional Markdown copies at each page address plus .md.
* Optional automatic links from chosen words or phrases to pages on your site, with limits and a preview.
* Who can change SEO settings, with simple presets and per-role choices.
* WP-CLI commands for health checks, post checks, migration and moving rules.

No account or paid service is needed. The plugin makes no external network requests except same-site background page checks and, only when you turn it on, optional checks of links that point to other websites. Nothing is sent to a telemetry service. No files are written to your server for page lists, robots rules or Markdown copies.

== Installation ==

1. Upload the plugin ZIP under Plugins, Add New Plugin, Upload Plugin.
2. Activate Flagship SEO.
3. Open Flagship SEO, Dashboard. Setup is optional under Tools, Setup wizard.

== Frequently Asked Questions ==

= Do I need to change settings? =

No. A new install uses recommended values and turns on the parts that match your site. You can change or pause any part under Tools, Modules.

= Does the plugin change my page content? =

No. Extra details and automatic links are added when a page is shown. Fixes that repair links save a backup and can be undone from Activity. Uninstalling keeps your data unless you turn on Delete data on uninstall.

= Does it work with page builders? =

Yes. Content reading uses the rendered page, so pages built with Bricks or the block editor are read correctly. Background checks run in small batches.

= What does it add to a page? =

It can add a search title, a short description, a sharing preview, search engine instructions, extra page details and a few optional links or blocks, without repeating tags that already exist.

= Can editors change settings? =

By default only administrators can. In Advanced view, Tools, Who can change SEO settings? lets you also allow editors or pick roles yourself. Administrators always keep access.

= Does WooCommerce work with it? =

When WooCommerce is active, a small module turns on by itself with one plain notice. It uses the product details WooCommerce already stores instead of adding a second copy, keeps shop-only pages out of search results, and leaves hidden products out of the page list.

== Screenshots ==

1. The plain dashboard shows what needs attention first.
2. Every setting has a short explanation and a recommended value.

== Changelog ==

= 0.9.0 =

* Added business locations with opening hours, special dates, coordinates, a Locations block and a shortcode.
* Added optional Markdown copies with front matter and an alternate link.
* Added optional automatic links from words or phrases to pages on your site, with limits and a preview.
* Added simple roles presets and per-role choices for who can change settings.
* Added module choices when copying settings to another site, with private values removed.
* Added WP-CLI commands for health, post checks, migration and moving rules.
* Added WooCommerce compatibility that reuses product data and hides shopping pages from search results.
* Added page detail templates and reusable entries.
* Added link reports for missing or few links and for broken links, with previews and undo.
* Added AI search and training presets, a virtual llms.txt guide and daily bot counts without addresses.
* Added nine blocks, the content analysis panel, picture descriptions, cleanup, forwarding, social details, page lists and health checks.
* Added import and export tools for settings and CSV files.

== Upgrade Notice ==

= 0.9.0 =

Fresh installs use recommended settings right away. Existing settings stay as they are, and old backups still import.
