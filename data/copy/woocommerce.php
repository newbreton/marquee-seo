<?php
/**
 * WooCommerce helper labels and help.
 *
 * @package FlagshipSEO
 */

return array(
	'woocommerce.switch'              => array(
		'label' => __( 'WooCommerce', 'flagship-seo' ),
		'help'  => __( 'Use the product details WooCommerce already stores. Turns on by itself when WooCommerce is active.', 'flagship-seo' ),
	),
	'woocommerce.applied'             => array( 'label' => __( 'Updated the WooCommerce settings.', 'flagship-seo' ) ),
	'woocommerce.page'                => array( 'label' => __( 'WooCommerce', 'flagship-seo' ) ),
	'woocommerce.intro'               => array( 'label' => __( 'These helpers use the product details WooCommerce already provides.', 'flagship-seo' ) ),
	'woocommerce.card'                => array( 'label' => __( 'WooCommerce', 'flagship-seo' ) ),
	'woocommerce.card-intro'          => array( 'label' => __( 'Keeps shop pages out of search results, leaves hidden products out of the {{sitemap}} and shares the product codes WooCommerce stores.', 'flagship-seo' ) ),
	'woocommerce.card-off'            => array( 'label' => __( 'WooCommerce is not active. This turns on by itself once you activate it.', 'flagship-seo' ) ),
	'woocommerce.card-note'           => array( 'label' => __( 'These helpers follow the choices you already made in WooCommerce.', 'flagship-seo' ) ),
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
		'help'  => __( 'Add the SKU and barcode WooCommerce already stores to its own product details. Nothing is guessed.', 'flagship-seo' ),
	),
);
