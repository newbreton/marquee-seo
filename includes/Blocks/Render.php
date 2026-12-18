<?php
/**
 * Block data normalization and formatting helpers.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Blocks;

/** Validate and clean user-supplied block content before output. */
final class Render {

	/**
	 * Validate a date string in YYYY-MM-DD format.
	 *
	 * @param string $value Date text.
	 * @return bool True for a real calendar date.
	 */
	public static function valid_date( string $value ): bool {
		if ( ! preg_match( '/\A\d{4}-\d{2}-\d{2}\z/', $value ) ) {
			return false;
		}

		$parts = explode( '-', $value );

		return checkdate( (int) $parts[1], (int) $parts[2], (int) $parts[0] );
	}

	/**
	 * Format a validated date using the site's date format.
	 *
	 * @param string $value Validated date text.
	 * @return string Formatted date or empty string.
	 */
	public static function format_date( string $value ): string {
		if ( ! self::valid_date( $value ) ) {
			return '';
		}

		$time = strtotime( $value . ' 12:00:00' );

		if ( false === $time ) {
			return '';
		}

		if ( function_exists( 'wp_date' ) ) {
			return (string) wp_date( (string) get_option( 'date_format' ), $time );
		}

		return (string) date_i18n( (string) get_option( 'date_format' ), $time );
	}

	/**
	 * Trim a list of fact strings and drop empty values.
	 *
	 * @param mixed $raw Saved facts.
	 * @return list<string> Non-empty facts.
	 */
	public static function facts( mixed $raw ): array {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$list = array();

		foreach ( $raw as $item ) {
			if ( ! is_string( $item ) ) {
				continue;
			}

			$trimmed = trim( $item );

			if ( '' !== $trimmed ) {
				$list[] = $trimmed;
			}
		}

		return $list;
	}

	/**
	 * Keep rows where both named fields are non-empty strings.
	 *
	 * @param mixed  $raw    Saved rows.
	 * @param string $first  First key.
	 * @param string $second Second key.
	 * @return list<array<string, string>> Clean rows.
	 */
	public static function pairs( mixed $raw, string $first, string $second ): array {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$list = array();

		foreach ( $raw as $item ) {
			if ( ! is_array( $item ) || ! isset( $item[ $first ], $item[ $second ] ) ) {
				continue;
			}

			if ( ! is_string( $item[ $first ] ) || ! is_string( $item[ $second ] ) ) {
				continue;
			}

			$first_value  = trim( $item[ $first ] );
			$second_value = trim( $item[ $second ] );

			if ( '' === $first_value || '' === $second_value ) {
				continue;
			}

			$list[] = array(
				$first  => $first_value,
				$second => $second_value,
			);
		}

		return $list;
	}

	/**
	 * Keep source links with http or https addresses.
	 *
	 * @param mixed $raw Saved sources.
	 * @return list<array{label: string, url: string}> Clean sources.
	 */
	public static function sources( mixed $raw ): array {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$list = array();

		foreach ( $raw as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['label'], $item['url'] ) ) {
				continue;
			}

			if ( ! is_string( $item['label'] ) || ! is_string( $item['url'] ) ) {
				continue;
			}

			$label = trim( $item['label'] );
			$url   = trim( $item['url'] );

			if ( '' === $url || ! preg_match( '/\Ahttps?:\/\//i', $url ) ) {
				continue;
			}

			$clean = esc_url( $url, array( 'http', 'https' ) );

			if ( '' === $clean ) {
				continue;
			}

			$list[] = array(
				'label' => '' !== $label ? $label : $clean,
				'url'   => $clean,
			);
		}

		return $list;
	}
}
