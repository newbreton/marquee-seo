<?php
/**
 * Private reusable entity post types. @package FlagshipSEO
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Schema;

use FlagshipSEO\Settings;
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
					'show_ui'      => true,
					'show_in_rest' => true,
					'supports'     => array( 'title', 'editor', 'thumbnail', 'custom-fields' ),
					'rewrite'      => false,
					'query_var'    => false,
					'menu_icon'    => 'dashicons-id-alt',
				)
			);
		}
	}
}
