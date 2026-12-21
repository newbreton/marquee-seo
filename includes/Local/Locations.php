<?php
/**
 * Local business locations.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Local;

use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;

/** Manage records independently of the public display switch. */
final class Locations {
	public const TYPE = 'mrqseo_location';
	public const META = '_mrqseo_location';

	/** Allow setup and record management even while output is paused. */
	public static function hooks(): void {
		// Keep existing shortcodes invisible when public output is paused.
		add_shortcode( 'mrqseo_locations', '__return_empty_string' );
		add_action( 'init', array( self::class, 'register' ) );
		add_action( 'mrqseo_register_wizard_steps', array( Setup::class, 'register' ) );
		add_action( 'save_post_' . self::TYPE, array( Form::class, 'save' ), 10, 2 );
		add_action( 'wp_after_insert_post', array( self::class, 'published_first' ), 10, 2 );
	}

	/** Restrict the records to site administrators. */
	public static function register(): void {
		register_post_type(
			self::TYPE,
			array(
				'labels'               => array(
					'name'          => Copy::text( 'local.title' ),
					'singular_name' => Copy::text( 'local.single' ),
					'add_new_item'  => Copy::text( 'local.add' ),
					'edit_item'     => Copy::text( 'local.edit' ),
				),
				'public'               => false,
				'show_ui'              => true,
				'show_in_rest'         => false,
				'can_export'           => false,
				'rewrite'              => false,
				'query_var'            => false,
				'supports'             => array( 'title' ),
				'menu_icon'            => 'dashicons-location',
				'register_meta_box_cb' => array( Form::class, 'box' ),
				'map_meta_cap'         => false,
				'capabilities'         => array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'delete_posts', 'publish_posts', 'read_private_posts', 'create_posts' ), \FlagshipSEO\Access\Roles::CAPABILITY ),
			)
		);
	}

	/**
	 * Enable once so later edits respect a deliberate pause.
	 *
	 * @param int      $id Record ID.
	 * @param \WP_Post $post Saved record.
	 */
	public static function published_first( int $id, \WP_Post $post ): void {
		if ( self::TYPE !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password || '' === trim( $post->post_title ) || get_option( 'mrqseo_local_started' ) ) {
			return;
		}
		$options = Settings::site()->get();
		if ( ! $options['modules']['local'] ) {
			$options['modules']['local'] = true;
			if ( ! update_option( Settings::OPTION, $options ) ) {
				return;
			}
		}
		update_option( 'mrqseo_local_started', 1, false );
	}

	/** Public records only. WordPress caches the query and primes metadata. */
	public static function published(): array {
		$items = get_posts(
			array(
				'post_type'              => self::TYPE,
				'post_status'            => 'publish',
				'has_password'           => false,
				'posts_per_page'         => -1,
				'orderby'                => array(
					'title' => 'ASC',
					'ID'    => 'ASC',
				),
				'update_post_term_cache' => false,
			)
		);
		return array_values( array_filter( $items, static fn( $item ) => '' !== trim( $item->post_title ) && '' === $item->post_password && 'publish' === $item->post_status && self::TYPE === $item->post_type ) );
	}

	/**
	 * Read a location's public details.
	 *
	 * @param int $id Record ID.
	 */
	public static function details( int $id ): array {
		$data = get_post_meta( $id, self::META, true );
		return is_array( $data ) ? $data : array();
	}
}
