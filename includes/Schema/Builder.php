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
		if ( 1 !== preg_match( '/\A(\d{4}-\d{2}-\d{2})T(\d{2}):(\d{2})(?::[0-5]\d)?\z/', $value, $parts ) ) {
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
		return Templates::available()[ self::selected_id( $post, $settings ) ] ?? null;
	}

	/**
	 * Identify the owner of legacy data even while a template is unavailable.
	 *
	 * @param WP_Post $post Page.
	 * @param array   $settings Site settings.
	 */
	private static function selected_id( WP_Post $post, array $settings ): string {
		$chosen = (string) get_post_meta( $post->ID, self::META_TEMPLATE, true );
		return '' === $chosen ? self::auto_template( $post, $settings ) : $chosen;
	}

	/**
	 * Match the site's topics when no explicit choice applies.
	 *
	 * @param WP_Post $post Page.
	 * @param array   $settings Site settings.
	 */
	public static function auto_template( WP_Post $post, array $settings ): string {
		return Templates::match_template( $post, (array) ( $settings['schema']['publish'] ?? Options::topics() ) );
	}

	/**
	 * Keep older flat data with its original template before a switch.
	 *
	 * @param WP_Post $post Page.
	 * @param array   $settings Site settings.
	 */
	public static function migrate_answers( WP_Post $post, array $settings ): void {
		$id = self::selected_id( $post, $settings );
		if ( ! Templates::get( $id ) ) {
			return;
		}
		foreach ( array( self::META_VALUES, self::META_MAP ) as $key ) {
			$stored = get_post_meta( $post->ID, $key, true );
			if ( is_array( $stored ) && ! isset( $stored['_templates'] ) ) {
				self::store( $post, $key, $id, $stored );
			}
		}
	}

	/**
	 * Save only this template, retaining the others for future edits.
	 *
	 * @param WP_Post $post Page.
	 * @param string  $key Metadata key.
	 * @param string  $id Template.
	 * @param array   $answers Sanitized answers.
	 */
	private static function store( WP_Post $post, string $key, string $id, array $answers ): void {
		$stored      = get_post_meta( $post->ID, $key, true );
		$sets        = (array) ( $stored['_templates'] ?? array() );
		$sets[ $id ] = $answers;
		$sets        = array_filter( $sets );
		if ( $sets ) {
			update_post_meta( $post->ID, $key, wp_slash( array( '_templates' => $sets ) ) );
		} else {
			delete_post_meta( $post->ID, $key );
		}
	}

	/**
	 * Read answers for a template.
	 *
	 * @param WP_Post     $post Page.
	 * @param string      $id Template.
	 * @param string|null $active Active template for legacy editor data.
	 */
	public static function answers( WP_Post $post, string $id, ?string $active = null ): array {
		return self::stored_values( $post, $id, self::META_VALUES, null === $active || $active === $id );
	}

	/**
	 * Replace one template's answers.
	 *
	 * @param WP_Post $post Page.
	 * @param string  $id Template.
	 * @param array   $values Clean answers.
	 */
	public static function save_answers( WP_Post $post, string $id, array $values ): void {
		self::store( $post, self::META_VALUES, $id, $values );
	}

	/**
	 * Read mappings for a template.
	 *
	 * @param WP_Post     $post Page.
	 * @param string      $id Template.
	 * @param string|null $active Active template for legacy editor data.
	 */
	public static function mappings( WP_Post $post, string $id, ?string $active = null ): array {
		return self::stored_values( $post, $id, self::META_MAP, null === $active || $active === $id );
	}

	/**
	 * Replace one template's mappings.
	 *
	 * @param WP_Post $post Page.
	 * @param string  $id Template.
	 * @param array   $values Clean mappings.
	 */
	public static function save_mappings( WP_Post $post, string $id, array $values ): void {
		self::store( $post, self::META_MAP, $id, $values );
	}

	/**
	 * Compatibility accessor for older callers. Read stored answers for a page.
	 *
	 * @param WP_Post $post Page.
	 * @param string  $id Template ID.
	 * @param string  $key Answer or mapping metadata.
	 * @param bool    $legacy Whether older flat answers belong to this template.
	 */
	public static function stored_values( WP_Post $post, string $id, string $key = self::META_VALUES, bool $legacy = true ): array {
		$stored = get_post_meta( $post->ID, $key, true );
		if ( ! is_array( $stored ) ) {
			return array();
		}
		if ( isset( $stored['_templates'] ) ) {
			return (array) ( $stored['_templates'][ $id ] ?? array() );
		}
		return $legacy ? $stored : array();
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
		$type  = (string) $field['type'];
		if ( '' !== $key ) {
			$mapped = self::format_answer( $field, self::mapped_value( $post, $key, $type ) );
			if ( '' !== $mapped && array() !== $mapped ) {
				return $mapped;
			}
		}
		return self::format_answer( $field, $value );
	}

	/**
	 * Resolve a public field, including saved titles and compact dates.
	 *
	 * @param WP_Post $post Page.
	 * @param string  $key  Mapping.
	 * @param string  $type Input type.
	 */
	private static function mapped_value( WP_Post $post, string $key, string $type ): mixed {
		if ( str_starts_with( $key, 'entity:' ) ) {
			return Entities::title( (int) substr( $key, 7 ) );
		}
		if ( str_starts_with( $key, 'field_' ) && function_exists( 'acf_get_field' ) ) {
			$acf = acf_get_field( $key );
			$key = is_array( $acf ) ? (string) ( $acf['name'] ?? '' ) : $key;
		}
		$meta = '' !== $key && ! is_protected_meta( $key, 'post' ) ? get_post_meta( $post->ID, $key, true ) : '';
		if ( in_array( $type, array( 'date', 'datetime' ), true ) && is_string( $meta ) && preg_match( '/^(\d{4})(\d\d)(\d\d)$/D', $meta, $date ) ) {
			return $date[1] . '-' . $date[2] . '-' . $date[3];
		}
		return $meta;
	}

	/**
	 * Check both the input type and the target property's format.
	 *
	 * @param array $field Field definition.
	 * @param mixed $value Raw answer.
	 */
	private static function format_answer( array $field, mixed $value ): string|array {
		$clean  = self::sanitize_value( $field['type'], $value );
		$format = self::rules()['formats'][ $field['property'] ] ?? '';
		if ( 'duration' === $format ) {
			if ( preg_match( '/^(\d+)\s*(hours?|hrs?|minutes?|mins?|seconds?|secs?)$/iD', (string) $clean, $duration ) ) {
				return 'PT' . $duration[1] . strtoupper( $duration[2][0] );
			}
			return preg_match( '/^PT(?=\d)(?:\d+H)?(?:\d+M)?(?:\d+S)?$/iD', (string) $clean ) ? strtoupper( $clean ) : '';
		}
		if ( 'price' === $format && ! preg_match( '/^\d+(?:\.\d+)?$/D', (string) $clean ) ) {
			return '';
		}
		if ( 'currency' === $format ) {
			return preg_match( '/^[a-z]{3}$/iD', (string) $clean ) ? strtoupper( $clean ) : '';
		}
		return $clean;
	}

	/**
	 * Effective answers for a template.
	 *
	 * @param WP_Post $post     Page.
	 * @param array   $template Template.
	 * @return array<string, mixed> Answers keyed by field id.
	 */
	public static function values( WP_Post $post, array $template ): array {
		$stored = self::answers( $post, $template['id'] );
		$map    = self::mappings( $post, $template['id'] );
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
		$decoded = json_decode( (string) self::canonical_custom( $raw ), true, 20 );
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
		if ( 'none' === get_post_meta( $post->ID, self::META_TEMPLATE, true ) ) {
			return array();
		}
		$custom = self::custom_data( $post );
		if ( $custom ) {
			return array_values( array_unique( $custom, SORT_REGULAR ) );
		}
		// Every template needs answers. Avoid reading template files on untouched pages.
		if ( ! get_post_meta( $post->ID, self::META_VALUES, true ) && ! get_post_meta( $post->ID, self::META_MAP, true ) ) {
			return array();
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
		$list    = array_is_list( $decoded );
		$objects = $list ? $decoded : array( $decoded );
		foreach ( $objects as &$object ) {
			if ( ! is_array( $object ) || ! self::valid_contexts( $object ) || ! self::valid_node( $object ) ) {
				return null;
			}
			$object['@context'] ??= 'https://schema.org';
		}
		unset( $object );
		$encoded = self::json( $list ? $objects : $objects[0], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		return '' !== $encoded && strlen( $encoded ) <= 100000 ? $encoded : null;
	}

	/** Load the property formats and supported contexts once per request. */
	private static function rules(): array {
		static $rules;
		return $rules ??= require dirname( __DIR__, 2 ) . '/data/schema-rules.php';
	}

	/**
	 * Check contexts even inside lists and embedded properties.
	 *
	 * @param array $node Decoded object or list.
	 */
	private static function valid_contexts( array $node ): bool {
		if ( array_key_exists( '@context', $node ) && ! in_array( $node['@context'], self::rules()['contexts'], true ) ) {
			return false;
		}
		foreach ( $node as $child ) {
			if ( is_array( $child ) && ! self::valid_contexts( $child ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Require typed objects or a graph of typed objects.
	 *
	 * @param array $node Submitted object.
	 */
	private static function valid_node( array $node ): bool {

		if ( array_key_exists( '@graph', $node ) ) {
			if ( ! is_array( $node['@graph'] ) || ! array_is_list( $node['@graph'] ) || ! $node['@graph'] ) {
				return false;
			}
			foreach ( $node['@graph'] as $child ) {
				if ( ! is_array( $child ) || ! self::valid_node( $child ) ) {
					return false;
				}
			}
			if ( ! isset( $node['@type'] ) ) {
				return true;
			}
		}
		$types = (array) ( $node['@type'] ?? array() );
		foreach ( $types as $type ) {
			if ( ! is_string( $type ) || '' === trim( $type ) ) {
				return false;
			}
		}
		return ! empty( $types ) && array_is_list( $types );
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
			foreach ( $node['@graph'] ?? array() as $child ) {
				$walk( $child );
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
		if ( ! preg_match( '~^https?://[^/\s]+~i', $value ) ) {
			return '';
		}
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
