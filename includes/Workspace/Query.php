<?php
/**
 * Shared admin list filters and ordering for workspace screens.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Workspace;

use FlagshipSEO\Editor\Focus;
use FlagshipSEO\Meta\Fields;
use WP_Query;

/** Apply read-only list filters and status ordering to WordPress queries. */
final class Query {
	/** Supported post types for the workspace tools. */
	public const TYPES = array( 'post', 'page' );

	/** Manual search title metadata key. */
	public const TITLE = '_mrqseo_title';

	/** Manual search description metadata key. */
	public const DESCRIPTION = '_mrqseo_description';

	/** Hidden from search metadata key. */
	public const NOINDEX = '_mrqseo_noindex';

	/** Read the validated list filter from the request. */
	public static function filter(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
		$value = isset( $_GET['mrqseo_filter'] ) && is_string( $_GET['mrqseo_filter'] ) ? sanitize_key( wp_unslash( $_GET['mrqseo_filter'] ) ) : '';
		return in_array( $value, array( 'missing', 'hidden', 'priority' ), true ) ? $value : '';
	}

	/** Read the bounded search text from the request. */
	public static function search(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list search.
		$search = isset( $_GET['mrqseo_search'] ) && is_string( $_GET['mrqseo_search'] ) ? sanitize_text_field( wp_unslash( $_GET['mrqseo_search'] ) ) : '';
		return mb_substr( trim( $search ), 0, 200, 'UTF-8' );
	}

	/**
	 * Build query arguments for a chosen filter.
	 *
	 * @param string $filter Validated filter key.
	 */
	public static function args( string $filter ): array {
		if ( 'missing' === $filter ) {
			return array( 'mrqseo_missing_description' => true );
		}
		if ( 'hidden' === $filter ) {
			return array(
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Explicit admin list filter.
					array(
						'key'     => self::NOINDEX,
						'value'   => array( '1', 'true', 'on', 'yes' ),
						'compare' => 'IN',
					),
				),
			);
		}
		if ( 'priority' === $filter ) {
			return array(
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Explicit admin list filter.
					array(
						'key'     => Focus::PRIORITY,
						'value'   => '1',
						'compare' => '=',
					),
				),
			);
		}
		return array();
	}

	/**
	 * Restrict an existing query to the selected filter.
	 *
	 * @param WP_Query $query  Query object.
	 * @param string   $filter Validated filter key.
	 */
	public static function apply( WP_Query $query, string $filter ): void {
		$args = self::args( $filter );
		if ( empty( $args ) ) {
			return;
		}
		if ( isset( $args['mrqseo_missing_description'] ) ) {
			$query->set( 'mrqseo_missing_description', true );
			return;
		}
		$previous = $query->get( 'meta_query' );
		$query->set( 'meta_query', array_merge( is_array( $previous ) ? $previous : array(), $args['meta_query'] ) );
	}

	/**
	 * Narrow the main posts and pages list query.
	 *
	 * @param WP_Query $query Main query.
	 */
	public static function admin( WP_Query $query ): void {
		if ( ! isset( $GLOBALS['pagenow'] ) || 'edit.php' !== $GLOBALS['pagenow'] || ! $query->is_main_query() || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$type = $query->get( 'post_type' );
		if ( empty( $type ) ) {
			$type = 'post';
		}
		if ( ! in_array( $type, self::TYPES, true ) ) {
			return;
		}
		self::apply( $query, self::filter() );
	}

	/**
	 * Exclude posts that already have a usable description.
	 *
	 * @param string   $where Existing WHERE clause.
	 * @param WP_Query $query Current query.
	 */
	public static function where( string $where, WP_Query $query ): string {
		if ( ! $query->get( 'mrqseo_missing_description' ) ) {
			return $where;
		}
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Paginated admin filter over indexed metadata keys.
		$manual    = $wpdb->prepare( "SELECT 1 FROM {$wpdb->postmeta} mrqseo_m WHERE mrqseo_m.post_id = {$wpdb->posts}.ID AND mrqseo_m.meta_key = %s AND TRIM(mrqseo_m.meta_value) <> ''", self::DESCRIPTION );
		$generated = $wpdb->prepare( "SELECT 1 FROM {$wpdb->postmeta} mrqseo_g WHERE mrqseo_g.post_id = {$wpdb->posts}.ID AND mrqseo_g.meta_key = %s AND mrqseo_g.meta_value LIKE %s AND mrqseo_g.meta_value NOT LIKE %s", Fields::GENERATED, '%"text";s:%', '%"text";s:0:""%' );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery
		return $where . " AND NOT ( TRIM({$wpdb->posts}.post_excerpt) <> '' OR EXISTS ( {$manual} ) OR EXISTS ( {$generated} ) )";
	}

	/**
	 * Order the SEO column from attention to good, or the reverse.
	 *
	 * @param array    $clauses SQL clauses.
	 * @param WP_Query $query   Current query.
	 */
	public static function clauses( array $clauses, WP_Query $query ): array {
		if ( 'mrqseo_seo' !== $query->get( 'orderby' ) ) {
			return $clauses;
		}
		global $wpdb;
		$order = 'ASC' === strtoupper( (string) $query->get( 'order' ) ) ? 'ASC' : 'DESC';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Explicit admin list ordering over indexed metadata keys.
		$hidden      = $wpdb->prepare( "EXISTS (SELECT 1 FROM {$wpdb->postmeta} mrqseo_sh WHERE mrqseo_sh.post_id = {$wpdb->posts}.ID AND mrqseo_sh.meta_key = %s AND mrqseo_sh.meta_value NOT IN ('', '0', 'false'))", self::NOINDEX );
		$manual_desc = $wpdb->prepare( "EXISTS (SELECT 1 FROM {$wpdb->postmeta} mrqseo_sd WHERE mrqseo_sd.post_id = {$wpdb->posts}.ID AND mrqseo_sd.meta_key = %s AND TRIM(mrqseo_sd.meta_value) <> '')", self::DESCRIPTION );
		$generated   = $wpdb->prepare( "EXISTS (SELECT 1 FROM {$wpdb->postmeta} mrqseo_sg WHERE mrqseo_sg.post_id = {$wpdb->posts}.ID AND mrqseo_sg.meta_key = %s AND mrqseo_sg.meta_value LIKE %s AND mrqseo_sg.meta_value NOT LIKE %s)", Fields::GENERATED, '%"text";s:%', '%"text";s:0:""%' );
		$title       = $wpdb->prepare( "EXISTS (SELECT 1 FROM {$wpdb->postmeta} mrqseo_st WHERE mrqseo_st.post_id = {$wpdb->posts}.ID AND mrqseo_st.meta_key = %s AND TRIM(mrqseo_st.meta_value) <> '')", self::TITLE );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery
		$rank               = "CASE WHEN {$hidden} THEN 0 WHEN NOT ( TRIM({$wpdb->posts}.post_excerpt) <> '' OR {$manual_desc} OR {$generated} ) THEN 0 WHEN NOT {$title} THEN 1 ELSE 2 END";
		$clauses['orderby'] = "{$rank} {$order}, {$wpdb->posts}.post_date {$order}";
		return $clauses;
	}
}
