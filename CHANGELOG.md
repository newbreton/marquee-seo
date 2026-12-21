# Flagship SEO

## Unreleased

Slice 24 hardening and release: audited capability and nonce checks across every admin action and AJAX handler, reviewed SQL preparation and escaped output, moved WP-CLI messages into the copy registry, added a plain-language reading-level test, module-scoped settings export protection, release readme.txt, translation template, release build script updates, fresh-install and uninstall regression coverage, and a manual QA checklist. Admin tabs and wizard passed axe and label checks at desktop and mobile widths.

Add access presets and per-role choices for who can change Flagship SEO settings, module-selectable versioned settings export and import with validation, and WP-CLI commands for health checks, post analysis, source scanning and import, and redirect export and import. All are Advanced only with no wizard step.

Add the optional automatic links module, off by default and Advanced only: word or phrase rules to pages on the same site, per-page and per-phrase limits, an exclusion list, render-time links on the_content only that skip existing links, headings, code, pre, script and buttons, UTF-8-safe matching, modified-time caching, a total link cap and a read-only preview showing where each rule would apply.

Isolate personalized Markdown responses, respect search privacy and request preferences, and keep page content after embedded scripts. Fix homepage routing, refresh copies after background renders and add the main switch to the Markdown screen.

Add the optional Markdown module, off by default and Advanced only: serve a text-only copy at each public page address plus `.md`, optional Accept-header support that sends `Vary: Accept` only when enabled, HTML conversion covering headings, paragraphs, lists, tables, links, images with alt text, code and quotes with scripts and theme chrome stripped, YAML front matter, exclusion of hidden, private and password-protected pages, modified-time caching, correct response headers and an alternate link tag.

Keep shop-only and search-only products eligible for the sitemap. Preserve existing product identifiers, ignore invalid shop page numbers, and show active WooCommerce choices on the dashboard.

Add the WooCommerce compatibility module: turns on by itself with one notice when WooCommerce is active, hides cart, checkout and account pages from search, leaves hidden products out of the sitemap, adds WooCommerce's stored SKU and barcode to its own product data without duplicating it, and supplies a default title pattern for product categories. Advanced-only switches, one dashboard card and stub-based tests.

Add business locations with guided setup, weekly and special hours, optional coordinates, a Locations block, a shortcode and homepage search data.

Connect reusable titles to page details. Switch editor questions immediately, retain answers per template, validate custom data and skip unused templates on public pages.

Add page details templates: twelve JSON templates with plain editor questions and friendly required-answer prompts, advanced custom field mapping, validated and safely re-encoded custom JSON-LD, per-post override, duplicate entry detection, optional reusable entity post types, safe price-only output rules, and a wizard question that assigns matching templates automatically.

Restrict repairs to matching link addresses, preserve original markup for undo, validate previews, and resume outside checks across background batches.

Add the broken links module: automatic background checks of indexed links resolved from the database first, optional external checks off by default in Advanced view, a plain dashboard count and Links report, previewable forwarding or replacement fixes, exact post content replacements with revision ids and per-change and per-batch undo in the activity log, report-only builder content, and a single-confirmation offer to update links after a page address changes.

Correct relative link handling, exclude layout links, protect spreadsheet downloads and remove report and export cutoffs.

Add the internal links module: automatic link indexing on save and through a bounded background backfill, a plain dashboard card for pages with no or few links to them, basic and advanced reports for repeated link text and links to moved or hidden pages, CSV export, editor suggestions with copy-link buttons, and a Help page explaining why links between pages matter.

Preserve existing robots restrictions, apply preset changes consistently, count simultaneous visits separately and cache the full priority guide in background batches.

Add the AI tools module with three plain presets for AI search and training robots, advanced per-bot choices, a live robots preview, a physical robots file warning, an optional virtual llms.txt guide built from priority pages, daily bot visit counts without addresses, a dashboard card and a setup question.

Corrected local review dates, table of contents links, hidden headings, builder support and accessible removal labels. Page List now follows sitemap exclusions and refreshes in background batches.

Add nine plain-language blocks (Quick Answer, Key Facts, Questions and Answers, Sources, Reviewed Date, Table of Contents, Hide From Previews, Breadcrumbs and Page List) with server-side rendering, shortcodes for the contents list and hide-from-previews, and an off-by-default advanced option for extra search labels from questions and facts.

Tools now previews and imports settings from four SEO plugins in background batches, with progress, a report and undo. Advanced view adds validated CSV import and export.

Setup offers a short path and a ten-step walkthrough with saved progress, normal forms, background checks and a summary of active features and remaining tasks.

New sites use recommended cleanup and existing WordPress site details. Search previews have three presets. Simple view shows a short action list and recent changes. Administrators can review suggested fixes and undo eligible changes from Activity.

Image replacements now report scheduling failures, record pending writes before editing, and support manual history removal. Uninstall continues past individual term deletion failures.

## 0.9.0

UX-3 brings shared controls and plain wording to site details, page moves, cleanup, picture descriptions, page checks and health. The editor starts with the number of improvements. Each finding explains its impact and next step. Icons accompany visible status labels.

Added a homepage WebSite module using the existing WordPress identity. Added a Missing pages form for known broken addresses without logging visits. New rules default to a temporary move. Settings version 10 adds the site details switch and accepts version 9 backups.

## 0.8.0

UX-2 moves the five search and sharing modules to the shared fields and copy registry. Editor previews now give plain length advice. Editors can choose their own view from their WordPress profile. Fresh installations apply the recommended settings immediately and open the dashboard. Setup remains optional under Tools. Reactivation keeps saved choices. The settings schema remains at 9.

## 0.7.0

UX-1 adds six admin screens, old-link forwarding, Simple and Advanced views, shared fields, copy files, glossary help, a capped activity log with undo handlers, permanent notice dismissal and a wizard registry. Tools can export and restore settings. Links shows saved analysis totals. The settings schema remains at 9. The activity table has its own schema version.

## 0.6.0

Add the Health module, four-step first-run wizard, persistent checklist, technical score, grouped issues and content warning totals. Run local checks on demand and weekly with WP-Cron. Offer an optional weekly email to the site administrator, disabled by default. Settings schema 9 adds Health preferences while preserving existing module and sitemap settings.

## 0.5.0

Add the Content analysis module to the SEO editor. Queue rendered page checks after saves or on request. Keep per-post reports and ignore choices. Add English readability profiles, structure hints, a private duplicate index, bounded metadata backfill and fixture-based tests. The settings schema remains at 8.

## 0.4.0

Add Image SEO with opt-in render-time templates for missing alt, image titles and captions. Preserve explicit empty alt and existing text. Add Media Library status and filtering, a paginated inline alt editor and a background replacement workflow with dry-run previews, per-field logs and undo. Settings schema 8 preserves earlier options.

## 0.3.0

Add the Cleanup module with independently enabled URL redirects, head cleanup, comment feed controls, search filtering, RSS attribution and external link policies. Include an optional full-page HTML pass. All behaviors start off. Settings schema 7 preserves earlier options.

## 0.2.8

Replace vendor detection with generic rendered-page verification, shared content invalidation and semantic text and image selection.

## 0.2.7

Verify editor access, cache invalidation, multisite uninstall and browser controls. Return focus after removing a social image.

## 0.2.6

Reuse indexed redirect rows, filter and paginate rules, bound HTML directory rendering and split health queues into chunks.

## 0.2.5

Protect stricter robots settings and shared indexing. Report observed head metadata across early flushes.

## 0.2.4

Add queue leases, scheduled recovery, diagnostics, live progress and per-check identifiers.

## 0.2.3

Improve page selection, refresh builder content, verify generated descriptions and retry misses.

## 0.2.2

Retain unverified native sitemap entries, recover missing events and discard superseded checks.

## 0.2.1

Guard post aliases and reverse WordPress canonical redirects.
