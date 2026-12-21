<?php
/**
 * Auto-link settings parsing.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\AutoLinks;

use FlagshipSEO\Settings;

/** Normalize rules, limits and exclusions without touching stored content. */
final class Options {

	/**
	 * Cached data file.
	 *
	 * @var array|null
	 */
	private static ?array $spec = null;

	/** Load defaults, limits and skipped tags from /data. */
	public static function spec(): array {
		return self::$spec ??= require dirname( __DIR__, 2 ) . '/data/auto-links.php';
	}

	/**
	 * Normalize one phrase for matching and storage.
	 *
	 * @param mixed $value Raw phrase.
	 */
	public static function phrase( mixed $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$clean = function_exists( 'wp_check_invalid_utf8' ) ? wp_check_invalid_utf8( $value ) : $value;
		// phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Fallback for unit tests without WordPress.
		$plain = function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( $clean ) : strip_tags( $clean );
		$text  = trim( preg_replace( '/[\s\p{Z}]+/u', ' ', $plain ) ?? '' );
		$max   = (int) ( self::spec()['phrase_length'] ?? 120 );
		return mb_substr( $text, 0, $max, 'UTF-8' );
	}

	/**
	 * Normalize one target address without database lookups.
	 *
	 * @param mixed $value Numeric page ID or site page address.
	 */
	public static function target( mixed $value ): string {
		if ( is_int( $value ) ) {
			$value = (string) $value;
		}
		if ( ! is_string( $value ) ) {
			return '';
		}
		$value = trim( $value );
		if ( '' === $value ) {
			return '';
		}
		if ( preg_match( '/^[1-9][0-9]{0,9}$/D', $value ) ) {
			return $value;
		}
		if ( preg_match( '/[\x00-\x1f]/', $value ) || str_contains( $value, '\\' ) ) {
			return '';
		}
		if ( preg_match( '#^https?://#i', $value ) ) {
			$home = wp_parse_url( home_url( '/' ) );
			$url  = wp_parse_url( $value );
			if ( isset( $url['user'] ) || ( $url['port'] ?? null ) !== ( $home['port'] ?? null ) || empty( $url['host'] ) || strtolower( (string) ( $url['host'] ?? '' ) ) !== strtolower( (string) ( $home['host'] ?? '' ) ) ) {
				return '';
			}
			$path = $url['path'] ?? '/';
			$base = rtrim( $home['path'] ?? '', '/' );
			if ( '' !== $base ) {
				if ( $path !== $base && ! str_starts_with( $path, $base . '/' ) ) {
					return '';
				}
				$path = substr( $path, strlen( $base ) );
			}
			$value = ( '' === $path ? '/' : $path ) . ( isset( $url['query'] ) ? '?' . $url['query'] : '' ) . ( isset( $url['fragment'] ) ? '#' . $url['fragment'] : '' );
		} elseif ( preg_match( '/^[a-z][a-z0-9+.-]*:/i', $value ) ) {
			return '';
		}
		if ( str_starts_with( $value, '//' ) ) {
			return '';
		}
		if ( ! str_starts_with( $value, '/' ) ) {
			$value = '/' . $value;
		}
		return strlen( $value ) <= 500 ? $value : '';
	}

	/**
	 * Parse the textarea or stored list into rules.
	 *
	 * @param mixed $raw Saved list or submitted text.
	 * @return list<array{phrase: string, target: string}> Rules.
	 */
	public static function rules( mixed $raw ): array {
		$lines = array();
		if ( is_string( $raw ) ) {
			$split = preg_split( '/\R/u', $raw );
			$lines = is_array( $split ) ? $split : array();
		} elseif ( is_array( $raw ) ) {
			$lines = $raw;
		}
		$rules = array();
		foreach ( $lines as $line ) {
			if ( is_array( $line ) ) {
				$phrase = self::phrase( $line['phrase'] ?? '' );
				$target = self::target( $line['target'] ?? '' );
			} elseif ( is_string( $line ) ) {
				$parts  = explode( '=', $line, 2 );
				$phrase = self::phrase( $parts[0] ?? '' );
				$target = self::target( $parts[1] ?? '' );
			} else {
				continue;
			}
			if ( '' === $phrase || '' === $target ) {
				continue;
			}
			$key = function_exists( 'mb_strtolower' ) ? mb_strtolower( $phrase, 'UTF-8' ) : strtolower( $phrase );
			if ( ! isset( $rules[ $key ] ) ) {
				$rules[ $key ] = array(
					'phrase' => $phrase,
					'target' => $target,
				);
			}
		}
		return array_values( $rules );
	}

	/**
	 * Parse the exclusion list into normalized phrases.
	 *
	 * @param mixed $raw Saved list or submitted text.
	 * @return list<string> Phrases.
	 */
	public static function excluded( mixed $raw ): array {
		if ( is_array( $raw ) ) {
			$lines = $raw;
		} elseif ( is_string( $raw ) ) {
			$split = preg_split( '/\R/u', $raw );
			$lines = is_array( $split ) ? $split : array();
		} else {
			$lines = array();
		}
		$list = array();
		foreach ( $lines as $line ) {
			$phrase = self::phrase( $line );
			if ( '' !== $phrase ) {
				$key = function_exists( 'mb_strtolower' ) ? mb_strtolower( $phrase, 'UTF-8' ) : strtolower( $phrase );
				if ( ! isset( $list[ $key ] ) ) {
					$list[ $key ] = $phrase;
				}
			}
		}
		return array_values( $list );
	}

	/**
	 * Clamp one limit to the data-file bounds.
	 *
	 * @param mixed  $value   Submitted limit.
	 * @param string $key     Limit key.
	 */
	private static function limit( mixed $value, string $key ): int {
		$spec  = self::spec();
		$min   = (int) $spec['limits'][ $key ][0];
		$max   = (int) $spec['limits'][ $key ][1];
		$value = is_scalar( $value ) ? (int) $value : (int) $spec['defaults'][ $key ];
		return max( $min, min( $max, $value ) );
	}

	/**
	 * Normalize a stored or submitted group.
	 *
	 * @param mixed $raw Saved values.
	 * @return array{rules: list<array{phrase: string, target: string}>, page-limit: int, phrase-limit: int, exclude: list<string>} Settings.
	 */
	public static function settings( mixed $raw ): array {
		$raw = is_array( $raw ) ? $raw : array();
		return array(
			'rules'        => self::rules( $raw['rules'] ?? '' ),
			'page-limit'   => self::limit( $raw['page-limit'] ?? null, 'page-limit' ),
			'phrase-limit' => self::limit( $raw['phrase-limit'] ?? null, 'phrase-limit' ),
			'exclude'      => self::excluded( $raw['exclude'] ?? '' ),
		);
	}

	/**
	 * Format saved rules back into textarea lines.
	 *
	 * @param list<array{phrase: string, target: string}> $rules Saved rules.
	 */
	public static function rules_text( array $rules ): string {
		return implode(
			"\n",
			array_map(
				static fn( array $rule ): string => $rule['phrase'] . ' = ' . $rule['target'],
				$rules
			)
		);
	}

	/**
	 * Read the current site settings.
	 *
	 * @return array{rules: list<array{phrase: string, target: string}>, page-limit: int, phrase-limit: int, exclude: list<string>} Settings.
	 */
	public static function current(): array {
		return Settings::site()->get()['auto-links'] ?? self::settings( null );
	}

	/** Whether the module is enabled. */
	public static function enabled(): bool {
		return ! empty( Settings::site()->get()['modules']['auto-links'] );
	}
}
