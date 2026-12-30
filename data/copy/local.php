<?php
/**
 * Location labels and help.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'local.switch'    => array(
		'label' => __( 'Business locations', 'flagship-seo' ),
		'help'  => __( 'Show your published locations to visitors and search engines.', 'flagship-seo' ),
	),
	'local.title'     => array( 'label' => __( 'Locations', 'flagship-seo' ) ),
	'local.single'    => array( 'label' => __( 'Location', 'flagship-seo' ) ),
	'local.add'       => array( 'label' => __( 'Add a location', 'flagship-seo' ) ),
	'local.edit'      => array( 'label' => __( 'Edit location', 'flagship-seo' ) ),

	'local.visits'    => array(
		'label' => __( 'Customers visit us in person', 'flagship-seo' ),
		'help'  => __( 'Check this box to publish your first location. Leave it clear to skip this step.', 'flagship-seo' ),
	),
	'local.wizard'    => array( 'label' => __( 'Do customers visit a physical place?', 'flagship-seo' ) ),
	'local.intro'     => array( 'label' => __( 'Share only details you want everyone to see.', 'flagship-seo' ) ),
	'local.why'       => array( 'label' => __( 'An accurate address helps customers plan their trip.', 'flagship-seo' ) ),
	'local.action'    => array( 'label' => __( 'If you check the box, we will publish the details below. You can add hours or change them under Locations.', 'flagship-seo' ) ),
	'local.existing'  => array( 'label' => __( 'You already have a location. Open Locations to edit it or add another.', 'flagship-seo' ) ),
	'local.name'      => array(
		'label' => __( 'Location name', 'flagship-seo' ),
		'help'  => __( 'Use the name customers see on your sign.', 'flagship-seo' ),
	),
	'local.street'    => array(
		'label' => __( 'Street address', 'flagship-seo' ),
		'help'  => __( 'Include the building and unit number.', 'flagship-seo' ),
	),
	'local.city'      => array(
		'label' => __( 'City or town', 'flagship-seo' ),
		'help'  => __( 'Enter the town where customers visit you.', 'flagship-seo' ),
	),
	'local.region'    => array(
		'label' => __( 'State, province or region', 'flagship-seo' ),
		'help'  => __( 'Enter your region if your address uses one.', 'flagship-seo' ),
	),
	'local.postal'    => array(
		'label' => __( 'Postal or ZIP code', 'flagship-seo' ),
		'help'  => __( 'Enter the code used for deliveries.', 'flagship-seo' ),
	),
	'local.country'   => array(
		'label' => __( 'Country', 'flagship-seo' ),
		'help'  => __( 'Enter the country where this location is based.', 'flagship-seo' ),
	),
	'local.phone'     => array(
		'label' => __( 'Phone', 'flagship-seo' ),
		'help'  => __( 'Include the country or area code.', 'flagship-seo' ),
	),
	'local.email'     => array(
		'label' => __( 'Email', 'flagship-seo' ),
		'help'  => __( 'Choose an address customers can use to contact you.', 'flagship-seo' ),
	),
	'local.area'      => array(
		'label' => __( 'Service area', 'flagship-seo' ),
		'help'  => __( 'List the towns or neighborhoods you serve.', 'flagship-seo' ),
	),
	'local.latitude'  => array(
		'label' => __( 'Latitude', 'flagship-seo' ),
		'help'  => __( 'Optional. Enter a number from -90 to 90 for the exact location.', 'flagship-seo' ),
	),
	'local.longitude' => array(
		'label' => __( 'Longitude', 'flagship-seo' ),
		'help'  => __( 'Optional. Enter a number from -180 to 180. Both numbers are needed.', 'flagship-seo' ),
	),
	'local.hours'     => array( 'label' => __( 'Opening hours', 'flagship-seo' ) ),
	'local.special'   => array( 'label' => __( 'Special dates', 'flagship-seo' ) ),
	'local.guide'     => array( 'label' => __( 'Use local time. Leave both times blank to omit a day. An earlier closing time means the next morning. Closed takes priority over times.', 'flagship-seo' ) ),
	'local.override'  => array( 'label' => __( 'These dates replace the usual hours. To remove a date, clear it. Save to get more blank rows.', 'flagship-seo' ) ),
	'local.date'      => array( 'label' => __( 'Date', 'flagship-seo' ) ),
	'local.opens'     => array( 'label' => __( 'Opens', 'flagship-seo' ) ),
	'local.closes'    => array( 'label' => __( 'Closes', 'flagship-seo' ) ),
	'local.closed'    => array( 'label' => __( 'Closed', 'flagship-seo' ) ),
	'local.display'   => array( 'label' => __( 'Add the Locations block or [mrqseo_locations] to a page to show all published locations.', 'flagship-seo' ) ),
	'local.details'   => array( 'label' => __( 'Address and contact details', 'flagship-seo' ) ),
	'local.empty'     => array( 'label' => __( 'Publish a location under Locations to see it here.', 'flagship-seo' ) ),
	'local.paused'    => array( 'label' => __( 'Locations are paused. Turn them on in Flagship SEO under Tools.', 'flagship-seo' ) ),
);
