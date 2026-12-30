<?php
/**
 * Markdown delivery labels and help.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'markdown.switch'      => array(
		'label' => __( 'Markdown copies', 'flagship-seo' ),
		'help'  => __( 'Offer a text-only copy of each public page at its address plus .md. Most sites do not need this.', 'flagship-seo' ),
	),
	'markdown.applied'     => array( 'label' => __( 'Updated the Markdown settings.', 'flagship-seo' ) ),
	'markdown.page'        => array( 'label' => __( 'Markdown', 'flagship-seo' ) ),
	'markdown.intro'       => array( 'label' => __( 'A text-only version of each page that some AI tools can read more easily; most sites do not need it.', 'flagship-seo' ) ),
	'markdown.accept'      => array(
		'label' => __( 'Answer requests that ask for Markdown', 'flagship-seo' ),
		'help'  => __( 'Serve the Markdown copy when a visitor asks for it in their request header. Leave this off if you are unsure how your site cache works.', 'flagship-seo' ),
	),
	'markdown.unavailable' => array( 'label' => __( 'The Markdown copy of this page is not ready yet. Try again soon.', 'flagship-seo' ) ),
);
