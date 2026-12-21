<?php
/**
 * Add WooCommerce's own product identifiers to its product data.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Woo;

/** Merge only the identifiers WooCommerce exposes. No values are invented. */
final class ProductData {

	/**
	 * Add SKU and barcode fields before WooCommerce encodes its product data.
	 *
	 * @param mixed $markup  WooCommerce product data.
	 * @param mixed $product WooCommerce product object.
	 * @return mixed Product data.
	 */
	public static function merge( mixed $markup, mixed $product = null ): mixed {
		if ( ! is_array( $markup ) || ! is_object( $product ) || ! Options::active() || empty( Options::current()['product-identifiers'] ) ) {
			return $markup;
		}
		$spec = require dirname( __DIR__, 2 ) . '/data/woocommerce.php';
		foreach ( $spec['identifiers'] as $property => $method ) {
			if ( ! method_exists( $product, $method ) ) {
				continue;
			}
			$value = $product->$method();
			if ( ! is_scalar( $value ) ) {
				continue;
			}
			$value = sanitize_text_field( trim( (string) $value ) );
			if ( '' === $value ) {
				continue;
			}
			$existing = $markup[ $property ] ?? '';
			if ( is_scalar( $existing ) && '' !== trim( (string) $existing ) ) {
				continue;
			}
			$markup[ $property ] = $value;
		}
		return $markup;
	}
}
