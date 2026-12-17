<?php
/**
 * Indexed post lookups for primary keyphrases.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Editor;

use WP_Post;
use WP_Term;

/** Uses WordPress's indexed term slugs and relationships as a lookup table. */
final class KeyphraseIndex {

	/** Private taxonomy that holds hashes of primary keyphrases. */
	public const TAXONOMY = 'mrqseo_primary_phrase';

	/** Background index maintenance. */
	public const JOB = 'mrqseo_prune_keyphrases';

	/** Arrange one daily pass, including terms left by earlier releases. */
	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::JOB ) ) {
			wp_schedule_single_event( time() + DAY_IN_SECONDS, self::JOB );
		}
	}

	/** Remove only unused hashes. Drafts can have relationships despite a zero published count. */
	public static function prune(): void {
		global $wpdb;
		if ( ! wp_doing_cron() ) {
			return;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- The term count does not include all object statuses.
		$ids     = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT t.term_id FROM {$wpdb->term_taxonomy} t LEFT JOIN {$wpdb->term_relationships} r ON r.term_taxonomy_id = t.term_taxonomy_id WHERE t.taxonomy = %s AND r.object_id IS NULL LIMIT 25",
				self::TAXONOMY
			)
		);
		$removed = 0;
		foreach ( $ids as $id ) {
			if ( array() === get_objects_in_term( (int) $id, self::TAXONOMY ) && true === wp_delete_term( (int) $id, self::TAXONOMY ) ) {
				++$removed;
			}
		}
		if ( 25 === $removed ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::JOB );
		} else {
			self::schedule();
		}
	}

	/** Register the hidden taxonomy for public content types. */
	public static function register(): void {
		register_taxonomy(
			self::TAXONOMY,
			array_values( get_post_types( array( 'public' => true ) ) ),
			array(
				'public'       => false,
				'show_ui'      => false,
				'show_in_rest' => false,
				'query_var'    => false,
				'rewrite'      => false,
				'meta_box_cb'  => false,
				'capabilities' => array_fill_keys( array( 'manage_terms', 'edit_terms', 'delete_terms', 'assign_terms' ), 'do_not_allow' ),
			)
		);
	}

	/**
	 * Replace the derived index entry with the saved primary phrase.
	 *
	 * @param WP_Post $post Edited post.
	 */
	public static function sync( WP_Post $post ): void {
		register_taxonomy_for_object_type( self::TAXONOMY, $post->post_type );
		$primary = Focus::get( $post )['primary'];
		wp_set_object_terms( $post->ID, '' === $primary ? array() : array( Focus::key( $primary ) ), self::TAXONOMY );
	}

	/**
	 * Check whether a matching post is visible to the authenticated editor.
	 *
	 * @param string $primary Clean primary phrase.
	 * @param int    $except  Current post ID, or zero when editing a term.
	 * @return bool Whether another eligible post uses the phrase.
	 */
	public static function has_match( string $primary, int $except ): bool {
		if ( '' === $primary ) {
			return false;
		}
		$key  = Focus::key( $primary );
		$term = get_term_by( 'slug', $key, self::TAXONOMY );
		if ( ! $term instanceof WP_Term ) {
			return false;
		}

		$constraints = array(
			'post_type'              => array_values( get_post_types( array( 'public' => true ) ) ),
			'post__not_in'           => $except > 0 ? array( $except ) : array(),
			'posts_per_page'         => 25,
			'orderby'                => 'ID',
			'order'                  => 'ASC',
			'update_post_term_cache' => false,
			'ignore_sticky_posts'    => true,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Look up an exact indexed term taxonomy ID.
			'tax_query'              => array(
				array(
					'taxonomy'         => self::TAXONOMY,
					'field'            => 'term_taxonomy_id',
					'terms'            => array( $term->term_taxonomy_id ),
					'include_children' => false,
				),
			),
		);
		$public = array(
			'post_status'  => array_values( get_post_stati( array( 'public' => true ) ) ),
			'has_password' => false,
		);
		if ( self::visible_match( get_posts( $constraints + $public ), $key ) ) {
			return true;
		}

		$statuses = array_values( array_diff( get_post_stati(), array( 'trash', 'auto-draft' ) ) );
		$own      = array(
			'post_status' => $statuses,
			'author'      => get_current_user_id(),
		);
		if ( self::visible_match( get_posts( $constraints + $own ), $key ) ) {
			return true;
		}
		$editable = array_filter( get_post_types( array( 'public' => true ), 'objects' ), static fn ( $type ): bool => current_user_can( $type->cap->edit_others_posts ) );
		if ( ! $editable ) {
			return false;
		}
		$constraints['post_type'] = array_keys( $editable );
		$others                   = array(
			'post_status'    => $statuses,
			'author__not_in' => array( get_current_user_id() ),
		);
		return self::visible_match( get_posts( $constraints + $others ), $key );
	}

	/**
	 * Verify access and ignore stale relationships before returning any match.
	 *
	 * @param array  $posts Indexed candidate posts.
	 * @param string $key   Requested phrase hash.
	 * @return bool Whether a candidate is accessible and still uses the phrase.
	 */
	private static function visible_match( array $posts, string $key ): bool {
		foreach ( $posts as $post ) {
			if ( ( '' === $post->post_password && is_post_publicly_viewable( $post ) ) || current_user_can( 'edit_post', $post->ID ) ) {
				if ( Focus::key( Focus::get( $post )['primary'] ) === $key ) {
					return true;
				}
			}
		}
		return false;
	}

	/** Delete the derived index in small batches during opt-in uninstall. */
	public static function purge(): void {
		if ( ! taxonomy_exists( self::TAXONOMY ) ) {
			self::register();
		}
		global $wpdb;
		$cursor = 0;
		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Advance past failed deletions during opt-in cleanup.
			$ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT term_id FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s AND term_id > %d ORDER BY term_id LIMIT 100",
					self::TAXONOMY,
					$cursor
				)
			);
			foreach ( $ids as $id ) {
				$cursor = (int) $id;
				wp_delete_term( $cursor, self::TAXONOMY );
			}
			$more = 100 === count( $ids );
		} while ( $more );
	}
}
