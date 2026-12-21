<?php
/**
 * Redirect export and import helpers for WP-CLI.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Cli;

use InvalidArgumentException;
use FlagshipSEO\Redirects\Rules;
use FlagshipSEO\UX\Copy;

// phpcs:disable WordPress.WP.AlternativeFunctions -- In-memory temp streams encode and decode CSV text.

/** Encode and validate redirect rule files without touching settings. */
final class Redirects {

	/** CSV columns in export order. */
	public const COLUMNS = array( 'source', 'target', 'code', 'enabled' );

	/**
	 * Choose a safe export/import format.
	 *
	 * @param mixed  $format Requested format.
	 * @param string $path   Optional path for extension fallback.
	 */
	public static function format( mixed $format, string $path = '' ): string {
		if ( is_string( $format ) && in_array( strtolower( $format ), array( 'csv', 'json' ), true ) ) {
			return strtolower( $format );
		}
		return str_ends_with( strtolower( $path ), '.json' ) ? 'json' : 'csv';
	}

	/**
	 * Export rules as CSV or JSON text.
	 *
	 * @param array  $rules  Redirect rules.
	 * @param string $format Output format.
	 */
	public static function export( array $rules, string $format = 'csv' ): string {
		$rows = array();
		foreach ( Rules::normalize( $rules ) as $rule ) {
			$rows[] = array(
				'source'  => (string) $rule['source'],
				'target'  => (string) $rule['target'],
				'code'    => (int) $rule['code'],
				'enabled' => ! empty( $rule['enabled'] ) ? '1' : '0',
			);
		}
		if ( 'json' === $format ) {
			return (string) wp_json_encode( $rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		}
		$stream = fopen( 'php://temp', 'r+' );
		if ( false === $stream ) {
			return '';
		}
		fputcsv( $stream, self::COLUMNS, ',', '"', '' );
		foreach ( $rows as $row ) {
			fputcsv( $stream, array( $row['source'], $row['target'], $row['code'], $row['enabled'] ), ',', '"', '' );
		}
		rewind( $stream );
		$content = (string) stream_get_contents( $stream );
		fclose( $stream );
		return $content;
	}

	/**
	 * Parse and validate import content, then merge or replace rules.
	 *
	 * @param string $content Raw file text.
	 * @param string $format  csv or json.
	 * @param array  $current Current rules.
	 * @param bool   $replace Replace all rules instead of adding.
	 * @return array{rules: array, added: int, skipped: int, errors: list<string>} Result.
	 */
	public static function import( string $content, string $format, array $current, bool $replace = false ): array {
		$rows   = self::parse( $content, $format );
		$rules  = $replace ? array() : Rules::normalize( $current );
		$added  = 0;
		$errors = $rows ? array() : array( Copy::text( 'cli.no-rows' ) );
		foreach ( $rows as $index => $row ) {
			if ( ! is_string( $row['source'] ?? null ) || ! is_string( $row['target'] ?? '' ) || ! in_array( $row['enabled'] ?? null, array( 0, 1, '0', '1', true, false ), true ) ) {
				$errors[] = sprintf( Copy::text( 'cli.row-fields' ), $index + 1 );
				continue;
			}
			try {
				$rules = Rules::change(
					$rules,
					array(
						'operation' => 'add',
						'source'    => (string) ( $row['source'] ?? '' ),
						'target'    => (string) ( $row['target'] ?? '' ),
						'code'      => $row['code'] ?? '',
						'enabled'   => ! empty( $row['enabled'] ) ? '1' : '0',
					),
					home_url( '/' )
				);
				++$added;
			} catch ( InvalidArgumentException $error ) {
				$errors[] = sprintf( Copy::text( 'cli.row-error' ), $index + 1, wp_strip_all_tags( $error->getMessage() ) );
			}
		}
		if ( $replace && $errors ) {
			$rules = $current;
			$added = 0;
		}
		return array(
			'rules'   => Rules::normalize( $rules ),
			'added'   => $added,
			'skipped' => count( $rows ) - $added,
			'errors'  => $errors,
		);
	}

	/**
	 * Read rows from CSV or JSON text.
	 *
	 * @param string $content Raw file text.
	 * @param string $format  csv or json.
	 * @return list<array> Rows.
	 */
	private static function parse( string $content, string $format ): array {
		if ( 'json' === $format ) {
			$decoded = json_decode( $content, true, 20 );
			if ( ! is_array( $decoded ) || ! array_is_list( $decoded ) || ! str_starts_with( ltrim( $content ), '[' ) ) {
				return array();
			}
			$rows = array();
			foreach ( $decoded as $row ) {
				$rows[] = is_array( $row ) ? $row : array();
			}
			return $rows;
		}
		$stream = fopen( 'php://temp', 'r+' );
		if ( false === $stream ) {
			return array();
		}
		fwrite( $stream, $content );
		rewind( $stream );
		$header = fgetcsv( $stream, null, ',', '"', '' );
		if ( ! is_array( $header ) ) {
			fclose( $stream );
			return array();
		}
		$columns = array_map( static fn( $cell ): string => strtolower( trim( (string) $cell ) ), $header );
		if ( count( self::COLUMNS ) !== count( $columns ) || array_diff( self::COLUMNS, $columns ) ) {
			fclose( $stream );
			return array();
		}
		$rows = array();
		while ( true ) {
			$line = fgetcsv( $stream, null, ',', '"', '' );
			if ( false === $line ) {
				break;
			}
			if ( ! is_array( $line ) || array( null ) === $line ) {
				continue;
			}
			$rows[] = count( $line ) === count( $columns ) ? array_combine( $columns, array_map( 'trim', $line ) ) : array();
		}
		fclose( $stream );
		return $rows;
	}
}
