<?php
/**
 * Build and encode page schema data. @package FlagshipSEO
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Schema;

use WP_Post;

/** Resolve template answers, custom fields, custom JSON-LD and duplicates. */
final class Builder {

	/** Post meta keys. */
	public const META_TEMPLATE = '_mrqseo_schema_template';
	public const META_VALUES   = '_mrqseo_schema_values';
	public const META_MAP      = '_mrqseo_schema_map';
	public const META_CUSTOM   = '_mrqseo_schema_custom';
	public const META_INVALID  = '_mrqseo_schema_invalid';

	/**
	 * Validate and clean one answer by field type.
	 *
	 * @param string $type  Field type.
	 * @param mixed  $value Raw answer.
	 * @return string|list<string> Clean value.
	 */
	public static function sanitize_value( string $type, mixed $value ): string|array {
		if ( 'list' === $type ) {
			$items = is_array( $value ) ? $value : preg_split( '/\R/u', is_string( $value ) ? $value : '' );
			$clean = array();
			foreach ( is_array( $items ) ? $items : array() as $item ) {
				if ( ! is_scalar( $item ) ) {
					continue;
				}
				$item = trim( (string) preg_replace( '/[\s\p{Z}]+/u', ' ', self::strip( (string) $item ) ) );
				if ( '' !== $item ) {
					$clean[] = function_exists( 'mb_substr' ) ? mb_substr( $item, 0, 300, 'UTF-8' ) : substr( $item, 0, 300 );
				}
				if ( count( $clean ) >= 50 ) {
					break;
				}
			}
			return $clean;
		}
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = (string) $value;
		return match ( $type ) {
			'textarea' => function_exists( 'mb_substr' ) ? mb_substr( trim( self::strip( $value ) ), 0, 2000, 'UTF-8' ) : substr( trim( self::strip( $value ) ), 0, 2000 ),
			'url'      => self::clean_url( trim( $value ) ),
			'date'     => self::date_value( trim( $value ) ),
			'datetime' => self::datetime_value( trim( $value ) ),
			'number'   => 1 === preg_match( '/\A-?\d+(?:\.\d+)?\z/', trim( $value ) ) ? trim( $value ) : '',
			default    => trim( (string) preg_replace( '/[\s\p{Z}]+/u', ' ', self::strip( $value ) ) ),
		};
	}

	/**
	 * Validate a plain date.
	 *
	 * @param string $value Text.
	 */
	private static function date_value( string $value ): string {
		if ( 1 !== preg_match( '/\A(\d{4})-(\d{2})-(\d{2})\z/', $value, $parts ) || ! checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ) {
			return '';
		}
		return $value;
	}

	/**
	 * Validate a date, optionally with time.
	 *
	 * @param string $value Text.
	 */
	private static function datetime_value( string $value ): string {
		$value = str_replace( ' ', 'T', $value );
		if ( 1 === preg_match( '/\A(\d{4}-\d{2}-\d{2})\z/', $value ) ) {
			return self::date_value( $value );
		}
		if ( 1 !== preg_match( '/\A(\d{4}-\d{2}-\d{2})T(\d{2}):(\d{2})(?::\d{2})?\z/', $value, $parts ) ) {
			return '';
		}
		if ( '' === self::date_value( $parts[1] ) || (int) $parts[2] > 23 || (int) $parts[3] > 59 ) {
			return '';
		}
		return $parts[1] . 'T' . $parts[2] . ':' . $parts[3];
	}

	/**
	 * Effective template for a page, respecting explicit choice and auto matching.
	 *
	 * @param WP_Post $post     Page.
	 * @param array   $settings Site settings.
	 */
	public static function effective_template( WP_Post $post, array $settings ): ?array {
		$chosen = (string) get_post_meta( $post->ID, self::META_TEMPLATE, true );
		if ( 'none' === $chosen ) {
			return null;
		}
		if ( '' !== $chosen ) {
			$template = Templates::get( $chosen );
			if ( $template && ( 'product' !== $chosen || ! Templates::woocommerce_active() ) ) {
				return $template;
			}
		}
		$auto = Templates::match_template( $post, (array) ( $settings['schema']['publish'] ?? Options::topics() ) );
		return '' !== $auto ? Templates::get( $auto ) : null;
	}

	/**
	 * Sanitized own answers for a page.
	 *
	 * @param WP_Post $post Page.
	 * @return array<string, mixed> Answers keyed by field id.
	 */
	public static function stored_values( WP_Post $post ): array {
		$stored = get_post_meta( $post->ID, self::META_VALUES, true );
		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * Read one answer from a custom field mapping or the stored answer.
	 *
	 * @param WP_Post $post  Page.
	 * @param array   $field Field definition.
	 * @param array   $map   Custom field map.
	 * @param array   $own   Stored answers.
	 * @return string|list<string> Clean answer.
	 */
	public static function field_value( WP_Post $post, array $field, array $map, array $own ): string|array {
		$value = $own[ $field['id'] ] ?? '';
		$key   = isset( $map[ $field['id'] ] ) && is_string( $map[ $field['id'] ] ) ? $map[ $field['id'] ] : '';
		if ( '' !== $key ) {
			$meta = get_post_meta( $post->ID, $key, true );
			if ( is_array( $meta ) || ( is_string( $meta ) && '' !== trim( $meta ) ) ) {
				$value = $meta;
			}
		}
		return self::sanitize_value( (string) $field['type'], $value );
	}

	/**
	 * Effective answers for a template.
	 *
	 * @param WP_Post $post     Page.
	 * @param array   $template Template.
	 * @return array<string, mixed> Answers keyed by field id.
	 */
	public static function values( WP_Post $post, array $template ): array {
		$stored = self::stored_values( $post );
		$map    = get_post_meta( $post->ID, self::META_MAP, true );
		$map    = is_array( $map ) ? $map : array();
		$values = array();
		foreach ( $template['fields'] as $field ) {
			$clean = self::field_value( $post, $field, $map, $stored );
			if ( '' !== $clean && array() !== $clean ) {
				$values[ $field['id'] ] = $clean;
			}
		}
		return $values;
	}

	/**
	 * Required questions still missing an answer.
	 *
	 * @param WP_Post $post     Page.
	 * @param array   $template Template.
	 * @return list<array> Missing field definitions.
	 */
	public static function missing( WP_Post $post, array $template ): array {
		$values  = self::values( $post, $template );
		$missing = array();
		foreach ( $template['fields'] as $field ) {
			if ( ! empty( $field['required'] ) && ! isset( $values[ $field['id'] ] ) ) {
				$missing[] = $field;
			}
		}
		return $missing;
	}

	/**
	 * Build generated data for a page when all required answers exist.
	 *
	 * @param WP_Post $post     Page.
	 * @param array   $settings Site settings.
	 */
	public static function build_data( WP_Post $post, array $settings ): ?array {
		$template = self::effective_template( $post, $settings );
		if ( ! $template ) {
			return null;
		}
		$values = self::values( $post, $template );
		foreach ( $template['fields'] as $field ) {
			if ( ! empty( $field['required'] ) && ! isset( $values[ $field['id'] ] ) ) {
				return null;
			}
		}
		$data = array(
			'@context' => 'https://schema.org',
			'@type'    => $template['type'],
		);
		if ( ! empty( $template['nested'] ) && is_array( $template['nested'] ) ) {
			$data = self::merge_nested( $data, $template['nested'] );
		}
		$blocked = array();
		foreach ( (array) ( $template['require_together'] ?? array() ) as $prefix => $fields ) {
			foreach ( (array) $fields as $field_id ) {
				if ( ! isset( $values[ $field_id ] ) ) {
					$blocked[ $prefix ] = true;
					break;
				}
			}
		}
		foreach ( $template['fields'] as $field ) {
			$field_id = $field['id'];
			if ( ! isset( $values[ $field_id ] ) ) {
				continue;
			}
			$property = (string) $field['property'];
			$group    = explode( '.', $property, 2 )[0];
			if ( isset( $blocked[ $group ] ) ) {
				continue;
			}
			$value = $values[ $field_id ];
			if ( ! empty( $field['item_type'] ) && is_array( $value ) ) {
				$key   = (string) ( $field['item_key'] ?? 'text' );
				$items = array();
				foreach ( $value as $item ) {
					$items[] = array(
						'@type' => (string) $field['item_type'],
						$key    => (string) $item,
					);
				}
				$value = $items;
			}
			self::set_path( $data, $property, $value );
		}
		$data = self::prune( $data );
		return isset( $data['@type'] ) ? $data : null;
	}

	/**
	 * Merge boilerplate nested objects.
	 *
	 * @param array $data   Base.
	 * @param array $nested Nested defaults.
	 */
	private static function merge_nested( array $data, array $nested ): array {
		foreach ( $nested as $key => $value ) {
			if ( is_array( $value ) ) {
				$base         = isset( $data[ $key ] ) && is_array( $data[ $key ] ) ? $data[ $key ] : array();
				$data[ $key ] = self::merge_nested( $base, $value );
			} elseif ( ! isset( $data[ $key ] ) ) {
				$data[ $key ] = $value;
			}
		}
		return $data;
	}

	/**
	 * Set a dotted property path.
	 *
	 * @param array  $data  Data.
	 * @param string $path  Dotted path.
	 * @param mixed  $value Value.
	 */
	private static function set_path( array &$data, string $path, mixed $value ): void {
		$parts = explode( '.', $path );
		$node  = &$data;
		foreach ( $parts as $index => $part ) {
			if ( count( $parts ) - 1 === $index ) {
				$node[ $part ] = $value;
			} else {
				if ( ! isset( $node[ $part ] ) || ! is_array( $node[ $part ] ) ) {
					$node[ $part ] = array();
				}
				$node = &$node[ $part ];
			}
		}
	}

	/**
	 * Remove empty nested objects left by optional answers.
	 *
	 * @param array $node Data node.
	 */
	private static function prune( array $node ): array {
		foreach ( $node as $key => $value ) {
			if ( ! is_array( $value ) ) {
				continue;
			}
			if ( array_is_list( $value ) ) {
				$clean = array();
				foreach ( $value as $item ) {
					if ( is_array( $item ) ) {
						$item = self::prune( $item );
						if ( ! $item || array( '@type' ) === array_keys( $item ) ) {
							continue;
						}
					}
					$clean[] = $item;
				}
				if ( '' !== $key && '@type' !== $key ) {
					$node[ $key ] = $clean;
				}
				continue;
			}
			$value = self::prune( $value );
			if ( ! $value || array( '@type' ) === array_keys( $value ) ) {
				unset( $node[ $key ] );
				continue;
			}
			$node[ $key ] = $value;
		}
		return $node;
	}

	/**
	 * Valid custom JSON-LD objects for a page.
	 *
	 * @param WP_Post $post Page.
	 * @return list<array> Decoded objects.
	 */
	public static function custom_data( WP_Post $post ): array {
		$raw = get_post_meta( $post->ID, self::META_CUSTOM, true );
		if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
			return array();
		}
		$decoded = json_decode( $raw, true, 20 );
		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) || ! $decoded ) {
			return array();
		}
		if ( array_is_list( $decoded ) ) {
			$objects = array();
			foreach ( $decoded as $item ) {
				if ( is_array( $item ) && $item ) {
					$objects[] = $item;
				}
			}
			return $objects;
		}
		return array( $decoded );
	}

	/**
	 * Objects ready for output, custom data overriding generated data.
	 *
	 * @param WP_Post $post     Page.
	 * @param array   $settings Site settings.
	 * @return list<array> Objects.
	 */
	public static function objects( WP_Post $post, array $settings ): array {
		$custom = self::custom_data( $post );
		if ( $custom ) {
			return $custom;
		}
		$data = self::build_data( $post, $settings );
		return $data ? array( $data ) : array();
	}

	/**
	 * Encode one object safely for a script element.
	 *
	 * @param array $data Object.
	 */
	public static function encode( array $data ): string {
		return '<script type="application/ld+json">' . self::json( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>';
	}

	/**
	 * Validate and re-encode custom JSON-LD text.
	 *
	 * @param string $raw Submitted text.
	 */
	public static function canonical_custom( string $raw ): ?string {
		$raw = trim( $raw );
		if ( '' === $raw || strlen( $raw ) > 100000 ) {
			return null;
		}
		$decoded = json_decode( $raw, true, 20 );
		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) || ! $decoded ) {
			return null;
		}
		$encoded = self::json( $decoded, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		return is_string( $encoded ) ? $encoded : null;
	}

	/**
	 * Find repeated entry kinds inside custom JSON-LD.
	 *
	 * @param WP_Post $post Page.
	 * @return list<string> Duplicate types.
	 */
	public static function duplicates( WP_Post $post ): array {
		$counts = array();
		$walk   = static function ( mixed $node ) use ( &$walk, &$counts ): void {
			if ( ! is_array( $node ) ) {
				return;
			}
			if ( isset( $node['@type'] ) ) {
				foreach ( (array) $node['@type'] as $type ) {
					if ( is_string( $type ) && '' !== $type ) {
						$counts[ $type ] = (int) ( $counts[ $type ] ?? 0 ) + 1;
					}
				}
			}
			foreach ( $node as $key => $value ) {
				if ( '@type' !== $key && is_array( $value ) ) {
					$walk( $value );
				}
			}
		};
		foreach ( self::custom_data( $post ) as $object ) {
			$walk( $object );
		}
		return array_values( array_keys( array_filter( $counts, static fn( int $count ): bool => $count > 1 ) ) );
	}

	/**
	 * Strip markup with a WordPress or plain PHP fallback.
	 *
	 * @param string $value Text.
	 */
	private static function strip( string $value ): string {
		if ( function_exists( 'wp_strip_all_tags' ) ) {
			return wp_strip_all_tags( $value );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Fallback when WordPress is not loaded.
		return strip_tags( $value );
	}

	/**
	 * Clean a web address with a WordPress or plain PHP fallback.
	 *
	 * @param string $value Address.
	 */
	private static function clean_url( string $value ): string {
		if ( function_exists( 'esc_url_raw' ) ) {
			$url = esc_url_raw( $value, array( 'http', 'https' ) );
			return '' === $url || strlen( $url ) > 2048 ? '' : $url;
		}
		if ( strlen( $value ) > 2048 || ! filter_var( $value, FILTER_VALIDATE_URL ) || 1 !== preg_match( '/\Ahttps?:\/\//i', $value ) ) {
			return '';
		}
		return $value;
	}

	/**
	 * Encode JSON with a WordPress or plain PHP fallback.
	 *
	 * @param mixed $data  Data.
	 * @param int   $flags Encoding flags.
	 */
	private static function json( mixed $data, int $flags ): string {
		if ( function_exists( 'wp_json_encode' ) ) {
			$encoded = wp_json_encode( $data, $flags );
			return is_string( $encoded ) ? $encoded : '';
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Fallback when WordPress is not loaded.
		$encoded = json_encode( $data, $flags );
		return is_string( $encoded ) ? $encoded : '';
	}
}
