<?php
/**
 * Private reusable entity post types. @package FlagshipSEO
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Schema;

use FlagshipSEO\Settings;
use FlagshipSEO\UX\Mode;
use FlagshipSEO\UX\Copy;

/** Register people, places, products, services and topics when enabled. */
final class Entities {

	/** Entity keys mapped to post type names. */
	public const TYPES = array(
		'person'  => 'mrqseo_person',
		'place'   => 'mrqseo_place',
		'product' => 'mrqseo_product',
		'service' => 'mrqseo_service',
		'topic'   => 'mrqseo_topic',
	);

	/** Register post types only when the advanced switch is on. */
	public static function register(): void {
		$options = Options::settings( Settings::site()->get()['schema'] ?? array() );
		if ( empty( $options['entities'] ) ) {
			return;
		}
		foreach ( self::TYPES as $key => $slug ) {
			$single = Copy::text( 'schema.entity-' . $key . '-single' );
			$plural = Copy::text( 'schema.entity-' . $key . '-plural' );
			register_post_type(
				$slug,
				array(
					'labels'       => array(
						'name'          => $plural,
						'singular_name' => $single,
						'menu_name'     => $plural,
						'add_new_item'  => sprintf( Copy::text( 'schema.entity-add' ), $single ),
						'edit_item'     => sprintf( Copy::text( 'schema.entity-edit' ), $single ),
						'search_items'  => sprintf( Copy::text( 'schema.entity-search' ), $plural ),
						'not_found'     => Copy::text( 'schema.entity-none' ),
					),
					'public'       => false,
					'show_ui'      => is_admin() && Mode::advanced() && current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ),
					'show_in_rest' => false,
					'can_export'   => false,
					'capabilities' => array_fill_keys( array( 'edit_posts', 'publish_posts', 'delete_posts', 'edit_others_posts', 'edit_published_posts', 'delete_published_posts', 'delete_others_posts', 'create_posts' ), \FlagshipSEO\Access\Roles::CAPABILITY ),
					'map_meta_cap' => true,
					'supports'     => array( 'title', 'editor', 'thumbnail', 'custom-fields' ),
					'rewrite'      => false,
					'query_var'    => false,
					'menu_icon'    => 'dashicons-id-alt',
				)
			);
		}
	}
	/**
	 * Only a published, unprotected reusable title is eligible for public use.
	 *
	 * @param int $id Selected record.
	 */
	public static function title( int $id ): string {
		$item = $id > 0 ? get_post( $id ) : null;
		if ( ! $item || ! in_array( $item->post_type, self::TYPES, true ) || ! post_type_exists( $item->post_type ) ||
			'publish' !== $item->post_status || '' !== $item->post_password || empty( Settings::site()->get()['schema']['entities'] ) ) {
			return '';
		}
		return wp_strip_all_tags( $item->post_title );
	}

	/** Share a single list of reusable titles between advanced mapping fields. */
	public static function choices(): void {
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) || ! post_type_exists( self::TYPES['person'] ) ) {
			return;
		}
		$items = get_posts(
			array(
				'post_type'              => array_values( self::TYPES ),
				'post_status'            => 'publish',
				'has_password'           => false,
				'posts_per_page'         => 100,
				'orderby'                => 'modified',
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		echo '<p>' . esc_html( Copy::text( 'schema.reuse' ) ) . '</p><datalist id="mrqseo-schema-entities-list">';
		foreach ( $items as $item ) {
			echo '<option value="entity:' . absint( $item->ID ) . '">' . esc_html( $item->post_title ) . '</option>';
		}
		echo '</datalist>';
	}
}
