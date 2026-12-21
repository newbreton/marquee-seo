<?php
/**
 * Sensible default title pattern for WooCommerce product categories.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Woo;

/** Supply a product category pattern without overwriting saved overrides. */
final class TitleTemplates {

	/**
	 * Add the product category default when the site has not chosen one.
	 *
	 * @param array $templates Saved title templates.
	 * @return array Title templates.
	 */
	public static function filter( array $templates ): array {
		if ( ! Options::active() ) {
			return $templates;
		}
		$spec       = require dirname( __DIR__, 2 ) . '/data/woocommerce.php';
		$taxonomies = isset( $templates['taxonomies'] ) && is_array( $templates['taxonomies'] ) ? $templates['taxonomies'] : array();
		if ( empty( $taxonomies['product_cat'] ) ) {
			$taxonomies['product_cat'] = $spec['category_template'];
		}
		$templates['taxonomies'] = $taxonomies;
		return $templates;
	}
}
