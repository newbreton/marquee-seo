<?php
/**
 * WooCommerce identifiers and defaults used by the compatibility module.
 *
 * @package FlagshipSEO
 */

return array(
	'page_options'      => array( 'woocommerce_cart_page_id', 'woocommerce_checkout_page_id', 'woocommerce_myaccount_page_id' ),
	'visibility'        => array(
		'taxonomy' => 'product_visibility',
		'terms'    => array( 'exclude-from-catalog', 'exclude-from-search' ),
	),
	'identifiers'       => array(
		'sku'  => 'get_sku',
		'gtin' => 'get_global_unique_id',
	),
	'gtin_aliases'      => array( 'gtin8', 'gtin12', 'gtin13', 'gtin14' ),
	'category_template' => '%term% %sep% %sitename% %sep% %page%',
);
