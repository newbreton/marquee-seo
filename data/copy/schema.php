<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

return array(
	'schema.switch'  => array(
		'label' => __( 'Site details for search engines', 'flagship-seo' ),
		'help'  => __( 'Share your site name, description and home address with search engines.', 'flagship-seo' ),
	),
	'schema.page'    => array(
		'label' => __( 'Tell search engines who you are', 'flagship-seo' ),
	),
	'schema.intro'   => array(
		'label' => __( 'These details help people recognize your site. They also update the name and short description in WordPress.', 'flagship-seo' ),
	),
	'schema.title'   => array(
		'label'   => __( 'What is your site called?', 'flagship-seo' ),
		'help'    => __( 'Use the name your readers know.', 'flagship-seo' ),
		'example' => __( 'Garden Notes', 'flagship-seo' ),
	),
	'schema.tagline' => array(
		'label'   => __( 'What is your site about?', 'flagship-seo' ),
		'help'    => __( 'Describe what you offer in one short sentence.', 'flagship-seo' ),
		'example' => __( 'Practical advice for growing food in small spaces.', 'flagship-seo' ),
	),
	'schema.invalid' => array(
		'label' => __( 'Your site needs a name. Enter one and save again.', 'flagship-seo' ),
	),
	'schema.saved'   => array(
		'label' => __( 'Updated the site name or short description.', 'flagship-seo' ),
	),
	'schema.step'    => array(
		'label' => __( '1 of 4 - Tell search engines who you are', 'flagship-seo' ),
	),
	'schema.action'  => array(
		'label' => __( 'We use your WordPress details and skip pages where another tool already shares this information.', 'flagship-seo' ),
	),
);
