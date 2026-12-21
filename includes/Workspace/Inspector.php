<?php
/**
 * Front-end admin bar inspector for the current page.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Workspace;

use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Mode;
use WP_Admin_Bar;
use WP_Post;

/** Show the saved search details for the current page in Advanced mode. */
final class Inspector {
	/**
	 * Describe the saved search details of one page.
	 *
	 * @param WP_Post $post Page or post.
	 * @return array<string, array{0: string, 1: string}> Label and value pairs.
	 */
	public static function items( WP_Post $post ): array {
		$title       = Status::title( $post );
		$description = Status::description( $post );
		return array(
			'title'       => array( Copy::text( 'meta.title' ), '' !== $title ? $title : Copy::text( 'workspace.suggested-title' ) ),
			'description' => array( Copy::text( 'meta.description' ), '' !== $description ? $description : Copy::text( 'workspace.missing-description' ) ),
			'hidden'      => array( Copy::text( 'editor.noindex' ), Copy::text( Status::hidden( $post ) ? 'workspace.yes' : 'workspace.no' ) ),
			'priority'    => array( Copy::text( 'workspace.priority' ), Copy::text( Status::priority( $post ) ? 'workspace.yes' : 'workspace.no' ) ),
			'updated'     => array( Copy::text( 'workspace.updated' ), get_the_modified_date( get_option( 'date_format' ), $post ) ),
		);
	}

	/**
	 * Add the inspector node and its lines to the front-end toolbar.
	 *
	 * @param WP_Admin_Bar $bar Toolbar.
	 */
	public static function bar( WP_Admin_Bar $bar ): void {
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) || ! Mode::advanced() ) {
			return;
		}
		$queried = get_queried_object();
		if ( ! $queried instanceof WP_Post || ! in_array( $queried->post_type, Query::TYPES, true ) ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'mrqseo-inspector',
				'title' => esc_html( Copy::text( 'workspace.inspector' ) ),
			)
		);
		foreach ( self::items( $queried ) as $key => list( $label, $value ) ) {
			/* translators: 1: Item name, 2: Value. */
			$line = sprintf( Copy::text( 'workspace.inspector-line' ), $label, $value );
			$bar->add_node(
				array(
					'id'     => 'mrqseo-inspector-' . $key,
					'parent' => 'mrqseo-inspector',
					'title'  => esc_html( $line ),
					'meta'   => array( 'title' => $line ),
				)
			);
		}
	}
}
