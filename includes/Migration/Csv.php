<?php
/**
 * Spreadsheet export and import for per-post SEO settings.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Migration;

use FlagshipSEO\Editor\Focus;
use FlagshipSEO\Meta\Fields;
use FlagshipSEO\Social\Options as SocialOptions;
use FlagshipSEO\UX\Activity;
use FlagshipSEO\UX\Copy;

/** Exports and imports search titles, descriptions and related page settings as CSV. */
final class Csv {

	/** Column order used by export and required on import. */
	const COLUMNS = array(
		'id',
		'type',
		'url',
		'title',
		'description',
		'canonical',
		'noindex',
		'nofollow',
		'social_title',
		'social_description',
		'social_image',
		'keyphrases',
		'primary_keyphrase',
	);

	/** Maximum number of data rows accepted in one upload. */
	const MAX_ROWS = 500;

	/** Maximum upload size in bytes. */
	const MAX_BYTES = 1048576;

	/** Unprefixed user meta key for a pending upload. */
	const PENDING_KEY = 'mrqseo_migration_csv';

	/**
	 * Escape a CSV output cell against formula injection.
	 *
	 * @param string $value Raw cell value.
	 */
	public static function out_cell( string $value ): string {
		if ( preg_match( "/^(?:'|[ \\t\\r\\n]*[=+@-]|[\\t\\r\\n])/", $value ) ) {
			return "'" . $value;
		}

		return $value;
	}

	/**
	 * Reverse formula-injection escaping on a CSV input cell.
	 *
	 * @param string $value Cell value read from the file.
	 */
	public static function in_cell( string $value ): string {
		if ( str_starts_with( $value, "'" ) && self::out_cell( substr( $value, 1 ) ) === $value ) {
			return substr( $value, 1 );
		}

		return $value;
	}

	/**
	 * Build a raw CSV row for the given post ID.
	 *
	 * @param int $post_id Post ID.
	 * @return list<string>
	 */
	public static function row( int $post_id ): array {
		$permalink = get_permalink( $post_id );
		$social    = SocialOptions::overrides( $post_id );
		$post_obj  = get_post( $post_id );

		if ( $post_obj instanceof \WP_Post ) {
			$focus = Focus::get( $post_obj );
		} else {
			$focus = array(
				'phrases' => array(),
				'primary' => '',
			);
		}

		$noindex_raw  = strtolower( trim( (string) get_post_meta( $post_id, '_mrqseo_noindex', true ) ) );
		$nofollow_raw = strtolower( trim( (string) get_post_meta( $post_id, '_mrqseo_nofollow', true ) ) );

		return array(
			(string) $post_id,
			(string) get_post_type( $post_id ),
			is_string( $permalink ) ? $permalink : '',
			(string) get_post_meta( $post_id, '_mrqseo_title', true ),
			(string) get_post_meta( $post_id, '_mrqseo_description', true ),
			(string) get_post_meta( $post_id, '_mrqseo_canonical', true ),
			in_array( $noindex_raw, array( '1', 'true', 'on', 'yes' ), true ) ? '1' : '0',
			in_array( $nofollow_raw, array( '1', 'true', 'on', 'yes' ), true ) ? '1' : '0',
			(string) $social['title'],
			(string) $social['description'],
			(int) $social['image'] > 0 ? (string) (int) $social['image'] : '',
			implode( "\n", (array) $focus['phrases'] ),
			(string) $focus['primary'],
		);
	}

	/** Stream a full CSV export of all eligible posts. */
	public static function export(): void {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="flagship-seo-content-' . gmdate( 'Ymd' ) . '.csv"' );

		$out = fopen( 'php://output', 'w' );

		if ( false === $out ) {
			return;
		}

		fputcsv( $out, self::COLUMNS, ',', '"', '' );

		global $wpdb;

		$types  = Sources::post_types();
		$cursor = 0;

		do {
			$placeholders = implode( ',', array_fill( 0, count( $types ), '%s' ) );

			// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
			$sql = "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ({$placeholders}) AND post_status NOT IN ('auto-draft','trash','inherit') AND ID > %d ORDER BY ID ASC LIMIT 200";
			$ids = $wpdb->get_col( $wpdb->prepare( $sql, array_merge( $types, array( $cursor ) ) ) );
			// phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL

			if ( ! is_array( $ids ) ) {
				$ids = array();
			}

			_prime_post_caches( $ids, false );
			foreach ( $ids as $id ) {
				if ( ! current_user_can( 'edit_post', (int) $id ) ) {
					continue;
				}
				$id    = (int) $id;
				$cells = array_map( array( self::class, 'out_cell' ), self::row( $id ) );
				fputcsv( $out, $cells, ',', '"', '' );
			}

			if ( ! empty( $ids ) ) {
				$cursor = (int) end( $ids );
			}

			$found = count( $ids );
		} while ( 200 === $found );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Stream is php://output.
		fclose( $out );

		// phpcs:ignore WordPress.Security.ExitAfterRedirect -- Streaming download ends the request.
		exit;
	}

	/**
	 * Parse raw CSV content into rows.
	 *
	 * @param string $content Raw upload.
	 * @return array{rows: list<array>, error: string}
	 */
	public static function read( string $content ): array {
		if ( '' === trim( $content ) ) {
			return array(
				'rows'  => array(),
				'error' => 'bad',
			);
		}

		if ( strlen( $content ) > self::MAX_BYTES ) {
			return array(
				'rows'  => array(),
				'error' => 'size',
			);
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- php://temp stream.
		$handle = fopen( 'php://temp', 'r+' );

		if ( false === $handle ) {
			return array(
				'rows'  => array(),
				'error' => 'bad',
			);
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- php://temp stream.
		fwrite( $handle, $content );
		rewind( $handle );

		$header = fgetcsv( $handle, 0, ',', '"', '' );

		if ( false === $header || ! is_array( $header ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://temp stream.
			fclose( $handle );

			return array(
				'rows'  => array(),
				'error' => 'bad',
			);
		}

		if ( isset( $header[0] ) && is_string( $header[0] ) && str_starts_with( $header[0], "\xEF\xBB\xBF" ) ) {
			$header[0] = substr( $header[0], 3 );
		}

		$trimmed_header = array_map(
			static function ( $cell ) {
				return trim( (string) $cell );
			},
			$header
		);

		$sorted   = $trimmed_header;
		$expected = self::COLUMNS;
		sort( $sorted );
		sort( $expected );

		if ( $sorted !== $expected ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://temp stream.
			fclose( $handle );

			return array(
				'rows'  => array(),
				'error' => 'header',
			);
		}

		$rows = array();

		while ( true ) {
			$cells = fgetcsv( $handle, 0, ',', '"', '' );
			if ( false === $cells ) {
				break;
			}
			if ( ! is_array( $cells ) || array( null ) === $cells || ( 1 === count( $cells ) && '' === trim( (string) $cells[0] ) ) ) {
				continue;
			}

			if ( count( $rows ) >= self::MAX_ROWS ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://temp stream.
				fclose( $handle );

				return array(
					'rows'  => array(),
					'error' => 'rows',
				);
			}

			if ( count( $cells ) !== count( self::COLUMNS ) ) {
				$rows[] = array(
					'_shape' => true,
					'_cells' => array_map(
						static function ( $c ) {
							return is_string( $c ) ? $c : '';
						},
						$cells
					),
				);

				continue;
			}

			$combine = array();

			foreach ( self::COLUMNS as $index => $column ) {
				$combine[ $column ] = isset( $cells[ $index ] ) && is_string( $cells[ $index ] ) ? self::in_cell( $cells[ $index ] ) : '';
			}

			$rows[] = $combine;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- php://temp stream.
		fclose( $handle );

		return array(
			'rows'  => $rows,
			'error' => '',
		);
	}

	/**
	 * Validate parsed rows and produce importable entries or errors.
	 *
	 * @param array $rows Parsed rows.
	 * @return array{valid: list<array>, errors: list<array>}
	 */
	public static function validate( array $rows ): array {
		$seen   = array();
		$valid  = array();
		$errors = array();

		foreach ( $rows as $index => $row ) {
			$row_no = $index + 2;

			if ( ! empty( $row['_shape'] ) ) {
				$errors[] = array(
					'row'     => $row_no,
					'message' => Copy::text( 'migration.csv-err-read' ),
				);

				continue;
			}

			$problems = array();
			$id_raw   = trim( (string) ( $row['id'] ?? '' ) );
			$post     = null;
			$id       = 0;

			if ( ! ctype_digit( $id_raw ) || (int) $id_raw <= 0 || ltrim( $id_raw, '0' ) !== (string) (int) $id_raw ) {
				$problems[] = 'migration.csv-err-id';
			} else {
				$id   = (int) $id_raw;
				$post = get_post( $id );

				if ( isset( $seen[ $id ] ) ) {
					$problems[] = 'migration.csv-err-duplicate';
				}

				$seen[ $id ] = true;

				if ( ! $post instanceof \WP_Post || in_array( $post->post_status, array( 'auto-draft', 'trash', 'inherit' ), true ) || ! current_user_can( 'edit_post', $id ) || ! in_array( $post->post_type, Sources::post_types(), true ) ) {
					$problems[] = 'migration.csv-err-post';
				} elseif ( '' !== trim( (string) ( $row['type'] ?? '' ) ) && trim( (string) $row['type'] ) !== $post->post_type ) {
					$problems[] = 'migration.csv-err-type';
				}
			}

			$canonical_raw = trim( (string) ( $row['canonical'] ?? '' ) );
			$canonical     = '' === $canonical_raw ? '' : Fields::url( $canonical_raw );

			if ( '' !== $canonical_raw && '' === $canonical ) {
				$problems[] = 'migration.csv-err-canonical';
			}

			$flag_noindex  = self::flag( trim( (string) ( $row['noindex'] ?? '' ) ) );
			$flag_nofollow = self::flag( trim( (string) ( $row['nofollow'] ?? '' ) ) );

			if ( null === $flag_noindex ) {
				$problems[] = 'migration.csv-err-flag';
			}

			if ( null === $flag_nofollow ) {
				$problems[] = 'migration.csv-err-flag';
			}

			$img_raw = trim( (string) ( $row['social_image'] ?? '' ) );
			$image   = 0;

			if ( '' !== $img_raw ) {
				if ( ! ctype_digit( $img_raw ) || (int) $img_raw <= 0 || ! wp_attachment_is_image( (int) $img_raw ) || ! current_user_can( 'read_post', (int) $img_raw ) ) {
					$problems[] = 'migration.csv-err-image';
				} else {
					$image = (int) $img_raw;
				}
			}

			$parts = preg_split( '/\R/u', (string) ( $row['keyphrases'] ?? '' ) );
			$list  = array();

			foreach ( (array) $parts as $part ) {
				$word = trim( (string) $part );
				if ( '' !== $word ) {
					$list[] = $word;
				}
			}

			$primary   = trim( (string) ( $row['primary_keyphrase'] ?? '' ) );
			$selection = Focus::normalize( $list, $primary );

			$values = array(
				'title'              => Fields::text( (string) ( $row['title'] ?? '' ) ),
				'description'        => Fields::text( (string) ( $row['description'] ?? '' ) ),
				'canonical'          => $canonical,
				'noindex'            => $flag_noindex,
				'nofollow'           => $flag_nofollow,
				'social_title'       => Fields::text( (string) ( $row['social_title'] ?? '' ) ),
				'social_description' => Fields::text( (string) ( $row['social_description'] ?? '' ) ),
				'social_image'       => $image,
				'phrases'            => $selection['phrases'],
				'primary'            => $selection['primary'],
			);

			if ( ! empty( $problems ) ) {
				foreach ( array_unique( $problems ) as $key ) {
					$errors[] = array(
						'row'     => $row_no,
						'message' => Copy::text( $key ),
					);
				}

				continue;
			}

			$valid[] = array(
				'row'    => $row_no,
				'id'     => $id,
				'values' => $values,
				'before' => wp_hash( (string) wp_json_encode( self::row( $id ) ) ),
			);
		}

		return array(
			'valid'  => $valid,
			'errors' => $errors,
		);
	}

	/**
	 * Build a preview of changes for valid entries.
	 *
	 * @param array $valid Validated entries.
	 * @param int   $limit Maximum rows to preview.
	 * @return list<array>
	 */
	public static function preview( array $valid, int $limit = 20 ): array {
		$rows = array();

		foreach ( $valid as $entry ) {
			if ( count( $rows ) >= $limit ) {
				break;
			}

			$id      = (int) $entry['id'];
			$values  = $entry['values'];
			$cells   = self::row( $id );
			$changes = array();

			$compare = array(
				array( 'migration.field-title', $values['title'], $cells[3] ),
				array( 'migration.field-description', $values['description'], $cells[4] ),
				array( 'migration.field-canonical', $values['canonical'], $cells[5] ),
				array( 'migration.field-noindex', true === $values['noindex'] ? '1' : '0', $cells[6] ),
				array( 'migration.field-nofollow', true === $values['nofollow'] ? '1' : '0', $cells[7] ),
				array( 'migration.field-social-title', $values['social_title'], $cells[8] ),
				array( 'migration.field-social-description', $values['social_description'], $cells[9] ),
				array( 'migration.field-social-image', (int) $values['social_image'] > 0 ? (string) (int) $values['social_image'] : '', $cells[10] ),
				array( 'migration.field-primary', $values['primary'], $cells[12] ),
				array( 'migration.field-keyphrase', implode( "\n", (array) $values['phrases'] ), $cells[11] ),
			);

			foreach ( $compare as $pair ) {
				if ( $pair[1] !== $pair[2] ) {
					$changes[] = array(
						'field' => $pair[0],
						'old'   => $pair[2],
						'new'   => $pair[1],
					);
				}
			}

			if ( empty( $changes ) ) {
				continue;
			}

			$post_title = get_the_title( $id );

			$rows[] = array(
				'id'      => $id,
				'title'   => is_string( $post_title ) ? $post_title : '',
				'changes' => $changes,
			);
		}

		return $rows;
	}

	/**
	 * Apply validated entries to the database.
	 *
	 * @param array $valid Validated entries.
	 * @param bool  $replace Allow replacement of existing rows.
	 * @return array{imported: int, skipped: int}
	 */
	public static function apply( array $valid, bool $replace = false ): array {
		$imported = 0;
		$skipped  = 0;

		foreach ( $valid as $entry ) {
			$post = get_post( (int) $entry['id'] );

			if ( ! $post instanceof \WP_Post || in_array( $post->post_status, array( 'auto-draft', 'trash', 'inherit' ), true ) || ! current_user_can( 'edit_post', $post->ID ) ) {
				++$skipped;
				continue;
			}

			$id     = $post->ID;
			$values = $entry['values'];
			$cells  = self::row( $id );
			$image  = (int) $values['social_image'];
			if (
				( $entry['before'] ?? '' ) !== wp_hash( (string) wp_json_encode( $cells ) ) ||
				( ! $replace && array_filter( array_slice( $cells, 3 ), 'strlen' ) !== array(
					3 => '0',
					4 => '0',
				) ) ||
				( $image && ( ! wp_attachment_is_image( $image ) || ! current_user_can( 'read_post', $image ) ) )
			) {
				++$skipped;
				continue;
			}

			foreach ( array( 'title', 'description', 'canonical' ) as $field ) {
				$meta_key = '_mrqseo_' . $field;
				$value    = $values[ $field ];

				if ( '' === $value ) {
					delete_post_meta( $id, $meta_key );
				} else {
					update_post_meta( $id, $meta_key, wp_slash( $value ) );
				}
			}

			foreach ( array( 'noindex', 'nofollow' ) as $field ) {
				$meta_key = '_mrqseo_' . $field;

				if ( true === $values[ $field ] ) {
					update_post_meta( $id, $meta_key, '1' );
				} else {
					delete_post_meta( $id, $meta_key );
				}
			}

			$social_title       = (string) $values['social_title'];
			$social_description = (string) $values['social_description'];
			$social_image       = (int) $values['social_image'];

			if ( '' === trim( $social_title ) && '' === trim( $social_description ) && 0 === $social_image ) {
				delete_post_meta( $id, SocialOptions::META );
			} else {
				update_post_meta(
					$id,
					SocialOptions::META,
					wp_slash(
						array(
							'title'       => $social_title,
							'description' => $social_description,
							'image'       => $social_image,
						)
					)
				);
			}

			if ( empty( $values['phrases'] ) ) {
				delete_post_meta( $id, Focus::KEYPHRASES );
			} else {
				update_post_meta(
					$id,
					Focus::KEYPHRASES,
					wp_slash(
						array(
							'phrases' => array_values( (array) $values['phrases'] ),
							'primary' => (string) $values['primary'],
						)
					)
				);
			}

			++$imported;
		}

		if ( $imported > 0 ) {
			Activity::log( 'migration', sprintf( Copy::text( 'migration.csv-imported' ), $imported ) );
		}

		return array(
			'imported' => $imported,
			'skipped'  => $skipped,
		);
	}

	/** Retrieve stored pending migration data for the current user. */
	public static function pending(): ?array {
		$value = get_transient( self::PENDING_KEY . '_' . get_current_user_id() );

		return is_array( $value ) && ! empty( $value['token'] ) && is_string( $value['token'] ) ? $value : null;
	}

	/**
	 * Store pending migration data for the current user.
	 *
	 * @param array $data Pending preview data.
	 */
	public static function store_pending( array $data ): void {
		set_transient( self::PENDING_KEY . '_' . get_current_user_id(), $data, 30 * MINUTE_IN_SECONDS );
	}

	/** Clear stored pending migration data for the current user. */
	public static function clear_pending(): void {
		delete_transient( self::PENDING_KEY . '_' . get_current_user_id() );
	}

	/**
	 * Normalize a flag string to bool or null.
	 *
	 * @param string $value Raw flag cell.
	 */
	private static function flag( string $value ): ?bool {
		$value = trim( $value );

		if ( '' === $value || '0' === $value ) {
			return false;
		}

		if ( '1' === $value ) {
			return true;
		}

		return null;
	}
}
