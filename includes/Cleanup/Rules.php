<?php
/**
 * Cleanup settings and bounded pattern matching.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Cleanup;

/** Store editable lists as newline-separated strings in the shared option. */
final class Rules {
	public const REL    = array( 'nofollow', 'sponsored', 'ugc' );
	private const FLAGS = array( 'replytocom', 'generator', 'shortlinks', 'rsd', 'wlw', 'emoji', 'comment_feeds', 'search', 'rss', 'new_tab', 'full_page' );

	/**
	 * Validate saved fields without enabling features on upgrade.
	 *
	 * @param mixed $raw Stored or submitted settings.
	 */
	public static function settings( mixed $raw ): array {
		$raw = is_array( $raw ) ? $raw : array();
		$out = array();
		foreach ( array_merge( self::FLAGS, self::REL ) as $flag ) {
			$out[ $flag ] = in_array( $raw[ $flag ] ?? false, array( true, 1, '1' ), true );
		}
		$out['attachments'] = in_array( $raw['attachments'] ?? '', array( 'parent', 'file' ), true ) ? $raw['attachments'] : '';
		$out['footer']      = self::plain( $raw['footer'] ?? '', 500 );
		foreach ( array( 'patterns', 'nofollow_domains', 'sponsored_domains', 'ugc_domains' ) as $key ) {
			$lines = array();
			$value = is_string( $raw[ $key ] ?? null ) ? $raw[ $key ] : '';
			foreach ( preg_split( '/\r\n?|\n/', $value, 201 ) as $line ) {
				if ( 'patterns' === $key ) {
					$line = self::plain( $line, 200 );
					if ( '' === trim( $line, "* \t" ) ) {
						continue;
					}
				} else {
					$line = self::domain( trim( $line ) );
					if ( '' === $line ) {
						continue;
					}
				}
				$lines[ $line ] = $line;
				if ( 200 === count( $lines ) ) {
					break;
				}
			}
			$out[ $key ] = implode( "\n", $lines );
		}
		return $out;
	}

	/**
	 * Preserve percent-delimited tokens while removing markup and control characters.
	 *
	 * @param mixed $value Submitted value.
	 * @param int   $limit Character limit.
	 */
	private static function plain( mixed $value, int $limit ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$text = trim( preg_replace( '/[\x00-\x1f\x7f]+/', ' ', wp_strip_all_tags( wp_check_invalid_utf8( $value ) ) ) );
		return mb_strlen( $text, 'UTF-8' ) > $limit ? '' : $text;
	}

	/**
	 * Only accept DNS names. Ignore ambiguous hosts, numeric addresses and URLs.
	 *
	 * @param string $name Candidate host.
	 */
	public static function domain( string $name ): string {
		$name = strtolower( rtrim( $name, '.' ) );
		if ( ! str_contains( $name, '.' ) || ! filter_var( $name, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME ) || ! preg_match( '/\.[a-z][a-z0-9-]*$/D', $name ) ) {
			return '';
		}
		return $name;
	}

	/**
	 * Match literal fragments in order with an optional wildcard between them.
	 *
	 * @param string $query Search terms.
	 * @param string $patterns Validated pattern list.
	 */
	public static function blocked( string $query, string $patterns ): bool {
		$lower = static fn( $text ) => function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
		$query = $lower( $query );
		foreach ( explode( "\n", $patterns ) as $pattern ) {
			$offset = 0;
			foreach ( explode( '*', $lower( $pattern ) ) as $part ) {
				if ( '' === $part ) {
					continue;
				}
				$found = strpos( $query, $part, $offset );
				if ( false === $found ) {
					continue 2;
				}
				$offset = $found + strlen( $part );
			}
			if ( $offset ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Strip only the reply parameter, retaining the original encoding and duplicate keys.
	 *
	 * @param string $uri Site request path and query.
	 */
	public static function reply_target( string $uri ): string {
		if ( ! str_starts_with( $uri, '/' ) || str_starts_with( $uri, '//' ) || preg_match( '/[\x00-\x20\x7f\\\\#]/', $uri ) || ! str_contains( $uri, '?' ) ) {
			return '';
		}
		list( $path, $query ) = explode( '?', $uri, 2 );
		$parts                = explode( '&', $query );
		$keep                 = array_filter( $parts, static fn( $pair ) => 'replytocom' !== urldecode( explode( '=', $pair, 2 )[0] ) );
		if ( $keep === $parts ) {
			return '';
		}
		$query = trim( implode( '&', $keep ), '&' );
		return $path . ( '' === $query ? '' : '?' . $query );
	}
}
