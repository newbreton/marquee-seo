<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'sitemaps.page'       => array( 'label' => __( 'Page lists for search engines', 'flagship-seo' ) ),
	'sitemaps.switch'     => array(
		'label' => __( 'Page lists for search engines', 'flagship-seo' ),
		'help'  => __( 'Help search engines find the pages you want people to visit.', 'flagship-seo' ),
	),
	'sitemaps.built'      => array( 'label' => __( 'Updated the public list of pages.', 'flagship-seo' ) ),
	'sitemaps.applied'    => array( 'label' => __( 'Updated the page list settings.', 'flagship-seo' ) ),
	'sitemaps.intro'      => array(
		'label' => __( 'WordPress creates a {{sitemap}} to help search engines find your public pages. We leave out password-protected pages and pages you hide from search engines.', 'flagship-seo' ),
	),
	'sitemaps.posts'      => array(
		'label' => __( 'Include {name}', 'flagship-seo' ),
		'help'  => __( 'Add public pages of this kind so search engines can find them.', 'flagship-seo' ),
	),
	'sitemaps.taxonomies' => array(
		'label' => __( 'Include {name}', 'flagship-seo' ),
		'help'  => __( 'Add pages that list posts by this group, such as a category or tag.', 'flagship-seo' ),
	),
	'sitemaps.authors'    => array(
		'label' => __( 'Include author pages', 'flagship-seo' ),
		'help'  => __( 'Add each writer’s list of posts unless you have hidden it from search results.', 'flagship-seo' ),
	),
	'sitemaps.exclude'    => array(
		'label'   => __( 'Leave out specific pages', 'flagship-seo' ),
		'help'    => __( 'Enter one full page address per line to remove those pages from both lists.', 'flagship-seo' ),
		'why'     => __( 'This removes pages from the lists for visitors and search engines. People can still find them in search results.', 'flagship-seo' ),
		'example' => __( 'https://example.com/thank-you/', 'flagship-seo' ),
	),
	'sitemaps.code'       => array(
		'label' => __( 'To give visitors a list of pages, paste this code into a Shortcode block.', 'flagship-seo' ),
	),
	'sitemaps.open'       => array(
		'label' => __( 'View the list for search engines', 'flagship-seo' ),
	),
	'sitemaps.busy'       => array(
		'label' => __( 'Checking the saved list...', 'flagship-seo' ),
	),
	'sitemaps.error'      => array(
		'label' => __( 'We could not check the list. Refresh this page and try again.', 'flagship-seo' ),
	),
	'sitemaps.check'      => array(
		'label' => __( 'Check the list', 'flagship-seo' ),
	),
	'sitemaps.content'    => array(
		'label' => __( 'Posts and pages', 'flagship-seo' ),
	),
	'sitemaps.groups'     => array(
		'label' => __( 'Groups of posts', 'flagship-seo' ),
	),
	'sitemaps.previous'   => array(
		'label' => __( 'Previous page', 'flagship-seo' ),
	),
	'sitemaps.next'       => array(
		'label' => __( 'Next page', 'flagship-seo' ),
	),
	'sitemaps.waiting'    => array(
		'label' => __( 'We are preparing the list. Please check back shortly.', 'flagship-seo' ),
	),
	'sitemaps.writers'    => array(
		'label' => __( 'Authors', 'flagship-seo' ),
	),
	'sitemaps.home'       => array(
		'label' => __( 'Home', 'flagship-seo' ),
	),
	'sitemaps.invalid'    => array(
		'label' => __( 'We could not find this check. Start a new one.', 'flagship-seo' ),
	),
	'sitemaps.expired'    => array(
		'label' => __( 'This check has ended. Start a new one to see the latest results.', 'flagship-seo' ),
	),
	'sitemaps.missing'    => array(
		'label' => __( 'The saved list has expired. Start the check again.', 'flagship-seo' ),
	),
	'sitemaps.status'     => array(
		/* translators: 1: Response code, 2: Pages, 3: Remaining files, 4: Errors. */
		'label' => __( 'Response code %1$s. Pages counted %2$d. Files left %3$d. Problems %4$d.', 'flagship-seo' ),
	),
	'sitemaps.unknown'    => array(
		'label' => __( 'unavailable', 'flagship-seo' ),
	),
	'sitemaps.first'      => array(
		'label' => __( 'Here are the first 20 problems.', 'flagship-seo' ),
	),
	'sitemaps.outside'    => array(
		'label' => __( 'We skipped an address outside this site\'s list of pages.', 'flagship-seo' ),
	),
	'sitemaps.http'       => array(
		/* translators: %d: HTTP response code. */
		'label' => __( 'The site returned error %d. Check that the address opens.', 'flagship-seo' ),
	),
	'sitemaps.reader'     => array(
		'label' => __( 'We could not read this list safely. Ask your host to check that your site can create the page list.', 'flagship-seo' ),
	),
	'sitemaps.bad'        => array(
		'label' => __( 'The list is empty or unreadable. Open it to check for problems.', 'flagship-seo' ),
	),
	'sitemaps.location'   => array(
		'label' => __( 'An address is missing or incomplete. Check the page list.', 'flagship-seo' ),
	),
	'sitemaps.wizard'     => array(
		'label' => __( '3 of 4 - Search visibility and page list', 'flagship-seo' ),
	),
	'sitemaps.review'     => array(
		'label' => __( 'Review page list settings in a new tab', 'flagship-seo' ),
	),
	'sitemaps.heading'    => array(
		'label' => __( 'Page list for search engines', 'flagship-seo' ),
	),
	'sitemaps.visible'    => array(
		'label' => __( 'WordPress allows search engines to list this site.', 'flagship-seo' ),
	),
	'sitemaps.enable'     => array(
		'label' => __( 'Turn on page lists for search engines and keep your current visibility choices.', 'flagship-seo' ),
	),
);
