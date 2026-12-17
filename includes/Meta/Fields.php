<?php
/**
 * REST-enabled SEO overrides shared by posts and terms.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Meta;

use WP_Post;
use WP_Term;

/** Registers, sanitizes, and reads the metadata owned by the meta module. */
final class Fields {

	/** Internal post meta for a generated description and its source version. */
	public const GENERATED = '_mrqseo_generated_description';

	/** Overrides available on both object types. */
	private const OVERRIDES = array( 'title', 'description', 'canonical', 'noindex', 'nofollow' );

	/** Register fields on the existing WordPress REST endpoints. */
	public static function register(): void {
		foreach ( array( 'post', 'term' ) as $type ) {
			foreach ( self::OVERRIDES as $field ) {
				$flag = in_array( $field, array( 'noindex', 'nofollow' ), true );
				register_meta(
					$type,
					'_mrqseo_' . $field,
					array(
						'type'              => $flag ? 'boolean' : 'string',
						'single'            => true,
						'default'           => $flag ? false : '',
						'show_in_rest'      => array( 'schema' => array( 'context' => array( 'edit' ) ) ),
						'sanitize_callback' => self::sanitizer( $field ),
						'auth_callback'     => static function ( $allowed, $key, $object_id, $user_id ) use ( $type ): bool {
							return user_can( $user_id, 'edit_' . $type, $object_id );
						},
					)
				);
			}
		}
	}

	/**
	 * Read an override for the active post or term.
	 *
	 * @param WP_Post|WP_Term|null $subject Queried SEO object, if any.
	 * @param string               $field  Override name.
	 * @return mixed Stored value.
	 */
	public static function get( WP_Post|WP_Term|null $subject, string $field ): mixed {
		$key = '_mrqseo_' . $field;
		if ( $subject instanceof WP_Post ) {
			return get_post_meta( $subject->ID, $key, true );
		}
		return $subject instanceof WP_Term ? get_term_meta( $subject->term_id, $key, true ) : '';
	}

	/**
	 * Save only explicitly submitted overrides using the REST field sanitizers.
	 *
	 * @param WP_Post|WP_Term $subject Edited object.
	 * @param array           $values  Unslashed form fields from an authorized request.
	 */
	public static function save( WP_Post|WP_Term $subject, array $values ): void {
		$type = $subject instanceof WP_Post ? 'post' : 'term';
		$id   = $subject instanceof WP_Post ? $subject->ID : $subject->term_id;
		foreach ( self::OVERRIDES as $field ) {
			if ( ! isset( $values[ $field ] ) || ! is_string( $values[ $field ] ) ) {
				continue;
			}
			$sanitize = self::sanitizer( $field );
			$value    = $sanitize( $values[ $field ] );
			$key      = '_mrqseo_' . $field;
			if ( '' === $value || false === $value ) {
				delete_metadata( $type, $id, $key );
			} else {
				update_metadata( $type, $id, $key, wp_slash( $value ) );
			}
		}
	}

	/**
	 * Select a sanitizer shared by form and REST submissions.
	 *
	 * @param string $field Override name.
	 * @return callable Metadata sanitization callback.
	 */
	private static function sanitizer( string $field ): callable {
		return match ( $field ) {
			'canonical'           => array( self::class, 'url' ),
			'noindex', 'nofollow' => 'rest_sanitize_boolean',
			default               => array( self::class, 'text' ),
		};
	}

	/**
	 * Return all owned metadata keys for opt-in uninstall cleanup.
	 *
	 * @return list<string> Manual override keys.
	 */
	public static function override_keys(): array {
		return array_map( static fn ( string $field ): string => '_mrqseo_' . $field, self::OVERRIDES );
	}

	/**
	 * Normalize markup and entities to one line of plain text.
	 *
	 * @param mixed $value Text field or a rendered title part.
	 * @return string Plain text.
	 */
	public static function text( mixed $value ): string {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$text = wp_strip_all_tags( html_entity_decode( (string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		return trim( preg_replace( '/[\s\p{Z}]+/u', ' ', wp_check_invalid_utf8( $text ) ) ?? '' );
	}

	/**
	 * Accept an absolute HTTP(S) canonical without credentials or a fragment.
	 *
	 * @param mixed $value Submitted canonical URL.
	 * @return string Sanitized URL or an empty string.
	 */
	public static function url( mixed $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$parts = wp_parse_url( trim( $value ) );
		if ( empty( $parts['host'] ) || ! in_array( strtolower( $parts['scheme'] ?? '' ), array( 'http', 'https' ), true ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
			return '';
		}
		return sanitize_url( explode( '#', $value, 2 )[0], array( 'http', 'https' ) );
	}
}
