<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'internal-links.switch'           => array(
		'label' => __( 'Internal links', 'flagship-seo' ),
		'help'  => __( 'This tool checks your site automatically and shows how pages link to each other.', 'flagship-seo' ),
	),
	'internal-links.page'             => array( 'label' => __( 'Links between your pages', 'flagship-seo' ) ),
	'internal-links.advanced'         => array( 'label' => __( 'More link reports', 'flagship-seo' ) ),
	'internal-links.card'             => array( 'label' => __( 'Links between your pages', 'flagship-seo' ) ),
	'internal-links.card-intro'       => array( 'label' => __( 'Links help visitors move around your site and help search engines understand it.', 'flagship-seo' ) ),
	'internal-links.card-orphans'     => array( 'label' => __( 'Pages that no other page links to', 'flagship-seo' ) ),
	'internal-links.card-few'         => array( 'label' => __( 'Pages with very few links to them', 'flagship-seo' ) ),
	'internal-links.card-link'        => array( 'label' => __( 'See the report', 'flagship-seo' ) ),
	'internal-links.partial'          => array( 'label' => __( 'These results may be incomplete. Some pages are still being checked, their content is unavailable, or they reached the limit of 200 links per page.', 'flagship-seo' ) ),
	'internal-links.card-note'        => array( 'label' => __( 'Counts update in the background after you save a page.', 'flagship-seo' ) ),
	'internal-links.orphans-intro'    => array( 'label' => __( 'These pages have no links from other pages on your site. Adding a few links helps visitors and search engines find them.', 'flagship-seo' ) ),
	'internal-links.few-intro'        => array( 'label' => __( 'These pages have only one or two links from other pages on your site.', 'flagship-seo' ) ),
	'internal-links.inbound'          => array(
		/* translators: %d: number of links. */
		'label' => __( '%d links from other pages', 'flagship-seo' ),
	),
	'internal-links.count'            => array(
		/* translators: %d: number of pages. */
		'label' => __( '%d pages', 'flagship-seo' ),
	),
	'internal-links.empty'            => array( 'label' => __( 'Nothing to show here yet.', 'flagship-seo' ) ),
	'internal-links.repeated-title'   => array( 'label' => __( 'Link text used more than once', 'flagship-seo' ) ),
	'internal-links.repeated-intro'   => array( 'label' => __( 'The same words link to more than one page, so visitors may not know where each link goes. Different words make each link clearer.', 'flagship-seo' ) ),
	'internal-links.moved-title'      => array( 'label' => __( 'Links to pages that moved', 'flagship-seo' ) ),
	'internal-links.moved-intro'      => array( 'label' => __( 'These links point to old addresses that you already send somewhere else. Update them to point straight at the new address.', 'flagship-seo' ) ),
	'internal-links.hidden-title'     => array( 'label' => __( 'Links to pages hidden from search', 'flagship-seo' ) ),
	'internal-links.hidden-intro'     => array( 'label' => __( 'These links point to pages you chose to hide from search. Visitors can still click them. Check that each link is intended.', 'flagship-seo' ) ),
	'internal-links.export'           => array( 'label' => __( 'Download this report as a spreadsheet file', 'flagship-seo' ) ),
	'internal-links.editor-title'     => array( 'label' => __( 'You could link to these pages', 'flagship-seo' ) ),
	'internal-links.editor-intro'     => array( 'label' => __( 'These pages on your site are related to this one. Copy a link and add it where it flows naturally.', 'flagship-seo' ) ),
	'internal-links.editor-copy'      => array( 'label' => __( 'Copy link', 'flagship-seo' ) ),
	'internal-links.editor-copied'    => array( 'label' => __( 'Copied', 'flagship-seo' ) ),
	'internal-links.editor-empty'     => array( 'label' => __( 'No page suggestions right now. Add more pages with related topics to see ideas here.', 'flagship-seo' ) ),
	'internal-links.col-source'       => array( 'label' => __( 'Page with the link', 'flagship-seo' ) ),
	'internal-links.col-source-url'   => array( 'label' => __( 'Address of that page', 'flagship-seo' ) ),
	'internal-links.col-text'         => array( 'label' => __( 'Words in the link', 'flagship-seo' ) ),
	'internal-links.col-target'       => array( 'label' => __( 'Link goes to', 'flagship-seo' ) ),
	'internal-links.col-target-title' => array( 'label' => __( 'Title of the linked page', 'flagship-seo' ) ),
	'internal-links.targets'          => array( 'label' => __( 'Pages linked with these words', 'flagship-seo' ) ),
);
