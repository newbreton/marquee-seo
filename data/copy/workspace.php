<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'workspace.switch'              => array(
		'label' => __( 'Content workspace', 'flagship-seo' ),
		'help'  => __( 'Edit search titles and descriptions for many pages at once, or review old pages that may need updates.', 'flagship-seo' ),
	),
	'workspace.applied'             => array( 'label' => __( 'Updated the content workspace settings.', 'flagship-seo' ) ),
	'workspace.page'                => array( 'label' => __( 'Bulk editor', 'flagship-seo' ) ),
	'workspace.bulk-help'           => array( 'label' => __( 'Change search titles, descriptions, search visibility and priority for posts and pages in one table. Save each row on its own.', 'flagship-seo' ) ),
	'workspace.col-page'            => array( 'label' => __( 'Page', 'flagship-seo' ) ),
	'workspace.col-title'           => array( 'label' => __( 'Search title', 'flagship-seo' ) ),
	'workspace.col-description'     => array( 'label' => __( 'Search description', 'flagship-seo' ) ),
	'workspace.col-hidden'          => array( 'label' => __( 'Hide from search', 'flagship-seo' ) ),
	'workspace.col-priority'        => array( 'label' => __( 'Priority page', 'flagship-seo' ) ),
	'workspace.col-status'          => array( 'label' => __( 'Status', 'flagship-seo' ) ),
	'workspace.col-updated'         => array( 'label' => __( 'Last updated', 'flagship-seo' ) ),
	'workspace.save'                => array( 'label' => __( 'Save', 'flagship-seo' ) ),
	'workspace.priority'            => array(
		'label' => __( 'Mark as an important page', 'flagship-seo' ),
		'help'  => __( 'Mark this page for your own review.', 'flagship-seo' ),
		'why'   => __( 'Priority pages appear first in the old page report and can be filtered in the list.', 'flagship-seo' ),
	),
	'workspace.search'              => array(
		'label' => __( 'Search pages', 'flagship-seo' ),
		'help'  => __( 'Find pages by words in the title or page text.', 'flagship-seo' ),
	),
	'workspace.filter'              => array(
		'label' => __( 'Show', 'flagship-seo' ),
		'help'  => __( 'Choose which pages to list below.', 'flagship-seo' ),
	),
	'workspace.filter-all'          => array( 'label' => __( 'All pages and posts', 'flagship-seo' ) ),
	'workspace.filter-missing'      => array( 'label' => __( 'Missing description', 'flagship-seo' ) ),
	'workspace.filter-hidden'       => array( 'label' => __( 'Hidden from search', 'flagship-seo' ) ),
	'workspace.filter-priority'     => array( 'label' => __( 'Priority pages', 'flagship-seo' ) ),
	'workspace.show'                => array( 'label' => __( 'Show pages', 'flagship-seo' ) ),
	'workspace.reset'               => array( 'label' => __( 'Show all pages', 'flagship-seo' ) ),
	'workspace.pages'               => array(
		/* translators: 1: Current page, 2: Total pages. */
		'label' => __( 'Page %1$d of %2$d', 'flagship-seo' ),
	),
	'workspace.none'                => array( 'label' => __( 'No pages match these filters.', 'flagship-seo' ) ),
	'workspace.saved'               => array( 'label' => __( 'Saved.', 'flagship-seo' ) ),
	'workspace.error'               => array( 'label' => __( 'We could not save this row. Refresh the page and try again.', 'flagship-seo' ) ),
	'workspace.tip-good'            => array( 'label' => __( 'Search title and description are set.', 'flagship-seo' ) ),
	'workspace.tip-better'          => array( 'label' => __( 'No search title of your own yet. The suggested title is used.', 'flagship-seo' ) ),
	'workspace.tip-hidden'          => array( 'label' => __( 'Hidden from search engines.', 'flagship-seo' ) ),
	'workspace.tip-missing'         => array( 'label' => __( 'Missing a search description.', 'flagship-seo' ) ),
	'workspace.tip-hidden-missing'  => array( 'label' => __( 'Hidden from search engines and missing a search description.', 'flagship-seo' ) ),
	'workspace.column'              => array( 'label' => __( 'SEO', 'flagship-seo' ) ),
	'workspace.stale'               => array( 'label' => __( 'Old pages to review', 'flagship-seo' ) ),
	'workspace.stale-explain'       => array( 'label' => __( 'Pages that sit untouched for a long time may have facts that changed or links that stopped working. Search engines and visitors both benefit when you check older pages and keep them accurate.', 'flagship-seo' ) ),
	'workspace.stale-count'         => array(
		/* translators: 1: Number of pages, 2: Number of months. */
		'label' => __( '%1$d pages have not been updated in %2$d months.', 'flagship-seo' ),
	),
	'workspace.stale-none'          => array( 'label' => __( 'No old pages need review right now.', 'flagship-seo' ) ),
	'workspace.stale-priority'      => array( 'label' => __( 'Priority page', 'flagship-seo' ) ),
	'workspace.stale-link'          => array( 'label' => __( 'Open', 'flagship-seo' ) ),
	'workspace.months'              => array(
		'label'   => __( 'Months before a page is old', 'flagship-seo' ),
		'help'    => __( 'Pages not updated in this many months appear in the old page report.', 'flagship-seo' ),
		'why'     => __( 'This helps you focus on pages most likely to need a fresh look.', 'flagship-seo' ),
		'example' => __( '12 months is one year.', 'flagship-seo' ),
	),
	'workspace.inspector'           => array( 'label' => __( 'SEO inspector', 'flagship-seo' ) ),
	'workspace.inspector-line'      => array(
		/* translators: 1: Item name, 2: Value. */
		'label' => __( '%1$s: %2$s', 'flagship-seo' ),
	),
	'workspace.suggested-title'     => array( 'label' => __( 'Using the suggested title', 'flagship-seo' ) ),
	'workspace.missing-description' => array( 'label' => __( 'Missing', 'flagship-seo' ) ),
	'workspace.yes'                 => array( 'label' => __( 'Yes', 'flagship-seo' ) ),
	'workspace.no'                  => array( 'label' => __( 'No', 'flagship-seo' ) ),
	'workspace.updated'             => array( 'label' => __( 'Last updated', 'flagship-seo' ) ),
);
