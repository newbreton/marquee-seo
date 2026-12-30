<?php
/**
 * Migration source registry.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Migration;

/** Reads the source definitions and locates other plugins' stored data. */
final class Sources {
	// phpcs:disable WordPress.DB.PreparedSQL -- Every query is built with placeholders and prepared on the line before use; identifiers come from validated data definitions.

	/**
	 * Cached source definitions keyed by source id.
	 *
	 * @var array<string, array>|null
	 */
	private static ?array $cache = null;

	/**
	 * Cache of post type names available for migration.
	 *
	 * @var list<string>|null
	 */
	private static ?array $post_types_cache = null;

	/**
	 * Cache of active source definitions keyed by source id.
	 *
	 * @var array<string, array>|null
	 */
	private static ?array $active_cache = null;

	/**
	 * Cache of table existence checks keyed by source id.
	 *
	 * @var array<string, bool>
	 */
	private static array $table_exists_cache = array();

	/** Clear cached lookups, for tests that change active plugins or tables. */
	public static function reset(): void {
		self::$cache              = null;
		self::$post_types_cache   = null;
		self::$active_cache       = null;
		self::$table_exists_cache = array();
	}

	/**
	 * All registered migration sources in definition order.
	 *
	 * @return array<string, array>
	 */
	public static function all(): array {
		if ( null === self::$cache ) {
			$file = dirname( __DIR__, 2 ) . '/data/migration-sources.php';

			if ( ! is_readable( $file ) ) {
				self::$cache = array();

				return self::$cache;
			}

			$definitions = require $file;

			self::$cache = is_array( $definitions ) ? $definitions : array();
		}

		return self::$cache;
	}

	/**
	 * Get a single source definition.
	 *
	 * @param string $id Source identifier.
	 * @return array|null
	 */
	public static function get( string $id ): ?array {
		$definitions = self::all();

		return isset( $definitions[ $id ] ) && is_array( $definitions[ $id ] )
			? $definitions[ $id ]
			: null;
	}

	/**
	 * Active migration sources in definition order.
	 *
	 * @return array<string, array>
	 */
	public static function active(): array {
		if ( null !== self::$active_cache ) {
			return self::$active_cache;
		}

		self::ensure_plugin_api();

		$active = array();

		foreach ( self::all() as $id => $definition ) {
			if ( ! is_array( $definition ) || empty( $definition['files'] ) || ! is_array( $definition['files'] ) ) {
				continue;
			}

			foreach ( $definition['files'] as $file ) {
				if ( is_string( $file ) && '' !== $file && function_exists( 'is_plugin_active' ) && is_plugin_active( $file ) ) {
					$active[ $id ] = $definition;
					break;
				}
			}
		}

		self::$active_cache = $active;

		return self::$active_cache;
	}

	/**
	 * Whether a migration source is active.
	 *
	 * @param string $id Source identifier.
	 * @return bool
	 */
	public static function is_active( string $id ): bool {
		return isset( self::active()[ $id ] );
	}

	/**
	 * Token pattern for a source.
	 *
	 * @param string $id Source identifier.
	 * @return string
	 */
	public static function token_pattern( string $id ): string {
		$definition = self::get( $id );

		if ( ! is_array( $definition ) || ! isset( $definition['tokens']['pattern'] ) || ! is_string( $definition['tokens']['pattern'] ) ) {
			return '';
		}

		return $definition['tokens']['pattern'];
	}

	/**
	 * Token map for a source.
	 *
	 * @param string $id Source identifier.
	 * @return array<string, string>
	 */
	public static function token_map( string $id ): array {
		$definition = self::get( $id );

		if ( ! is_array( $definition ) || ! isset( $definition['tokens']['map'] ) || ! is_array( $definition['tokens']['map'] ) ) {
			return array();
		}

		$map = array();

		foreach ( $definition['tokens']['map'] as $name => $token ) {
			if ( is_string( $name ) && is_string( $token ) ) {
				$map[ strtolower( $name ) ] = $token;
			}
		}

		return $map;
	}

	/**
	 * Field definitions for a source.
	 *
	 * @param string $id Source identifier.
	 * @return array<string, array>
	 */
	public static function fields( string $id ): array {
		$definition = self::get( $id );

		if ( ! is_array( $definition ) || ! isset( $definition['fields'] ) || ! is_array( $definition['fields'] ) ) {
			return array();
		}

		return $definition['fields'];
	}

	/**
	 * Public post types eligible for migration.
	 *
	 * @return list<string>
	 */
	public static function post_types(): array {
		if ( null !== self::$post_types_cache ) {
			return self::$post_types_cache;
		}

		$post_types = get_post_types( array( 'public' => true ), 'names' );

		if ( ! is_array( $post_types ) || empty( $post_types ) ) {
			self::$post_types_cache = array( 'post', 'page' );

			return self::$post_types_cache;
		}

		$eligible = array();

		foreach ( $post_types as $post_type ) {
			if ( is_string( $post_type ) && '' !== $post_type && 'attachment' !== $post_type ) {
				$eligible[] = $post_type;
			}
		}

		if ( empty( $eligible ) ) {
			$eligible = array( 'post', 'page' );
		}

		self::$post_types_cache = $eligible;

		return self::$post_types_cache;
	}

	/**
	 * Fully prefixed source table name.
	 *
	 * @param string $id Source identifier.
	 * @return string
	 */
	public static function table_name( string $id ): string {
		global $wpdb;

		$definition = self::get( $id );

		if ( ! is_array( $definition ) || ! isset( $definition['post_table']['name'] ) || ! is_string( $definition['post_table']['name'] ) ) {
			return '';
		}

		$name = self::ident( $definition['post_table']['name'] );

		if ( '' === $name ) {
			return '';
		}

		return $wpdb->prefix . $name;
	}

	/**
	 * Whether the source table exists.
	 *
	 * @param string $id Source identifier.
	 * @return bool
	 */
	public static function table_exists( string $id ): bool {
		if ( isset( self::$table_exists_cache[ $id ] ) ) {
			return self::$table_exists_cache[ $id ];
		}

		global $wpdb;

		$table = self::table_name( $id );

		if ( '' === $table ) {
			self::$table_exists_cache[ $id ] = false;

			return false;
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table;
		// phpcs:enable WordPress.DB.DirectDatabaseQuery

		self::$table_exists_cache[ $id ] = (bool) $exists;

		return self::$table_exists_cache[ $id ];
	}

	/**
	 * Whether a source should use its custom table.
	 *
	 * @param string $id Source identifier.
	 * @return bool
	 */
	public static function uses_table( string $id ): bool {
		return '' !== self::table_name( $id ) && self::table_exists( $id );
	}

	/**
	 * Fetch one source row for a post.
	 *
	 * @param string $id      Source identifier.
	 * @param int    $post_id Post ID.
	 * @return object|null
	 */
	public static function row( string $id, int $post_id ): ?object {
		if ( $post_id <= 0 || ! self::uses_table( $id ) ) {
			return null;
		}

		$rows = self::rows( $id, array( $post_id ) );

		return isset( $rows[ $post_id ] ) ? $rows[ $post_id ] : null;
	}

	/**
	 * Fetch source rows for many posts.
	 *
	 * @param string $id       Source identifier.
	 * @param int[]  $post_ids Post IDs.
	 * @return array<int, object>
	 */
	public static function rows( string $id, array $post_ids ): array {
		global $wpdb;

		if ( ! self::uses_table( $id ) ) {
			return array();
		}

		$ids = self::sanitize_post_ids( $post_ids );

		if ( empty( $ids ) ) {
			return array();
		}

		$table     = self::table_name( $id );
		$id_column = self::ident( self::source_value( self::get( $id ), array( 'post_table', 'id' ) ) );

		if ( '' === $table || '' === $id_column ) {
			return array();
		}

		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$params = array( $table, $id_column, ...$ids );
		$sql    = "SELECT * FROM %i WHERE %i IN ($placeholders)";
		$rows   = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery

		if ( ! is_array( $rows ) || empty( $rows ) ) {
			return array();
		}

		$by_post_id = array();

		foreach ( $rows as $row ) {
			if ( ! is_object( $row ) || ! isset( $row->{$id_column} ) ) {
				continue;
			}

			$post_id = (int) $row->{$id_column};

			if ( $post_id > 0 ) {
				$by_post_id[ $post_id ] = $row;
			}
		}

		return $by_post_id;
	}

	/**
	 * Raw field values for one post.
	 *
	 * @param string      $id      Source identifier.
	 * @param int         $post_id Post ID.
	 * @param object|null $row     Optional source row.
	 * @return array<string, array{value:mixed, extra:mixed, column:bool}>
	 */
	public static function raw( string $id, int $post_id, ?object $row = null ): array {
		$fields = self::fields( $id );

		if ( empty( $fields ) || $post_id <= 0 ) {
			return array();
		}

		$definition            = self::get( $id );
		$default_column        = self::ident( self::source_value( $definition, array( 'post_table', 'robots_default_column' ) ) );
		$use_table             = self::uses_table( $id );
		$is_default_robots_row = (bool) (
			'' !== $default_column
			&& is_object( $row )
			&& property_exists( $row, $default_column )
			&& in_array( (string) $row->{$default_column}, array( '1', 'true', 'yes', 'on' ), true )
		);

		$raw = array();

		foreach ( $fields as $field_name => $field ) {
			if ( ! is_string( $field_name ) || '' === $field_name || ! is_array( $field ) ) {
				continue;
			}

			$type   = isset( $field['type'] ) && is_string( $field['type'] ) ? $field['type'] : '';
			$found  = false;
			$value  = null;
			$column = false;

			if ( $use_table && is_object( $row ) && ! empty( $field['column'] ) && is_array( $field['column'] ) ) {
				foreach ( $field['column'] as $column_name ) {
					if ( ! is_string( $column_name ) || '' === self::ident( $column_name ) || ! property_exists( $row, $column_name ) ) {
						continue;
					}

					$raw_value = $row->{$column_name};

					if ( null === $raw_value || false === $raw_value || ( is_string( $raw_value ) && '' === trim( $raw_value ) ) ) {
						continue;
					}

					if ( 'flag' === $type && $is_default_robots_row ) {
						continue 2;
					}

					$value  = is_scalar( $raw_value ) ? (string) $raw_value : $raw_value;
					$column = true;
					$found  = true;

					break;
				}
			}

			if ( ! $found && ! empty( $field['meta'] ) && is_array( $field['meta'] ) ) {
				foreach ( $field['meta'] as $meta_key ) {
					if ( ! is_string( $meta_key ) || '' === $meta_key ) {
						continue;
					}

					$raw_value = get_post_meta( $post_id, $meta_key, true );

					if ( null === $raw_value || false === $raw_value || ( is_string( $raw_value ) && '' === trim( $raw_value ) ) ) {
						continue;
					}

					$value  = $raw_value;
					$column = false;
					$found  = true;

					break;
				}
			}

			if ( ! $found ) {
				continue;
			}

			$extra = null;

			if ( 'keyphrase' === $type && isset( $field['extra'] ) && is_string( $field['extra'] ) && '' !== $field['extra'] ) {
				$extra_meta = get_post_meta( $post_id, $field['extra'], true );
				$extra      = null === $extra_meta || false === $extra_meta ? '' : $extra_meta;
			}

			if ( 'flag' === $type && $is_default_robots_row ) {
				continue;
			}

			$raw[ $field_name ] = array(
				'value'  => $value,
				'extra'  => $extra,
				'column' => $column,
			);
		}

		return $raw;
	}

	/**
	 * Unique post meta keys used by a source.
	 *
	 * @param string $id Source identifier.
	 * @return list<string>
	 */
	public static function meta_keys( string $id ): array {
		$keys = array();

		foreach ( self::fields( $id ) as $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}

			if ( ! empty( $field['meta'] ) && is_array( $field['meta'] ) ) {
				foreach ( $field['meta'] as $meta_key ) {
					if ( is_string( $meta_key ) && '' !== $meta_key ) {
						$keys[ $meta_key ] = true;
					}
				}
			}

			if ( isset( $field['extra'] ) && is_string( $field['extra'] ) && '' !== $field['extra'] ) {
				$keys[ $field['extra'] ] = true;
			}
		}

		return array_keys( $keys );
	}

	/**
	 * Unique valid table columns referenced by a source.
	 *
	 * @param string $id Source identifier.
	 * @return list<string>
	 */
	public static function table_columns( string $id ): array {
		$columns = array();

		foreach ( self::fields( $id ) as $field ) {
			if ( ! is_array( $field ) || empty( $field['column'] ) || ! is_array( $field['column'] ) ) {
				continue;
			}

			foreach ( $field['column'] as $column_name ) {
				if ( ! is_string( $column_name ) ) {
					continue;
				}

				$ident = self::ident( $column_name );

				if ( '' !== $ident ) {
					$columns[ $ident ] = true;
				}
			}
		}

		return array_keys( $columns );
	}

	/**
	 * Post IDs in a cursor-based batch.
	 *
	 * @param string $id     Source identifier.
	 * @param int    $cursor Last post ID.
	 * @param int    $limit  Maximum number of IDs.
	 * @return list<int>
	 */
	public static function post_ids_batch( string $id, int $cursor, int $limit ): array {
		return self::query( $id, $cursor, $limit, 0 );
	}

	/**
	 * Select one preview page.
	 *
	 * @param string $id Source.
	 * @param int    $offset Rows to skip.
	 * @param int    $limit Page size.
	 */
	public static function post_ids_page( string $id, int $offset, int $limit ): array {
		return self::query( $id, 0, $limit, $offset );
	}

	/**
	 * Count posts matching the same criteria as the worker.
	 *
	 * @param string $id Source.
	 */
	public static function count_posts( string $id ): int {
		return self::query( $id, 0, null, 0 );
	}

	/**
	 * Use the same eligibility predicate for the preview and import.
	 *
	 * @param string   $id Source.
	 * @param int      $cursor Last imported ID.
	 * @param int|null $limit Null requests only a count.
	 * @param int      $offset Preview offset.
	 */
	private static function query( string $id, int $cursor, ?int $limit, int $offset ): int|array {
		global $wpdb;

		$count   = null === $limit;
		$types   = self::post_types();
		$params  = array( max( 0, $cursor ), ...$types, 'auto-draft', 'trash', 'inherit' );
		$slots   = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		$select  = $count ? 'COUNT(*)' : 'p.ID';
		$where   = "p.ID > %d AND p.post_type IN ($slots) AND p.post_status NOT IN (%s,%s,%s)";
		$matches = array();
		$keys    = self::meta_keys( $id );
		if ( $keys ) {
			$key_slots = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
			$matches[] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm WHERE pm.post_id = p.ID AND pm.meta_key IN ($key_slots) AND pm.meta_value <> '')";
			$params    = array_merge( $params, $keys );
		}

		// Older installations can have both legacy metadata and a partial table schema.
		if ( self::uses_table( $id ) ) {
			$table  = self::table_name( $id );
			$column = self::ident( self::source_value( self::get( $id ), array( 'post_table', 'id' ) ) );
			// Inspect optional columns once per table in this request.
			static $schemas = array();
			// phpcs:disable WordPress.DB.DirectDatabaseQuery
			$schemas[ $table ] ??= $wpdb->get_col( $wpdb->prepare( 'SHOW COLUMNS FROM %i', $table ) );
			// phpcs:enable WordPress.DB.DirectDatabaseQuery
			$available  = $schemas[ $table ];
			$fields     = array_values( array_intersect( self::table_columns( $id ), $available ) );
			$conditions = array_fill( 0, count( $fields ), "t.%i <> ''" );
			if ( $conditions && in_array( $column, $available, true ) ) {
				$matches[] = 'EXISTS (SELECT 1 FROM %i t WHERE t.%i = p.ID AND (' . implode( ' OR ', $conditions ) . '))';
				$params    = array_merge( $params, array( $table, $column ), $fields );
			}
		}
		if ( ! $matches ) {
			return $count ? 0 : array();
		}

		$sql = "SELECT $select FROM {$wpdb->posts} p WHERE $where AND (" . implode( ' OR ', $matches ) . ')';
		if ( ! $count ) {
			$sql     .= ' ORDER BY p.ID ASC LIMIT %d OFFSET %d';
			$params[] = self::clamp_limit( $limit );
			$params[] = max( 0, $offset );
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL -- Validated identifiers and bound values across source tables.
		return $count ? (int) $wpdb->get_var( $wpdb->prepare( $sql, $params ) ) : self::sanitize_post_ids( $wpdb->get_col( $wpdb->prepare( $sql, $params ) ) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
	}

	/**
	 * Load plugin API when needed.
	 *
	 * @return void
	 */
	private static function ensure_plugin_api(): void {
		if ( function_exists( 'is_plugin_active' ) || ! defined( 'ABSPATH' ) ) {
			return;
		}

		$file = ABSPATH . 'wp-admin/includes/plugin.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}

	/**
	 * Validate a database identifier.
	 *
	 * @param string $name Identifier.
	 * @return string
	 */
	private static function ident( string $name ): string {
		return preg_match( '/\A[a-z0-9_]+\z/i', $name ) ? $name : '';
	}

	/**
	 * Clamp migration page size.
	 *
	 * @param int $limit Requested limit.
	 * @return int
	 */
	private static function clamp_limit( int $limit ): int {
		return max( 1, min( 100, $limit ) );
	}

	/**
	 * Normalize post IDs.
	 *
	 * @param mixed $post_ids Post IDs.
	 * @return list<int>
	 */
	private static function sanitize_post_ids( mixed $post_ids ): array {
		if ( ! is_array( $post_ids ) ) {
			return array();
		}

		$ids = array();

		foreach ( $post_ids as $post_id ) {
			$post_id = (int) $post_id;

			if ( $post_id > 0 ) {
				$ids[ $post_id ] = true;
			}
		}

		$ids = array_keys( $ids );
		sort( $ids, SORT_NUMERIC );

		return $ids;
	}

	/**
	 * Read a nested source definition value.
	 *
	 * @param mixed    $data Source data.
	 * @param string[] $path Path segments.
	 * @return string
	 */
	private static function source_value( mixed $data, array $path ): string {
		$value = $data;

		foreach ( $path as $segment ) {
			if ( ! is_array( $value ) || ! isset( $value[ $segment ] ) ) {
				return '';
			}

			$value = $value[ $segment ];
		}

		return is_string( $value ) ? $value : '';
	}

	// phpcs:enable WordPress.DB.PreparedSQL
}
