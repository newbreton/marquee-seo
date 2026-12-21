<?php
/**
 * WooCommerce compatibility settings.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Woo;

use FlagshipSEO\Settings;

/** Detect WooCommerce and normalize its automatic helper switches. */
final class Options {

	/** Helper switches are on by default. */
	public const DEFAULTS = array(
		'hide-pages'          => true,
		'sitemap-products'    => true,
		'product-identifiers' => true,
	);

	/** Whether WooCommerce is loaded on this request. */
	public static function active(): bool {
		return class_exists( 'WooCommerce' ) || defined( 'WC_VERSION' );
	}

	/**
	 * Normalize one boolean field.
	 *
	 * @param mixed $value   Submitted value.
	 * @param bool  $fallback Value when missing or unrecognized.
	 */
	private static function choice( mixed $value, bool $fallback ): bool {
		if ( in_array( $value, array( true, 1, '1' ), true ) ) {
			return true;
		}
		if ( in_array( $value, array( false, 0, '0' ), true ) ) {
			return false;
		}
		return $fallback;
	}

	/**
	 * Normalize a stored or submitted group.
	 *
	 * @param mixed $raw Saved values.
	 * @return array<string, bool> Settings.
	 */
	public static function settings( mixed $raw ): array {
		$raw = is_array( $raw ) ? $raw : array();
		$out = array();
		foreach ( self::DEFAULTS as $key => $fallback ) {
			$out[ $key ] = self::choice( $raw[ $key ] ?? null, $fallback );
		}
		return $out;
	}

	/**
	 * Read the current site settings.
	 *
	 * @return array<string, bool> Settings.
	 */
	public static function current(): array {
		return Settings::site()->get()['woocommerce'] ?? self::settings( null );
	}
}
