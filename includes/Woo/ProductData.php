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
		if ( ! is_array( $markup ) || ! $markup || ! is_object( $product ) || ! Options::active() || empty( Options::current()['product-identifiers'] ) ) {
			return $markup;
		}
		$spec = require dirname( __DIR__, 2 ) . '/data/woocommerce.php';
		foreach ( $spec['identifiers'] as $property => $method ) {
			$existing = $markup[ $property ] ?? '';
			if ( ! is_string( $existing ) || '' !== trim( $existing ) ) {
				continue;
			}
			if ( 'gtin' === $property && array_intersect_key( $markup, array_flip( $spec['gtin_aliases'] ) ) ) {
				continue;
			}
			if ( ! method_exists( $product, $method ) || ! is_callable( array( $product, $method ) ) ) {
				continue;
			}
			$value = $product->$method();
			if ( ! is_string( $value ) && ! is_int( $value ) ) {
				continue;
			}
			$value = trim( (string) $value );
			if ( '' === $value || sanitize_text_field( $value ) !== $value ) {
				continue;
			}
			if ( 'gtin' === $property && ! preg_match( '/^(?:[0-9]{8}|[0-9]{12,14})$/D', $value ) ) {
				continue;
			}
			$markup[ $property ] = $value;
		}
		return $markup;
	}
}
