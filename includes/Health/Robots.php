<?php
/**
 * Bounded robots.txt sampling for common search crawlers.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Health;

/** Evaluate allow and disallow rules with the most specific match first. */
final class Robots {
	/**
	 * Return the first blocked sample, or an empty string.
	 *
	 * @param string $body Plain robots.txt response.
	 * @param array  $paths Local paths including any query string.
	 */
	public static function blocked( string $body, array $paths ): string {
		$agents = array();
		$groups = array();
		$rules  = false;
		$bots   = require dirname( __DIR__, 2 ) . '/data/health-crawlers.php';
		foreach ( preg_split( '/\R/', ltrim( $body, "\xEF\xBB\xBF" ) ) as $line ) {
			$parts = explode( ':', explode( '#', $line, 2 )[0], 2 );
			if ( 2 !== count( $parts ) ) {
				continue;
			}
			$name  = strtolower( trim( $parts[0] ) );
			$value = trim( $parts[1] );
			if ( 'user-agent' === $name ) {
				if ( $rules ) {
					$agents = array();
					$rules  = false;
				}
				$agent = strtolower( $value );
				if ( in_array( $agent, $bots, true ) ) {
					$agents[ $agent ]   = true;
					$groups[ $agent ] ??= array();
				}
			} elseif ( 'disallow' === $name || 'allow' === $name ) {
				$rules = true;
				if ( '' !== $value && strlen( $value ) <= 2048 ) {
					foreach ( $agents as $agent => $unused ) {
						$groups[ $agent ][] = array( $value, 'allow' === $name );
					}
				}
			}
		}
		foreach ( $groups as $agent => $directives ) {
			foreach ( $paths as $path ) {
				$best    = -1;
				$allowed = true;
				foreach ( $directives as list( $pattern, $allow ) ) {
					$length = strlen( str_replace( '*', '', rtrim( $pattern, '$' ) ) );
					if ( ( $length > $best || ( $length === $best && $allow ) ) && self::matches( $pattern, $path ) ) {
						$best    = $length;
						$allowed = $allow;
					}
				}
				if ( ! $allowed ) {
					return $agent . ' ' . $path;
				}
			}
		}
		return '';
	}

	/**
	 * Match case-sensitive prefixes, wildcards and terminal dollar signs.
	 *
	 * @param string $pattern Robots path.
	 * @param string $path Requested path.
	 */
	private static function matches( string $pattern, string $path ): bool {
		$exact = str_ends_with( $pattern, '$' );
		$parts = explode( '*', $exact ? substr( $pattern, 0, -1 ) : $pattern );
		$start = array_shift( $parts );
		if ( ! str_starts_with( $path, $start ) ) {
			return false;
		}
		if ( ! $parts ) {
			return ! $exact || $path === $start;
		}
		$end    = $exact ? array_pop( $parts ) : '';
		$offset = strlen( $start );
		foreach ( $parts as $part ) {
			$position = strpos( $path, $part, $offset );
			if ( false === $position ) {
				return false;
			}
			$offset = $position + strlen( $part );
		}
		return strlen( $path ) >= $offset + strlen( $end ) && str_ends_with( $path, $end );
	}
}
