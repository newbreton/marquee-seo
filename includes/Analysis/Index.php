<?php
/**
 * Private metadata fingerprints for duplicate checks.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Analysis;

use FlagshipSEO\Background\Manager;
use FlagshipSEO\Editor\Focus;
use FlagshipSEO\Meta\Descriptions;
use FlagshipSEO\Meta\Fields;
use FlagshipSEO\Meta\Page;
use FlagshipSEO\Meta\TitleTemplate;
use FlagshipSEO\Settings;
use WP_Post;

/** Reuse indexed term relationships. Never store page text in term names. */
final class Index {
	public const TAXONOMY = 'mrqseo_snippet_hash';
	public const JOB      = 'mrqseo_index_snippets';
	public const CURSOR   = 'mrqseo_snippet_cursor';

	/** Register a private, non-queryable taxonomy. */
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

	/** Schedule a one-time, resumable index of existing metadata. */
	public static function schedule(): void {
		if ( current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) && 'done' !== get_option( self::CURSOR ) ) {
			Manager::schedule( self::JOB );
		}
	}

	/**
	 * Seed metadata without rendering posts or running loopbacks.
	 *
	 * @param Settings $settings Site configuration.
	 */
	public static function batch( Settings $settings ): void {
		if ( ! wp_doing_cron() ) {
			return;
		}
		Manager::run(
			self::JOB,
			static function () use ( $settings ) {
				global $wpdb;
				$cursor = get_option( self::CURSOR, 0 );
				if ( 'done' === $cursor ) {
					return;
				}
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Bounded keyset scan in a cron worker.
				$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID > %d AND post_status='publish' AND post_password='' ORDER BY ID LIMIT 20", $cursor ) );
				foreach ( $ids as $id ) {
					$cursor = (int) $id;
					$post   = get_post( $cursor );
					if ( $post && is_post_publicly_viewable( $post ) && ! get_post_meta( $cursor, Worker::RESULT, true ) ) {
						self::sync( $post, self::values( $post, $settings, array() ) );
					}
				}
				$more = 20 === count( $ids );
				update_option( self::CURSOR, $more ? $cursor : 'done', false );
				if ( $more ) {
					Manager::schedule( self::JOB );
				}
			}
		);
	}

	/**
	 * Prefer manual fields, then rendered metadata, then the saved preview.
	 *
	 * @param WP_Post  $post Saved item.
	 * @param Settings $settings Site settings.
	 * @param array    $head Observed head values.
	 */
	public static function values( WP_Post $post, Settings $settings, array $head ): array {
		$page        = new Page( $post );
		$home        = 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === $post->ID;
		$parts       = array( 'title' => $home ? get_bloginfo( 'name' ) : get_the_title( $post ) );
		$options     = $settings->get();
		$enabled     = $options['modules']['meta'] ?? true;
		$title       = $enabled ? Fields::text( Fields::get( $post, 'title' ) ) : '';
		$description = $enabled ? Fields::text( Fields::get( $post, 'description' ) ) : '';
		if ( '' === $title ) {
			$title = Fields::text( $head['title'] ?? '' );
		}
		if ( '' === $title && $enabled ) {
			$template = $page->template( $options['title_templates'] );
			$title    = Fields::text( wptexturize( TitleTemplate::render( $template, static fn( $key ) => $page->variable( $key, $parts ) ) ) );
		}
		if ( '' === $description && is_string( $head['description'] ?? null ) ) {
			$description = Fields::text( $head['description'] );
		}
		if ( '' === $description && $enabled ) {
			$description = Descriptions::excerpt_or_cache( $post );
		}
		return array(
			'title'       => '' !== $title ? $title : Fields::text( $parts['title'] ),
			'description' => $description,
		);
	}

	/**
	 * Replace hashes and remove abandoned terms.
	 *
	 * @param WP_Post $post Post.
	 * @param array   $values Effective metadata.
	 */
	public static function sync( WP_Post $post, array $values ): void {
		if ( ! taxonomy_exists( self::TAXONOMY ) ) {
			self::register();
		}
		$names = array();
		if ( is_post_publicly_viewable( $post ) && '' === $post->post_password ) {
			foreach ( $values as $field => $value ) {
				if ( '' !== $value ) {
					$names[] = $field . '-' . Focus::key( $value );
				}
			}
		}
		$old = wp_get_object_terms( $post->ID, self::TAXONOMY );
		wp_set_object_terms( $post->ID, $names, self::TAXONOMY );
		if ( is_array( $old ) ) {
			foreach ( $old as $term ) {
				if ( ! in_array( $term->slug, $names, true ) && ! self::linked( $term->term_taxonomy_id ) ) {
					wp_delete_term( $term->term_id, self::TAXONOMY );
				}
			}
		}
	}

	/**
	 * Check for remaining references without loading a list of matching posts.
	 *
	 * @param int $taxonomy_id Term taxonomy ID.
	 */
	private static function linked( int $taxonomy_id ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Bounded indexed lookup in cron.
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT object_id FROM {$wpdb->term_relationships} WHERE term_taxonomy_id=%d LIMIT 1", $taxonomy_id ) );
	}

	/**
	 * Look for another published, unprotected post with the same hash.
	 *
	 * @param int    $id Current post.
	 * @param string $field Snippet field.
	 * @param string $value Effective text.
	 */
	public static function duplicate( int $id, string $field, string $value ): bool {
		if ( '' === $value ) {
			return false;
		}
		$term = get_term_by( 'slug', $field . '-' . Focus::key( $value ), self::TAXONOMY );
		if ( ! $term ) {
			return false;
		}
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Indexed existence check in a background job.
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT p.ID FROM {$wpdb->term_relationships} r JOIN {$wpdb->posts} p ON p.ID=r.object_id WHERE r.term_taxonomy_id=%d AND p.ID<>%d AND p.post_status='publish' AND p.post_password='' LIMIT 1", $term->term_taxonomy_id, $id ) );
	}

	/** Remove only plugin-owned terms on opt-in uninstall. */
	public static function purge(): void {
		self::register();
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
		delete_option( self::CURSOR );
	}
}
