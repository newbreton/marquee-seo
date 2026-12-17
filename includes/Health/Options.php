<?php
/**
 * Settings in the shared Flagship SEO option.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Health;

/** Only editorial reviews can be marked complete manually. */
final class Options {
	public const REVIEWS = array( 'titles', 'coverage', 'content', 'images' );

	/**
	 * Accept only known switches and checklist IDs.
	 *
	 * @param mixed $raw Submitted or stored preferences.
	 */
	public static function sanitize( mixed $raw ): array {
		$raw    = is_array( $raw ) ? $raw : array();
		$yes    = array( true, 1, '1' );
		$result = array(
			'setup'   => in_array( $raw['setup'] ?? false, $yes, true ),
			'digest'  => in_array( $raw['digest'] ?? false, $yes, true ),
			'reviews' => array(),
		);
		foreach ( self::REVIEWS as $key ) {
			$result['reviews'][ $key ] = in_array( $raw['reviews'][ $key ] ?? false, $yes, true );
		}
		return $result;
	}
}
