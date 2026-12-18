<?php
/**
 * Redirect migration utilities.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Migration;

use FlagshipSEO\Redirects\Rules;

/** Reads and validates page moves stored by other plugins. */
final class Redirects {

	/**
	 * Normalize a redirect candidate.
	 *
	 * @param string $source   Raw source value.
	 * @param string $target   Raw target value.
	 * @param mixed  $code_raw Raw redirect code.
	 * @param bool   $enabled  Whether the redirect is enabled.
	 * @param bool   $regex    Whether this is a pattern rule.
	 * @return array Normalized candidate array.
	 */
	public static function normalize( string $source, string $target, mixed $code_raw, bool $enabled, bool $regex ): array {
		$code   = ctype_digit( trim( (string) $code_raw ) ) ? (int) trim( (string) $code_raw ) : 0;
		$detail = trim( (string) $code_raw );

		$base = array(
			'source'  => trim( $source ),
			'target'  => trim( $target ),
			'code'    => $code,
			'enabled' => $enabled,
			'rule'    => null,
			'reason'  => '',
			'detail'  => '',
		);

		if ( $regex ) {
			$base['reason'] = 'regex';
			return $base;
		}

		if ( ! in_array( $code, Rules::CODES, true ) ) {
			$base['reason'] = 'code';
			$base['detail'] = $detail;
			return $base;
		}

		$source_path = self::path( $source );
		if ( null === $source_path ) {
			$base['reason'] = 'source';
			return $base;
		}

		if ( 410 === $code ) {
			$target_path = '';
		} else {
			$target_path = self::path( $target );
			if ( null === $target_path ) {
				$base['reason'] = 'target';
				return $base;
			}
		}

		$base['rule'] = array(
			'source'  => Rules::key( $source_path ),
			'target'  => $target_path,
			'code'    => $code,
			'enabled' => $enabled,
		);

		return $base;
	}

	/**
	 * Batch-read redirect rows from a source.
	 *
	 * @param string $source_id Source identifier.
	 * @param int    $cursor    Cursor position.
	 * @param int    $limit     Row limit (1-200).
	 * @return array{rows: list<array>, next: int, done: bool}
	 */
	public static function batch( string $source_id, int $cursor, int $limit = 50 ): array {
		$limit = max( 1, min( 200, $limit ) );
		$def   = Sources::get( $source_id );

		if ( ! is_array( $def ) || empty( $def['redirects'] ) || ! is_array( $def['redirects'] ) ) {
			return array(
				'rows' => array(),
				'next' => $cursor,
				'done' => true,
			);
		}

		$desc = $def['redirects'];
		$kind = $desc['kind'] ?? '';

		switch ( $kind ) {
			case 'option':
				return self::batch_option( $desc, $cursor, $limit );
			case 'table':
				return self::batch_table( $desc, $cursor, $limit );
			case 'postmeta':
				return self::batch_postmeta( $desc, $cursor, $limit );
			default:
				return array(
					'rows' => array(),
					'next' => $cursor,
					'done' => true,
				);
		}
	}

	/**
	 * Normalize a raw path value to an internal path.
	 *
	 * @param string $value Raw path or URL.
	 * @return string|null Normalized path or null.
	 */
	private static function path( string $value ): ?string {
		$value = trim( $value );

		if ( '' === $value ) {
			return null;
		}

		$candidate = $value;
		if ( '/' !== $candidate[0] && ! preg_match( '~^https?://~i', $candidate ) ) {
			$candidate = '/' . $candidate;
		}

		$path = Rules::path( $candidate, home_url( '/' ) );

		if ( null === $path || '/' === Rules::key( $path ) ) {
			return null;
		}

		return $path;
	}

	/**
	 * Validate a SQL identifier.
	 *
	 * @param string $name Identifier name.
	 * @return bool Whether valid.
	 */
	private static function ident( string $name ): bool {
		return (bool) preg_match( '/\A[a-z0-9_]+\z/i', $name );
	}

	/**
	 * Batch option-based redirects.
	 *
	 * @param array $desc   Descriptor.
	 * @param int   $cursor Cursor.
	 * @param int   $limit  Limit.
	 * @return array{rows: list<array>, next: int, done: bool}
	 */
	private static function batch_option( array $desc, int $cursor, int $limit ): array {
		$items = get_option( $desc['option'] ?? '' );

		if ( ! is_array( $items ) ) {
			return array(
				'rows' => array(),
				'next' => $cursor,
				'done' => true,
			);
		}

		$count = count( $items );
		$slice = array_slice( $items, max( 0, $cursor ), $limit );
		$rows  = array();

		foreach ( $slice as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$source = (string) ( $item[ $desc['source'] ] ?? '' );
			$target = (string) ( $item[ $desc['target'] ] ?? '' );
			$code   = $item[ $desc['code'] ] ?? 0;
			$regex  = false;

			if ( isset( $desc['flag'] ) ) {
				$flag_val = strtolower( trim( is_scalar( $item[ $desc['flag'] ] ?? null ) ? (string) ( $item[ $desc['flag'] ] ?? '' ) : '' ) );
				$allow    = array_map( 'strtolower', array_map( 'strval', (array) ( $desc['flag_allow'] ?? array( 'plain' ) ) ) );
				$regex    = ! in_array( $flag_val, $allow, true );
			}

			$rows[] = self::normalize( $source, $target, $code, true, $regex );
		}

		$next = max( 0, $cursor ) + count( $slice );
		$done = $next >= $count;

		return array(
			'rows' => $rows,
			'next' => $next,
			'done' => $done,
		);
	}

	/**
	 * Batch table-based redirects.
	 *
	 * @param array $desc   Descriptor.
	 * @param int   $cursor Cursor.
	 * @param int   $limit  Limit.
	 * @return array{rows: list<array>, next: int, done: bool}
	 */
	private static function batch_table( array $desc, int $cursor, int $limit ): array {
		global $wpdb;

		$table_name = (string) ( $desc['table'] ?? '' );
		$id_col     = (string) ( $desc['id'] ?? 'id' );

		if ( ! self::ident( $table_name ) || ! self::ident( $id_col ) ) {
			return array(
				'rows' => array(),
				'next' => $cursor,
				'done' => true,
			);
		}

		$table = $wpdb->prefix . $table_name;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );

		if ( $exists !== $table ) {
			return array(
				'rows' => array(),
				'next' => $cursor,
				'done' => true,
			);
		}

		$cursor = max( 0, $cursor );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table and column names are validated by ident().
		$db_rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE {$id_col} > %d ORDER BY {$id_col} ASC LIMIT %d", $cursor, $limit ) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery

		if ( empty( $db_rows ) || ! is_array( $db_rows ) ) {
			return array(
				'rows' => array(),
				'next' => $cursor,
				'done' => true,
			);
		}

		$rows = array();
		$next = $cursor;

		foreach ( $db_rows as $row ) {
			$row_id = (int) ( $row->{$id_col} ?? 0 );
			if ( $row_id > $next ) {
				$next = $row_id;
			}

			if ( 'rankmath_sources' === ( $desc['source_format'] ?? '' ) ) {
				$status  = strtolower( trim( (string) ( $row->{( $desc['status'] ?? '' )} ?? '' ) ) );
				$skip    = array_map( 'strtolower', array_map( 'strval', (array) ( $desc['status_skip'] ?? array() ) ) );
				$enabled = in_array( $status, array_map( 'strtolower', array_map( 'strval', (array) ( $desc['status_enabled'] ?? array() ) ) ), true );
				$paused  = array_map( 'strtolower', array_map( 'strval', (array) ( $desc['status_paused'] ?? array() ) ) );

				if ( in_array( $status, $skip, true ) ) {
					continue;
				}
				if ( in_array( $status, $paused, true ) ) {
					$enabled = false;
				}

				$raw_sources = $row->{( $desc['sources'] ?? '' )} ?? '';
				if ( is_string( $raw_sources ) ) {
					$decoded = Mapper::decode_list( $raw_sources );
					if ( ! is_array( $decoded ) ) {
						$decoded = json_decode( $raw_sources, true, 5 );
					}
				} elseif ( is_array( $raw_sources ) ) {
					$decoded = $raw_sources;
				} else {
					$decoded = array();
				}
				$decoded = is_array( $decoded ) ? $decoded : array();

				if ( empty( $decoded ) ) {
					$rows[] = self::normalize( '', '', $row->{( $desc['code'] ?? '' )} ?? 0, $enabled, false );
					continue;
				}

				foreach ( $decoded as $entry ) {
					if ( is_array( $entry ) ) {
						$pattern    = (string) ( $entry['pattern'] ?? '' );
						$comparison = strtolower( trim( (string) ( $entry['comparison'] ?? 'exact' ) ) );
					} elseif ( is_string( $entry ) ) {
						$pattern    = $entry;
						$comparison = 'exact';
					} else {
						continue;
					}

					$rows[] = self::normalize(
						$pattern,
						(string) ( $row->{( $desc['target'] ?? '' )} ?? '' ),
						$row->{( $desc['code'] ?? '' )} ?? 0,
						$enabled,
						'exact' !== $comparison
					);
				}
				continue;
			}

			// Column-based tables such as AIOSEO redirects.
			$source = (string) ( $row->{( $desc['source'] ?? '' )} ?? '' );
			$target = (string) ( $row->{( $desc['target'] ?? '' )} ?? '' );
			$code   = $row->{( $desc['code'] ?? '' )} ?? 0;
			$regex  = false;
			if ( isset( $desc['regex'] ) && property_exists( $row, $desc['regex'] ) ) {
				$regex = in_array( strtolower( trim( (string) $row->{$desc['regex']} ) ), array( '1', 'true', 'yes', 'on' ), true );
			}
			$enabled = true;
			if ( isset( $desc['enabled'] ) && property_exists( $row, $desc['enabled'] ) ) {
				$enabled = in_array( strtolower( trim( (string) $row->{$desc['enabled']} ) ), array( '1', 'true', 'yes', 'on' ), true );
			}

			$rows[] = self::normalize( $source, $target, $code, $enabled, $regex );
		}

		$done = count( $db_rows ) < $limit;

		return array(
			'rows' => $rows,
			'next' => $next,
			'done' => $done,
		);
	}

	/**
	 * Batch postmeta-based redirects.
	 *
	 * @param array $desc   Descriptor.
	 * @param int   $cursor Cursor.
	 * @param int   $limit  Limit.
	 * @return array{rows: list<array>, next: int, done: bool}
	 */
	private static function batch_postmeta( array $desc, int $cursor, int $limit ): array {
		global $wpdb;

		$post_types = Sources::post_types();
		if ( empty( $post_types ) ) {
			return array(
				'rows' => array(),
				'next' => $cursor,
				'done' => true,
			);
		}

		$placeholders = implode( ',', array_fill( 0, count( $post_types ), '%s' ) );
		$cursor       = max( 0, $cursor );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$query  = "SELECT DISTINCT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID WHERE pm.meta_key = %s AND pm.meta_value = %s AND p.ID > %d AND p.post_status NOT IN ('trash','auto-draft','inherit') AND p.post_type IN ({$placeholders}) ORDER BY p.ID ASC LIMIT %d";
		$params = array_merge(
			array( (string) ( $desc['enabled_key'] ?? '' ), (string) ( $desc['enabled_value'] ?? '' ), $cursor ),
			$post_types,
			array( $limit )
		);
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The query is prepared on the next line.
		$db_rows = $wpdb->get_results( $wpdb->prepare( $query, ...$params ) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery

		if ( empty( $db_rows ) || ! is_array( $db_rows ) ) {
			return array(
				'rows' => array(),
				'next' => $cursor,
				'done' => true,
			);
		}

		$rows = array();
		$next = $cursor;

		foreach ( $db_rows as $db_row ) {
			$post_id = (int) $db_row->ID;
			if ( $post_id > $next ) {
				$next = $post_id;
			}

			$permalink = get_permalink( $post_id );
			$source    = is_string( $permalink ) ? $permalink : '';
			$target    = (string) get_post_meta( $post_id, (string) ( $desc['target_key'] ?? '' ), true );
			$code      = get_post_meta( $post_id, (string) ( $desc['code_key'] ?? '' ), true );
			$regex     = 'yes' === strtolower( trim( (string) get_post_meta( $post_id, (string) ( $desc['regex_key'] ?? '' ), true ) ) );

			$rows[] = self::normalize( $source, $target, $code, true, $regex );
		}

		return array(
			'rows' => $rows,
			'next' => $next,
			'done' => count( $db_rows ) < $limit,
		);
	}
}
