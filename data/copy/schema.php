<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

return array(
	'schema.switch'   => array(
		'label' => __( 'Site details for search engines', 'flagship-seo' ),
		'help'  => __( 'Give search engines your site name, a short description and the address of your home page.', 'flagship-seo' ),
	),
	'schema.page'     => array(
		'label' => __( 'Tell search engines who you are', 'flagship-seo' ),
	),
	'schema.intro'    => array(
		'label' => __( 'These details help people recognize your site. They also update the name and short description in WordPress.', 'flagship-seo' ),
	),
	'schema.title'    => array(
		'label'   => __( 'What is your site called?', 'flagship-seo' ),
		'help'    => __( 'Enter the name you want readers to see when they find your site.', 'flagship-seo' ),
		'example' => __( 'Garden Notes', 'flagship-seo' ),
	),
	'schema.tagline'  => array(
		'label'   => __( 'What is your site about?', 'flagship-seo' ),
		'help'    => __( 'Tell readers what they can find here in one short sentence.', 'flagship-seo' ),
		'example' => __( 'Practical advice for growing food in small spaces.', 'flagship-seo' ),
	),
	'schema.invalid'  => array(
		'label' => __( 'Your site needs a name. Enter one and save again.', 'flagship-seo' ),
	),
	'schema.saved'    => array(
		'label' => __( 'Updated the site name or short description.', 'flagship-seo' ),
	),
	'schema.profile'  => array(
		'label' => __( 'Updated the site details choices.', 'flagship-seo' ),
	),
	'schema.step'     => array(
		'label' => __( '1 of 4 - Tell search engines who you are', 'flagship-seo' ),
	),
	'schema.action'   => array(
		'label' => __( 'We use your WordPress details and skip pages where another tool already shares this information.', 'flagship-seo' ),
	),
	'schema.proposal' => array(
		'label' => __( 'Fill only the missing WordPress site details with the following text.', 'flagship-seo' ),
	),
	'schema.welcome'  => array(
		'label' => __( 'Welcome to {site}.', 'flagship-seo' ),
	),
	'schema.icon'     => array(
		'label' => __( 'Your WordPress site icon', 'flagship-seo' ),
	),
	'schema.single'   => array(
		'label' => __( 'WordPress found at most one published writer. We use this to choose how to show pages for each writer.', 'flagship-seo' ),
	),
	'schema.many'     => array(
		'label' => __( 'More than one writer has published posts. We use this when choosing how to show their pages in search.', 'flagship-seo' ),
	),
);
