<?php
/**
 * JSON schema template definitions. @package FlagshipSEO
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Schema;

use FlagshipSEO\UX\Copy;
use FlagshipSEO\Woo\Options as WooOptions;
use WP_Post;

/** Load validated templates and match pages automatically. */
final class Templates {

	/**
	 * Cached templates.
	 *
	 * @var array|null
	 */
	private static ?array $cache = null;

	/**
	 * Whether WooCommerce already provides product data.
	 */
	public static function woocommerce_active(): bool {
		return WooOptions::active();
	}

	/**
	 * Validate one template definition.
	 *
	 * @param mixed $raw Decoded JSON.
	 */
	private static function valid( mixed $raw ): bool {
		if ( ! is_array( $raw ) || ! is_string( $raw['id'] ?? null ) || ! is_string( $raw['type'] ?? null ) || empty( $raw['fields'] ) || ! is_array( $raw['fields'] ) ) {
			return false;
		}
		foreach ( $raw['fields'] as $field ) {
			if ( ! is_array( $field ) || ! is_string( $field['id'] ?? null ) || ! is_string( $field['property'] ?? null ) || ! is_string( $field['type'] ?? null ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Load all templates with copy labels.
	 *
	 * @return array<string, array> Templates keyed by id.
	 */
	public static function all(): array {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$dir   = dirname( __DIR__, 2 ) . '/data/schema-templates';
		$list  = array();
		$files = glob( $dir . '/*.json' );
		foreach ( is_array( $files ) ? $files : array() as $file ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local template file.
			$raw = json_decode( (string) file_get_contents( $file ), true );
			if ( ! self::valid( $raw ) ) {
				continue;
			}
			$id           = (string) $raw['id'];
			$raw['label'] = Copy::text( 'schema.tpl-' . $id . '.label' );
			$raw['desc']  = Copy::text( 'schema.tpl-' . $id . '.desc' );
			foreach ( $raw['fields'] as &$field ) {
				$copy              = Copy::get( 'schema.tpl-' . $id . '.fields.' . $field['id'] . '.label' );
				$field['required'] = ! empty( $field['required'] );
				$field['label']    = (string) ( $copy['label'] ?? '' );
				$field['help']     = (string) ( $copy['help'] ?? '' );
			}
			unset( $field );
			$list[ $id ] = $raw;
		}
		ksort( $list );
		self::$cache = $list;
		return $list;
	}

	/**
	 * One template by id.
	 *
	 * @param string $id Template id.
	 */
	public static function get( string $id ): ?array {
		return self::all()[ $id ] ?? null;
	}

	/**
	 * Templates offered in the editor for this site.
	 *
	 * @return array<string, array> Available templates.
	 */
	public static function available(): array {
		$list = self::all();
		if ( self::woocommerce_active() ) {
			unset( $list['product'] );
		}
		return $list;
	}

	/**
	 * Detect a template from the page type, address and terms.
	 *
	 * @param WP_Post $post    Page.
	 * @param array   $publish Chosen topics.
	 */
	public static function match_template( WP_Post $post, array $publish ): string {
		$enabled = array();
		foreach ( $publish as $topic => $on ) {
			if ( $on ) {
				foreach ( Options::templates_for( (string) $topic ) as $id ) {
					$enabled[ $id ] = true;
				}
			}
		}
		if ( ! $enabled ) {
			return '';
		}
		$terms = array();
		foreach ( get_object_taxonomies( $post->post_type ) as $taxonomy ) {
			if ( ! is_taxonomy_viewable( $taxonomy ) ) {
				continue;
			}
			$found = get_the_terms( $post, $taxonomy );
			foreach ( is_array( $found ) ? $found : array() as $term ) {
				if ( $term instanceof \WP_Term ) {
					$terms[] = strtolower( $term->name );
					$terms[] = strtolower( $term->slug );
				}
			}
		}
		$haystack = strtolower( str_replace( '_', '-', $post->post_type . ' ' . $post->post_name ) );
		foreach ( array_keys( $enabled ) as $id ) {
			if ( 'product' === $id && self::woocommerce_active() ) {
				continue;
			}
			$template = self::get( $id );
			if ( ! $template ) {
				continue;
			}
			foreach ( (array) ( $template['match'] ?? array() ) as $needle ) {
				$needle = strtolower( (string) $needle );
				if ( '' === $needle ) {
					continue;
				}
				if ( in_array( $needle, $terms, true ) || preg_match( '/(?:^|[^a-z0-9])' . preg_quote( $needle, '/' ) . '(?:$|[^a-z0-9])/', $haystack ) ) {
					return $id;
				}
			}
		}
		return '';
	}
}
