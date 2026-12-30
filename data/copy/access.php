<?php
/**
 * Who can change settings labels and help.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'access.page'           => array( 'label' => __( 'Who can change SEO settings?', 'flagship-seo' ) ),
	'access.intro'          => array( 'label' => __( 'Choose who can open Flagship SEO and change its settings.', 'flagship-seo' ) ),
	'access.applied'        => array( 'label' => __( 'Updated who can change SEO settings.', 'flagship-seo' ) ),
	'access.preset'         => array(
		'label' => __( 'Who can change SEO settings?', 'flagship-seo' ),
		'help'  => __( 'Pick a simple group, or choose roles yourself.', 'flagship-seo' ),
	),
	'access.preset-admin'   => array( 'label' => __( 'Only administrators', 'flagship-seo' ) ),
	'access.preset-editors' => array( 'label' => __( 'Administrators and editors', 'flagship-seo' ) ),
	'access.preset-custom'  => array( 'label' => __( 'Custom', 'flagship-seo' ) ),
	'access.roles-heading'  => array( 'label' => __( 'Roles that can change settings', 'flagship-seo' ) ),
	'access.role'           => array(
		'label' => __( 'Let {name} change these settings', 'flagship-seo' ),
		'help'  => __( 'Give people with this role access to Flagship SEO screens and settings.', 'flagship-seo' ),
	),
	'access.admin-note'     => array( 'label' => __( 'Administrators always keep access.', 'flagship-seo' ) ),
);
