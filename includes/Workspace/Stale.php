<?php
/**
 * Report of published posts and pages that have not been updated recently.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Workspace;

use FlagshipSEO\Editor\Focus;
use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Navigation;
use WP_Query;

/** List older content with priority pages first. */
final class Stale {
	/** Rows per page. */
	public const PER_PAGE = 20;

	/** Register the ordering hook. */
	public static function register(): void {
		add_filter( 'posts_clauses', array( self::class, 'clauses' ), 10, 2 );
	}

	/**
	 * GMT cutoff before which a page counts as old.
	 *
	 * @param int $months Months without updates.
	 */
	public static function cutoff( int $months ): string {
		$months = max( Options::MIN_MONTHS, $months );
		return gmdate( 'Y-m-d H:i:s', strtotime( "-{$months} months", time() ) );
	}

	/**
	 * Query older published posts and pages.
	 *
	 * @param int $months Months without updates.
	 * @param int $page   Page number.
	 */
	public static function query( int $months, int $page = 1 ): WP_Query {
		return new WP_Query(
			array(
				'post_type'           => Query::TYPES,
				'post_status'         => 'publish',
				'posts_per_page'      => self::PER_PAGE,
				'paged'               => max( 1, $page ),
				'ignore_sticky_posts' => true,
				'mrqseo_stale'        => true,
				'date_query'          => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_date_query -- Bounded admin report.
					array(
						'column'    => 'post_modified_gmt',
						'before'    => self::cutoff( $months ),
						'inclusive' => true,
					),
				),
			)
		);
	}

	/**
	 * Put priority pages first, then the oldest updates.
	 *
	 * @param array    $clauses SQL clauses.
	 * @param WP_Query $query   Current query.
	 */
	public static function clauses( array $clauses, WP_Query $query ): array {
		if ( ! $query->get( 'mrqseo_stale' ) ) {
			return $clauses;
		}
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Admin report ordering over indexed priority metadata.
		$clauses['orderby'] = $wpdb->prepare( "EXISTS (SELECT 1 FROM {$wpdb->postmeta} mrqseo_sp WHERE mrqseo_sp.post_id = {$wpdb->posts}.ID AND mrqseo_sp.meta_key = %s AND mrqseo_sp.meta_value = '1') DESC, {$wpdb->posts}.post_modified_gmt ASC, {$wpdb->posts}.ID DESC", Focus::PRIORITY );
		return $clauses;
	}

	/**
	 * Render the stale content tab.
	 *
	 * @param array $settings Site settings.
	 */
	public static function render( array $settings ): void {
		if ( empty( $settings['modules']['workspace'] ) ) {
			echo '<p><a href="' . esc_url( Navigation::url( 'modules' ) ) . '">' . esc_html( Copy::text( 'ui.paused' ) ) . '</a></p>';
			return;
		}
		$months = Options::months( $settings['workspace']['months'] ?? Options::DEFAULT_MONTHS );
		$page   = max( 1, absint( Navigation::param( 'paged' ) ) );
		echo '<h2>' . esc_html( Copy::text( 'workspace.stale' ) ) . '</h2><p>' . esc_html( Copy::text( 'workspace.stale-explain' ) ) . '</p>';
		echo '<form class="mrqseo-options" method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
		settings_fields( Settings::OPTION );
		Field::render(
			'workspace.months',
			'number',
			array(
				'id'    => 'mrqseo-workspace-months',
				'name'  => Settings::OPTION . '[workspace][months]',
				'value' => $months,
			)
		);
		submit_button( Copy::text( 'ui.save' ) );
		echo '</form>';
		$query = self::query( $months, $page );
		if ( ! $query->posts ) {
			echo '<p>' . esc_html( Copy::text( 'workspace.stale-none' ) ) . '</p>';
			return;
		}
		echo '<p>' . esc_html( sprintf( Copy::text( 'workspace.stale-count' ), (int) $query->found_posts, $months ) ) . '</p>';
		echo '<table class="widefat striped mrqseo-stale"><thead><tr>';
		foreach ( array( 'col-page', 'col-updated', 'col-priority' ) as $key ) {
			echo '<th scope="col">' . esc_html( Copy::text( 'workspace.' . $key ) ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $query->posts as $post ) {
			$link = get_edit_post_link( $post->ID, 'raw' );
			echo '<tr><th scope="row"><a href="' . esc_url( (string) $link ) . '">' . esc_html( get_the_title( $post ) ) . '</a> <a class="button" href="' . esc_url( (string) $link ) . '">' . esc_html( Copy::text( 'workspace.stale-link' ) ) . '</a></th>';
			echo '<td>' . esc_html( get_the_modified_date( get_option( 'date_format' ), $post ) ) . '</td>';
			echo '<td>' . ( Focus::priority( $post ) ? esc_html( Copy::text( 'workspace.stale-priority' ) ) : '' ) . '</td></tr>';
		}
		echo '</tbody></table>';
		if ( $query->max_num_pages > 1 ) {
			echo '<p class="mrqseo-pages">';
			if ( $page > 1 ) {
				echo '<a href="' . esc_url( add_query_arg( 'paged', $page - 1, Navigation::url( 'stale' ) ) ) . '">' . esc_html( Copy::text( 'ui.previous' ) ) . '</a> ';
			}
			echo esc_html( sprintf( Copy::text( 'workspace.pages' ), $page, (int) $query->max_num_pages ) );
			if ( $page < $query->max_num_pages ) {
				echo ' <a href="' . esc_url( add_query_arg( 'paged', $page + 1, Navigation::url( 'stale' ) ) ) . '">' . esc_html( Copy::text( 'ui.next' ) ) . '</a>';
			}
			echo '</p>';
		}
	}
}
