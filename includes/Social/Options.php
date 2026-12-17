<?php
/**
 * Social settings and post overrides.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Social;

use FlagshipSEO\Meta\Fields;

/** Normalizes social sharing options and protects saved overrides. */
final class Options {
	/** Post meta key for social overrides. */
	public const META = '_mrqseo_social';

	/**
	 * Normalize an attachment ID without querying the database.
	 *
	 * @param mixed $value Candidate attachment ID.
	 * @return int Normalized attachment ID.
	 */
	public static function image_id( mixed $value ): int {
		return ( is_int( $value ) || is_string( $value ) ) && ctype_digit( (string) $value ) ? (int) $value : 0;
	}

	/**
	 * Normalize global settings.
	 *
	 * @param mixed $raw Stored or submitted settings.
	 * @return array Validated settings.
	 */
	public static function settings( mixed $raw ): array {
		$raw = is_array( $raw ) ? $raw : array();
		return array(
			'image' => self::image_id( $raw['image'] ?? null ),
			'card'  => 'summary' === ( $raw['card'] ?? '' ) ? 'summary' : 'summary_large_image',
		);
	}

	/**
	 * Read saved overrides.
	 *
	 * @param int $id Post ID.
	 * @return array Validated overrides.
	 */
	public static function overrides( int $id ): array {
		$raw = get_post_meta( $id, self::META, true );
		$raw = is_array( $raw ) ? $raw : array();
		return array(
			'title'       => Fields::text( $raw['title'] ?? '' ),
			'description' => Fields::text( $raw['description'] ?? '' ),
			'image'       => self::image_id( $raw['image'] ?? null ),
		);
	}

	/**
	 * Save social fields from an authorized editor request.
	 *
	 * @param int   $id  Post ID.
	 * @param array $raw Submitted overrides.
	 */
	public static function save( int $id, array $raw ): void {
		$saved  = self::overrides( $id );
		$values = array_replace( $saved, array_intersect_key( $raw, $saved ) );
		$image  = self::image_id( $values['image'] );
		update_post_meta(
			$id,
			self::META,
			wp_slash(
				array(
					'title'       => Fields::text( $values['title'] ),
					'description' => Fields::text( $values['description'] ),
					'image'       => $image === $saved['image'] || ( $image && wp_attachment_is_image( $image ) && current_user_can( 'read_post', $image ) ) ? $image : 0,
				)
			)
		);
	}
}
