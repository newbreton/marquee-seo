<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'social.page'        => array( 'label' => __( 'Sharing', 'flagship-seo' ) ),
	'social.switch'      => array(
		'label' => __( 'Social sharing', 'flagship-seo' ),
		'help'  => __( 'Choose the image and text people see when they share a page.', 'flagship-seo' ),
	),
	'social.generated'   => array( 'label' => __( 'Found a sharing image in a saved page.', 'flagship-seo' ) ),
	'social.applied'     => array( 'label' => __( 'Updated the sharing settings.', 'flagship-seo' ) ),
	'social.intro'       => array(
		'label' => __( 'Choose a picture for shared links. We use it when a page has no picture of its own.', 'flagship-seo' ),
	),
	'social.image'       => array(
		'label' => __( 'Default share image', 'flagship-seo' ),
		'help'  => __( 'Choose a picture to use when a page has no image of its own.', 'flagship-seo' ),
	),
	'social.override'    => array(
		'label' => __( 'Share image', 'flagship-seo' ),
		'help'  => __( 'Choose the picture people see when they share this page, or leave it blank to let us pick one.', 'flagship-seo' ),
	),
	'social.card'        => array(
		'label' => __( 'Picture size on X', 'flagship-seo' ),
		'help'  => __( 'Choose how much space the picture takes up when someone shares a link on X.', 'flagship-seo' ),
	),
	'social.small'       => array(
		'label' => __( 'Small picture', 'flagship-seo' ),
	),
	'social.large'       => array(
		'label' => __( 'Large picture', 'flagship-seo' ),
	),
	'social.title'       => array(
		'label' => __( 'Share title', 'flagship-seo' ),
		'help'  => __( 'Write a title for shared links, or leave this blank to use the search result title.', 'flagship-seo' ),
	),
	'social.description' => array(
		'label' => __( 'Share description', 'flagship-seo' ),
		'help'  => __( 'Write a short message for shared links, or leave this blank to use the search result description.', 'flagship-seo' ),
	),
	'social.heading'     => array(
		'label' => __( 'When someone shares this page', 'flagship-seo' ),
	),
	'social.preview'     => array(
		'label' => __( 'Sharing preview', 'flagship-seo' ),
	),
	'social.choose'      => array(
		'label' => __( 'Choose a picture', 'flagship-seo' ),
	),
	'social.use'         => array(
		'label' => __( 'Use this picture', 'flagship-seo' ),
	),
	'social.clear'       => array(
		'label' => __( 'Remove my choice', 'flagship-seo' ),
	),
	'social.wizard'      => array(
		'label' => __( '2 of 4 - Default share image', 'flagship-seo' ),
	),
);
