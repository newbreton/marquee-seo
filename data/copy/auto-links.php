<?php
/**
 * Auto-link labels, help and warnings.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'auto-links.switch'              => array(
		'label' => __( 'Automatic links', 'flagship-seo' ),
		'help'  => __( 'Turn chosen words or phrases into links to pages on your site when a page is shown. Most sites do not need this.', 'flagship-seo' ),
	),
	'auto-links.page'                => array( 'label' => __( 'Automatic links', 'flagship-seo' ) ),
	'auto-links.intro'               => array( 'label' => __( 'Choose words or phrases that should link to another page on your site. Links are added when a page is shown, never saved into the page.', 'flagship-seo' ) ),
	'auto-links.warning'             => array( 'label' => __( 'This can add many links to your pages and change how they look. Keep the limits small and check the preview before you turn it on.', 'flagship-seo' ) ),
	'auto-links.applied'             => array( 'label' => __( 'Updated the automatic link settings.', 'flagship-seo' ) ),
	'auto-links.rules'               => array(
		'label' => __( 'Words or phrases to link', 'flagship-seo' ),
		'help'  => __( 'Write one rule per line like this: fresh bread = /bread/. Use a page address on this site, or a page number. Leave blank to add no links.', 'flagship-seo' ),
	),
	'auto-links.page-limit'          => array(
		'label' => __( 'Most links on one page', 'flagship-seo' ),
		'help'  => __( 'Stop adding links after this many have been added to the same page.', 'flagship-seo' ),
	),
	'auto-links.phrase-limit'        => array(
		'label' => __( 'Most links for one phrase', 'flagship-seo' ),
		'help'  => __( 'Stop linking the same phrase after this many times on the same page.', 'flagship-seo' ),
	),
	'auto-links.exclude'             => array(
		'label' => __( 'Words or phrases to skip', 'flagship-seo' ),
		'help'  => __( 'Words or phrases that should never become links. Write one per line.', 'flagship-seo' ),
	),
	'auto-links.preview-title'       => array( 'label' => __( 'Check a page', 'flagship-seo' ) ),
	'auto-links.preview-intro'       => array( 'label' => __( 'Choose a page to see where each rule would add a link. Nothing is changed.', 'flagship-seo' ) ),
	'auto-links.preview-page'        => array( 'label' => __( 'Page to check', 'flagship-seo' ) ),
	'auto-links.preview-button'      => array( 'label' => __( 'Show where links would go', 'flagship-seo' ) ),
	'auto-links.preview-none'        => array( 'label' => __( 'No links would be added to this page with the saved rules.', 'flagship-seo' ) ),
	'auto-links.preview-unavailable' => array( 'label' => __( 'The content of this page is not available yet. Try again later.', 'flagship-seo' ) ),
	'auto-links.preview-rule'        => array( 'label' => __( 'Rule', 'flagship-seo' ) ),
	'auto-links.preview-where'       => array( 'label' => __( 'Where it would go', 'flagship-seo' ) ),
	'auto-links.preview-target'      => array( 'label' => __( 'Links to', 'flagship-seo' ) ),
);
