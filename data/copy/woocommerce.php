<?php
/**
 * WooCommerce helper labels and help.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'woocommerce.switch'              => array(
		'label' => __( 'WooCommerce', 'flagship-seo' ),
		'help'  => __( 'Use the product details WooCommerce already stores. Turns on by itself when WooCommerce is active.', 'flagship-seo' ),
	),
	'woocommerce.applied'             => array( 'label' => __( 'Updated the WooCommerce settings.', 'flagship-seo' ) ),
	'woocommerce.page'                => array( 'label' => __( 'WooCommerce', 'flagship-seo' ) ),
	'woocommerce.intro'               => array( 'label' => __( 'Choose how Flagship SEO uses your shop details.', 'flagship-seo' ) ),
	'woocommerce.card'                => array( 'label' => __( 'WooCommerce', 'flagship-seo' ) ),
	'woocommerce.card-intro'          => array( 'label' => __( 'WooCommerce is connected. You can change these choices in Advanced view.', 'flagship-seo' ) ),
	'woocommerce.paused'              => array( 'label' => __( 'Shop features are off. You can turn them on in Advanced view under Tools.', 'flagship-seo' ) ),
	'woocommerce.hide-pages'          => array(
		'label' => __( 'Hide cart, checkout and account pages', 'flagship-seo' ),
		'help'  => __( 'Keep these shop pages out of search results so visitors find your products first.', 'flagship-seo' ),
	),
	'woocommerce.sitemap-products'    => array(
		'label' => __( 'Leave hidden products out of the {{sitemap}}', 'flagship-seo' ),
		'help'  => __( 'Products you hid in WooCommerce also stay out of your {{sitemap}}.', 'flagship-seo' ),
	),
	'woocommerce.product-identifiers' => array(
		'label' => __( 'Share product code and barcode', 'flagship-seo' ),
		'help'  => __( 'Add the product code and barcode WooCommerce already stores to its own product details. Nothing is guessed.', 'flagship-seo' ),
	),
);
