<?php
/**
 * Validation and matching for site-relative redirect rules.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Redirects;

use FlagshipSEO\UX\Copy;

use InvalidArgumentException;

/** Keep the active rules indexed by canonical source path. */
final class Rules {
	/**
	 * Resolve local WordPress post aliases only for an actual match or edit.
	 *
	 * @param array $rules Indexed redirects.
	 * @param array $rule  Selected rule.
	 */
	public static function canonical_conflict( array $rules, array $rule ): bool {
		if ( ! $rule['target'] || ! function_exists( 'url_to_postid' ) || ! get_option( 'permalink_structure' ) ) {
			return false;
		}
		$target = home_url( $rule['target'] );
		$id     = url_to_postid( $target );
		$url    = $id ? get_permalink( $id ) : false;
		if ( ! $url || $target === $url ) {
			return false;
		}
		$path = self::path( $url, home_url( '/' ) );
		return null !== $path && null !== self::match( $rules, $path );
	}

	public const CODES = array( 301, 302, 307, 308, 410 );

	/**
	 * Accept paths relative to the public home or full URLs under that home.
	 * Never use the incoming Host header to construct the destination.
	 *
	 * @param mixed  $value Path or URL.
	 * @param string $home  Public home URL with trailing slash.
	 */
	public static function path( mixed $value, string $home = '' ): ?string {
		if ( ! is_string( $value ) ) {
			return null;
		}
		$value = trim( $value );
		if ( '' !== $home && str_starts_with( $value, $home ) ) {
			$value = '/' . substr( $value, strlen( $home ) );
		}
		if ( ! str_starts_with( $value, '/' ) || strlen( $value ) > 2048 || preg_match( '~[\x00-\x20\x7f\\\\#<>"\x27]|%(?![a-f0-9]{2})|%(?:0[ad]|00|5c)~i', $value ) ) {
			return null;
		}
		$parts = explode( '?', $value, 2 );
		if ( str_contains( $parts[0], '//' ) || preg_match( '/%(?:2f|25)/i', $parts[0] ) ) {
			return null;
		}
		$path = implode( '/', array_map( static fn( $part ) => rawurlencode( rawurldecode( $part ) ), explode( '/', $parts[0] ) ) );
		if ( preg_match( '~/(?:\.|\.\.)(?:/|$)~', $path ) ||
			preg_match( '~^/(?:wp-admin|wp-json|wp-login\.php|wp-cron\.php|xmlrpc\.php|robots\.txt|llms\.txt|wp-sitemap[^/]*)(?:/|$)~i', $path ) ) {
			return null;
		}
		$query = $parts[1] ?? '';
		if ( preg_match( '/(?:^|&)(?:rest_route|sitemap|sitemap-stylesheet|preview|_wpnonce)(?:=|&|$)/i', $query ) ) {
			return null;
		}
		$result = $path . ( '' === $query ? '' : '?' . $query );
		return strlen( $result ) <= 2048 ? $result : null;
	}

	/**
	 * Normalize a trailing slash for matching, preserving destination spelling.
	 *
	 * @param string $path Validated path.
	 */
	public static function key( string $path ): string {
		$parts = explode( '?', $path, 2 );
		$base  = rtrim( $parts[0], '/' );
		return ( '' === $base ? '/' : $base ) . ( isset( $parts[1] ) ? '?' . $parts[1] : '' );
	}

	/**
	 * Prefer an exact query match, then a path-only rule.
	 *
	 * @param array  $rules Validated source map.
	 * @param string $path Site-relative request path.
	 */
	public static function match( array $rules, string $path ): ?array {
		$key = self::key( $path );
		foreach ( array( $key, explode( '?', $key, 2 )[0] ) as $candidate ) {
			if ( ! empty( $rules[ $candidate ]['enabled'] ) ) {
				$rule = self::rule( $rules[ $candidate ], '' );
				if ( $rule && $rule['enabled'] && $rule['source'] === $candidate ) {
					return $rule;
				}
			}
		}
		return null;
	}

	/**
	 * Validate a stored or submitted rule.
	 *
	 * @param mixed  $raw  Incoming fields.
	 * @param string $home Optional absolute URL prefix.
	 */
	private static function rule( mixed $raw, string $home ): ?array {
		if ( ! is_array( $raw ) ) {
			return null;
		}
		$source = self::path( $raw['source'] ?? null, $home );
		$code   = $raw['code'] ?? null;
		if ( is_string( $code ) && ctype_digit( $code ) ) {
			$code = (int) $code;
		}
		$target = 410 === $code ? '' : self::path( $raw['target'] ?? null, $home );
		if ( null === $source || '/' === $source || null === $target || ! in_array( $code, self::CODES, true ) ) {
			return null;
		}
		return array(
			'source'  => self::key( $source ),
			'target'  => $target,
			'code'    => $code,
			'enabled' => in_array( $raw['enabled'] ?? false, array( true, 1, '1' ), true ),
		);
	}

	/**
	 * Sanitize persisted values. Drop unsafe edges even on programmatic imports.
	 *
	 * @param mixed $raw Stored configuration.
	 */
	public static function normalize( mixed $raw ): array {
		$rules = array();
		foreach ( is_array( $raw ) ? $raw : array() as $row ) {
			$rule = self::rule( $row, '' );
			if ( $rule ) {
				$rules[ $rule['source'] ] = $rule;
			}
		}
		foreach ( $rules as $key => $rule ) {
			if ( $rule['enabled'] && '' !== $rule['target'] && self::match( $rules, $rule['target'] ) ) {
				$rules[ $key ]['enabled'] = false;
			}
		}
		return $rules;
	}

	/**
	 * Apply one Settings API form without replacing other rows.
	 *
	 * @param array  $rules Current rules.
	 * @param mixed  $input Submitted operation.
	 * @param string $home  Site home URL.
	 * @throws InvalidArgumentException When the proposed change is invalid.
	 */
	public static function change( array $rules, mixed $input, string $home ): array {
		$action = $input['operation'] ?? '';
		if ( ! is_array( $input ) || ! in_array( $action, array( 'add', 'update', 'delete' ), true ) ) {
			throw new InvalidArgumentException( esc_html( Copy::text( 'redirects.invalid' ) ) );
		}
		if ( 'add' !== $action ) {
			$original = self::path( $input['original'] ?? null );
			if ( ! isset( $rules[ $original ] ) || ( $input['revision'] ?? '' ) !== self::revision( $rules[ $original ] ) ) {
				throw new InvalidArgumentException( esc_html( Copy::text( 'redirects.stale' ) ) );
			}
			unset( $rules[ $original ] );
			if ( 'delete' === $action ) {
				return $rules;
			}
		}
		$rule = self::rule( $input, $home );
		if ( ! $rule ) {
			throw new InvalidArgumentException( esc_html( Copy::text( 'redirects.unsafe' ) ) );
		}
		if ( isset( $rules[ $rule['source'] ] ) ) {
			throw new InvalidArgumentException( esc_html( Copy::text( 'redirects.exists' ) ) );
		}
		$rules[ $rule['source'] ] = $rule;
		if ( $rule['enabled'] && self::canonical_conflict( $rules, $rule ) ) {
			throw new InvalidArgumentException( esc_html( Copy::text( 'redirects.back' ) ) );
		}
		if ( self::normalize( $rules ) !== $rules ) {
			throw new InvalidArgumentException( esc_html( Copy::text( 'redirects.loop' ) ) );
		}
		return $rules;
	}

	/**
	 * Detect edits made since the form was opened.
	 *
	 * @param array $rule Saved rule.
	 */
	public static function revision( array $rule ): string {
		return hash( 'sha256', implode( "\n", $rule ) );
	}
}
