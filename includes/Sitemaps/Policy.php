<?php
/**
 * Shared sitemap visibility rules.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Sitemaps;

/** Normalize settings and limit WordPress provider queries. */
final class Policy {
	/**
	 * Validate global choices. Missing types inherit WordPress defaults.
	 *
	 * @param mixed $raw Submitted settings.
	 */
	public static function settings( mixed $raw ): array {
		$result = array(
			'posts'      => array(),
			'taxonomies' => array(),
			'authors'    => true,
			'exclude'    => '',
		);
		if ( ! is_array( $raw ) ) {
			return $result;
		}
		foreach ( array( 'posts', 'taxonomies' ) as $group ) {
			foreach ( (array) ( $raw[ $group ] ?? array() ) as $key => $value ) {
				if ( preg_match( '/^[a-z0-9_-]{1,32}$/D', (string) $key ) ) {
					$result[ $group ][ $key ] = in_array( $value, array( true, 1, '1' ), true );
				}
			}
		}
		$result['authors'] = in_array( $raw['authors'] ?? true, array( true, 1, '1' ), true );
		if ( is_string( $raw['exclude'] ?? null ) ) {
			$urls = array();
			foreach ( preg_split( '/\R/', $raw['exclude'] ) as $line ) {
				$url = trim( $line );
				if ( preg_match( '#^https?://#i', $url ) ) {
					$url = esc_url_raw( $url, array( 'http', 'https' ) );
					if ( $url ) {
						$urls[] = $url;
					}
				}
			}
			$result['exclude'] = implode( "\n", array_unique( $urls ) );
		}
		return $result;
	}

	/**
	 * Preserve other plugins' meta conditions, including OR groups.
	 *
	 * @param array $args Core query arguments.
	 * @param bool  $posts Whether passwords apply.
	 */
	public static function query( array $args, bool $posts = false ): array {
		if ( $posts ) {
			$args['has_password'] = false;
		}
		$visible = array(
			'relation' => 'OR',
			array(
				'key'     => '_mrqseo_noindex',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => '_mrqseo_noindex',
				'compare' => 'IN',
				'value'   => array( '', '0', 'false' ),
			),
		);
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Restrict the native sitemap count and page together.
		$args['meta_query'] = empty( $args['meta_query'] ) ? $visible : array(
			'relation' => 'AND',
			$args['meta_query'],
			$visible,
		);
		return $args;
	}

	/**
	 * Match complete URLs without distinguishing fragments or trailing slashes.
	 *
	 * @param string $url Sitemap location.
	 */
	public static function key( string $url ): string {
		$parts = explode( '?', explode( '#', $url, 2 )[0], 2 );
		return rtrim( $parts[0], '/' ) . ( isset( $parts[1] ) ? '?' . $parts[1] : '' );
	}

	/**
	 * Drop whole entries, including core's special homepage entry.
	 *
	 * @param array  $entries Provider results.
	 * @param string $exclude Saved URLs.
	 */
	public static function filter( array $entries, string $exclude ): array {
		$excluded = array_fill_keys( array_map( array( self::class, 'key' ), explode( "\n", $exclude ) ), true );
		$result   = array();
		foreach ( $entries as $entry ) {
			$url = $entry['loc'] ?? '';
			if ( $url && ! isset( $excluded[ self::key( $url ) ] ) && ! apply_filters( 'mrqseo_sitemap_is_redirected', false, $url ) ) {
				$result[] = $entry;
			}
		}
		return $result;
	}
}
