<?php
/**
 * Posts and pages list column, filters and Quick Edit fields.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Workspace;

use FlagshipSEO\Meta\Fields;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use WP_Post;

/** Add a simple SEO status column and inline controls to WordPress lists. */
final class ListTable {
	/** Sortable column key. */
	public const COLUMN = 'mrqseo_seo';

	/** Register list table hooks. */
	public function register(): void {
		foreach ( Query::TYPES as $type ) {
			add_filter( "manage_{$type}_posts_columns", array( $this, 'columns' ) );
			add_action( "manage_{$type}_posts_custom_column", array( $this, 'column' ), 10, 2 );
			add_filter( "manage_edit-{$type}_sortable_columns", array( $this, 'sortable' ) );
		}
		add_action( 'restrict_manage_posts', array( $this, 'filters' ), 10, 2 );
		add_action( 'quick_edit_custom_box', array( $this, 'quick_edit' ), 10, 2 );
		add_action( 'save_post', array( $this, 'save_quick' ), 20, 2 );
		add_action( 'pre_get_posts', array( Query::class, 'admin' ) );
		add_filter( 'posts_where', array( Query::class, 'where' ), 10, 2 );
		add_filter( 'posts_clauses', array( Query::class, 'clauses' ), 10, 2 );
	}

	/**
	 * Add the SEO column header.
	 *
	 * @param array $columns Existing columns.
	 */
	public function columns( array $columns ): array {
		$columns[ self::COLUMN ] = Copy::text( 'workspace.column' );
		return $columns;
	}

	/**
	 * Make the SEO column sortable.
	 *
	 * @param array $columns Sortable columns.
	 */
	public function sortable( array $columns ): array {
		$columns[ self::COLUMN ] = self::COLUMN;
		return $columns;
	}

	/**
	 * Render the status label, icon, tooltip and Quick Edit source values.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 */
	public function column( string $column, int $post_id ): void {
		if ( self::COLUMN !== $column ) {
			return;
		}
		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, Query::TYPES, true ) ) {
			return;
		}
		$description = Fields::get( $post, 'description' );
		echo '<div class="mrqseo-quick-data" hidden data-title="' . esc_attr( Status::title( $post ) ) . '" data-description="' . esc_attr( is_string( $description ) ? $description : '' ) . '"></div>';
		Status::render( $post );
	}

	/**
	 * Add the list filter to posts and pages toolbars.
	 *
	 * @param string $post_type Current post type.
	 * @param string $which     Toolbar position.
	 */
	public function filters( $post_type, $which = 'top' ): void {
		if ( 'top' !== $which || ! in_array( $post_type, Query::TYPES, true ) || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		echo '<div class="mrqseo-list-filter">';
		Field::render(
			'workspace.filter',
			'select',
			array(
				'name'    => 'mrqseo_filter',
				'value'   => Query::filter(),
				'choices' => array(
					''         => Copy::text( 'workspace.filter-all' ),
					'missing'  => Copy::text( 'workspace.filter-missing' ),
					'hidden'   => Copy::text( 'workspace.filter-hidden' ),
					'priority' => Copy::text( 'workspace.filter-priority' ),
				),
				'record'  => true,
			)
		);
		echo '</div>';
	}

	/**
	 * Add search title and description fields to the Quick Edit panel.
	 *
	 * @param string $column    Custom column key.
	 * @param string $post_type Current post type.
	 */
	public function quick_edit( string $column, string $post_type ): void {
		if ( self::COLUMN !== $column || ! in_array( $post_type, Query::TYPES, true ) || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		Field::render(
			'editor.title',
			'text',
			array(
				'id'     => 'mrqseo-quick-title',
				'name'   => 'mrqseo_title',
				'value'  => '',
				'record' => true,
			)
		);
		Field::render(
			'editor.description',
			'textarea',
			array(
				'id'     => 'mrqseo-quick-description',
				'name'   => 'mrqseo_description',
				'value'  => '',
				'rows'   => 2,
				'record' => true,
			)
		);
	}

	/**
	 * Save Quick Edit search fields after WordPress verifies the inline edit.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public function save_quick( int $post_id, WP_Post $post ): void {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! in_array( $post->post_type, Query::TYPES, true ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- The inline edit nonce and capability are verified below.
		if ( ! isset( $_POST['_inline_edit'], $_POST['mrqseo_title'], $_POST['mrqseo_description'] ) || ! is_string( $_POST['_inline_edit'] ) || ! is_string( $_POST['mrqseo_title'] ) || ! is_string( $_POST['mrqseo_description'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['_inline_edit'] ) );
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Fields::save sanitizes each value using its schema.
		$title = wp_unslash( $_POST['mrqseo_title'] );
		$text  = wp_unslash( $_POST['mrqseo_description'] );
		// phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		if ( ! wp_verify_nonce( $nonce, 'inlineeditnonce' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		Fields::save(
			$post,
			array(
				'title'       => $title,
				'description' => $text,
			)
		);
	}
}
