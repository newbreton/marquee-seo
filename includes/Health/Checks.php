<?php
/**
 * Site checks using only local WordPress resources.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Health;

use FlagshipSEO\Html;
use FlagshipSEO\Sitemaps\Health as Sitemap;

/** Diagnostics report observed output without guessing who generated it. */
final class Checks {
	/**
	 * Build a check keyed by its stable task ID.
	 *
	 * @param string $severity Result.
	 * @param string $detail Optional evidence.
	 */
	private static function result( string $severity, string $detail = '' ): array {
		return array(
			'severity' => $severity,
			'detail'   => $detail,
		);
	}

	/** Evaluate native site settings. */
	public static function local(): array {
		$title   = trim( (string) get_option( 'blogname' ) );
		$tagline = trim( (string) get_option( 'blogdescription' ) );
		$https   = 'https' === wp_parse_url( home_url( '/' ), PHP_URL_SCHEME ) && 'https' === wp_parse_url( site_url( '/' ), PHP_URL_SCHEME );
		return array(
			'visibility' => self::result( (int) get_option( 'blog_public' ) ? 'pass' : 'critical' ),
			'identity'   => self::result( '' !== $title && '' !== $tagline ? 'pass' : 'warning' ),
			'https'      => self::result( $https ? 'pass' : 'critical' ),
		);
	}

	/** Check the core sitemap index using the existing local XML validator. */
	public static function sitemap(): array {
		$index = Sitemap::read( (string) get_sitemap_url( 'index' ), true );
		return self::result( isset( $index['error'] ) ? 'critical' : 'pass', isset( $index['error'] ) ? wp_strip_all_tags( $index['error'] ) : '' );
	}

	/**
	 * Read a fixed local resource without following redirects.
	 *
	 * @param string $url Site-owned URL.
	 */
	private static function fetch( string $url ): array {
		$limit    = 2 * MB_IN_BYTES;
		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 5,
				'redirection'         => 0,
				'limit_response_size' => $limit,
			)
		);
		$status   = (int) wp_remote_retrieve_response_code( $response );
		$body     = wp_remote_retrieve_body( $response );
		return array( $status, strlen( $body ) < $limit ? $body : null );
	}

	/** Evaluate homepage reachability, metadata and canonical alignment. */
	public static function homepage(): array {
		$home                  = home_url( '/' );
		list( $status, $body ) = self::fetch( $home );
		if ( 200 !== $status || ! $body || ( false === stripos( $body, '<html' ) && false === stripos( $body, '<head' ) && false === stripos( $body, '<body' ) && false === stripos( $body, '<meta' ) && false === stripos( $body, '<link' ) ) ) {
			return array(
				'homepage'   => self::result( 'critical', $status ? 'HTTP ' . $status : '' ),
				'duplicates' => self::result( 'unknown' ),
				'canonical'  => self::result( 'unknown' ),
			);
		}
		$tags      = Html::head_occurrences( $body );
		$repeated  = array_keys( array_filter( $tags, static fn( $entries ) => count( $entries ) > 1 ) );
		$canonical = $tags['canonical'][0] ?? '';
		$valid     = '' !== $canonical && self::same_page( $canonical, $home );
		return array(
			'homepage'   => self::result( 'pass' ),
			'duplicates' => self::result( $repeated ? 'warning' : 'pass', implode( ', ', $repeated ) ),
			'canonical'  => self::result( $valid ? 'pass' : 'warning', $valid ? '' : mb_substr( $canonical, 0, 300 ) ),
		);
	}

	/**
	 * Compare normalized URL components without making a request to the canonical.
	 *
	 * @param string $canonical Advertised homepage URL.
	 * @param string $home Configured site homepage.
	 */
	public static function same_page( string $canonical, string $home ): bool {
		$normalize = static function ( $url ) {
			$parts = wp_parse_url( $url );
			if ( ! isset( $parts['host'], $parts['scheme'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
				return null;
			}
			$scheme = strtolower( $parts['scheme'] );
			return array(
				$scheme,
				strtolower( $parts['host'] ),
				$parts['port'] ?? ( 'https' === $scheme ? 443 : 80 ),
				rtrim( $parts['path'] ?? '', '/' ),
				$parts['query'] ?? '',
			);
		};
		if ( '' === trim( $canonical ) ) {
			return false;
		}
		$target = $normalize( \WP_Http::make_absolute_url( $canonical, $home ) );
		return null !== $target && $target === $normalize( $home );
	}

	/** Return the robots URL at the origin root, including subdirectory sites. */
	public static function robots_url(): string {
		$home = wp_parse_url( home_url( '/' ) );
		return $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) . '/robots.txt';
	}

	/** Probe public entry points and recent published content. */
	public static function robots(): array {
		list( $status, $body ) = self::fetch( self::robots_url() );
		if ( 404 === $status || 410 === $status ) {
			return self::result( 'pass' );
		}
		if ( 200 !== $status || null === $body || false !== stripos( $body, '<html' ) ) {
			return self::result( 'unknown', $status ? 'HTTP ' . $status : '' );
		}
		$urls = array( home_url( '/' ), get_sitemap_url( 'index' ), content_url( 'uploads/' ) );
		foreach ( array( 'post', 'page' ) as $type ) {
			$posts = get_posts(
				array(
					'post_type'    => $type,
					'numberposts'  => 5,
					'has_password' => false,
					'post_status'  => 'publish',
				)
			);
			foreach ( $posts as $post ) {
				$urls[] = get_permalink( $post );
			}
		}
		$paths = array();
		foreach ( array_filter( $urls ) as $url ) {
			$parts = wp_parse_url( $url );
			if ( ( $parts['host'] ?? '' ) === wp_parse_url( home_url(), PHP_URL_HOST ) ) {
				$paths[] = ( $parts['path'] ?? '/' ) . ( isset( $parts['query'] ) ? '?' . $parts['query'] : '' );
			}
		}
		$blocked = Robots::blocked( $body, array_unique( $paths ) );
		return self::result( '' === $blocked ? 'pass' : 'critical', $blocked );
	}
}
