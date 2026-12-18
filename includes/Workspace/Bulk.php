<?php
/**
 * Bulk editor for post and page search fields.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Workspace;

use FlagshipSEO\Editor\Focus;
use FlagshipSEO\Meta\Fields;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Navigation;
use WP_Post;
use WP_Query;

/** Paginated inline editor on the Content screen. */
final class Bulk {
	/** Rows per page. */
	public const PER_PAGE = 20;

	/** Save one reviewed row through a signed AJAX request. */
	public static function save(): void {
		check_ajax_referer( 'mrqseo_workspace_save' );
		$id   = isset( $_POST['id'] ) && is_scalar( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$post = $id ? get_post( $id ) : null;
		if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, Query::TYPES, true ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_send_json_error( array(), 403 );
		}
		foreach ( array( 'title', 'description', 'noindex', 'priority' ) as $key ) {
			if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
				wp_send_json_error( array(), 400 );
			}
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above; fields are sanitized by Fields::save and sanitize_key.
		$raw      = wp_unslash( $_POST );
		$noindex  = sanitize_key( $raw['noindex'] );
		$priority = sanitize_key( $raw['priority'] );
		if ( ! in_array( $noindex, array( '0', '1' ), true ) || ! in_array( $priority, array( '0', '1' ), true ) ) {
			wp_send_json_error( array(), 400 );
		}
		Fields::save(
			$post,
			array(
				'title'       => $raw['title'],
				'description' => $raw['description'],
				'noindex'     => $noindex,
			)
		);
		Focus::save( $post, array( 'priority' => $priority ) );
		$fresh = get_post( $id );
		$state = Status::state( $fresh instanceof WP_Post ? $fresh : $post );
		$saved = $fresh instanceof WP_Post ? $fresh : $post;
		wp_send_json_success(
			array(
				'title'       => Fields::text( Fields::get( $saved, 'title' ) ),
				'description' => Fields::text( Fields::get( $saved, 'description' ) ),
				'level'       => $state['level'],
				'label'       => $state['label'],
				'tooltip'     => $state['tooltip'],
				'icon'        => $state['icon'],
			)
		);
	}

	/**
	 * Render the bulk editor tab.
	 *
	 * @param array $settings Site settings.
	 */
	public static function render( array $settings ): void {
		if ( empty( $settings['modules']['workspace'] ) ) {
			echo '<p><a href="' . esc_url( Navigation::url( 'modules' ) ) . '">' . esc_html( Copy::text( 'ui.paused' ) ) . '</a></p>';
			return;
		}
		$search = Query::search();
		$filter = Query::filter();
		$page   = max( 1, absint( Navigation::param( 'paged' ) ) );
		$args   = array(
			'post_type'           => Query::TYPES,
			'post_status'         => array( 'publish', 'future', 'draft', 'pending', 'private' ),
			'posts_per_page'      => self::PER_PAGE,
			'paged'               => $page,
			'orderby'             => 'modified',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
		);
		if ( '' !== $search ) {
			$args['s'] = $search;
		}
		$args  = array_merge( $args, Query::args( $filter ) );
		$query = new WP_Query( $args );
		echo '<h2>' . esc_html( Copy::text( 'workspace.page' ) ) . '</h2><p>' . esc_html( Copy::text( 'workspace.bulk-help' ) ) . '</p>';
		echo '<form class="mrqseo-workspace-filters" method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '">';
		echo '<input type="hidden" name="page" value="flagship-seo-content"><input type="hidden" name="tab" value="bulk">';
		Field::render(
			'workspace.search',
			'text',
			array(
				'id'     => 'mrqseo-workspace-search',
				'name'   => 'mrqseo_search',
				'value'  => $search,
				'record' => true,
			)
		);
		Field::render(
			'workspace.filter',
			'select',
			array(
				'id'      => 'mrqseo-workspace-filter',
				'name'    => 'mrqseo_filter',
				'value'   => $filter,
				'choices' => array(
					''         => Copy::text( 'workspace.filter-all' ),
					'missing'  => Copy::text( 'workspace.filter-missing' ),
					'hidden'   => Copy::text( 'workspace.filter-hidden' ),
					'priority' => Copy::text( 'workspace.filter-priority' ),
				),
				'record'  => true,
			)
		);
		echo '<button class="button">' . esc_html( Copy::text( 'workspace.show' ) ) . '</button> <a class="button" href="' . esc_url( Navigation::url( 'bulk' ) ) . '">' . esc_html( Copy::text( 'workspace.reset' ) ) . '</a></form>';
		echo '<table class="widefat striped mrqseo-bulk" id="mrqseo-workspace" data-nonce="' . esc_attr( wp_create_nonce( 'mrqseo_workspace_save' ) ) . '" data-saved="' . esc_attr( Copy::text( 'workspace.saved' ) ) . '" data-error="' . esc_attr( Copy::text( 'workspace.error' ) ) . '">';
		echo '<thead><tr>';
		foreach ( array( 'col-page', 'col-title', 'col-description', 'col-hidden', 'col-priority', 'col-status', 'save' ) as $key ) {
			echo '<th scope="col">' . esc_html( Copy::text( 'save' === $key ? 'workspace.save' : 'workspace.' . $key ) ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		$count = 0;
		foreach ( $query->posts as $post ) {
			if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, Query::TYPES, true ) || ! current_user_can( 'edit_post', $post->ID ) ) {
				continue;
			}
			++$count;
			$type   = get_post_type_object( $post->post_type );
			$status = get_post_status_object( $post->post_status );
			$meta   = trim( ( $type ? $type->labels->singular_name : $post->post_type ) . ' - ' . ( $status ? $status->label : $post->post_status ) );
			$link   = get_edit_post_link( $post->ID, 'raw' );
			$hidden = Status::hidden( $post );
			$mark   = Status::priority( $post );
			echo '<tr data-id="' . absint( $post->ID ) . '">';
			echo '<th scope="row"><a href="' . esc_url( (string) $link ) . '">' . esc_html( get_the_title( $post ) ) . '</a><div class="description">' . esc_html( $meta ) . '</div></th>';
			echo '<td>';
			Field::render(
				'editor.title',
				'text',
				array(
					'id'     => 'mrqseo-workspace-title-' . $post->ID,
					'name'   => 'mrqseo_workspace_title_' . $post->ID,
					'value'  => Status::title( $post ),
					'record' => true,
				)
			);
			echo '</td><td>';
			Field::render(
				'editor.description',
				'textarea',
				array(
					'id'     => 'mrqseo-workspace-description-' . $post->ID,
					'name'   => 'mrqseo_workspace_description_' . $post->ID,
					'value'  => Fields::text( Fields::get( $post, 'description' ) ),
					'rows'   => 2,
					'record' => true,
				)
			);
			echo '</td><td>';
			Field::render(
				'editor.noindex',
				'checkbox',
				array(
					'id'     => 'mrqseo-workspace-hidden-' . $post->ID,
					'name'   => 'mrqseo_workspace_hidden_' . $post->ID,
					'value'  => $hidden,
					'record' => true,
				)
			);
			echo '</td><td>';
			Field::render(
				'workspace.priority',
				'checkbox',
				array(
					'id'     => 'mrqseo-workspace-priority-' . $post->ID,
					'name'   => 'mrqseo_workspace_priority_' . $post->ID,
					'value'  => $mark,
					'record' => true,
				)
			);
			echo '</td><td><span class="mrqseo-bulk-status">';
			Status::render( $post );
			echo '</span></td><td><button type="button" class="button button-primary" id="mrqseo-workspace-save-' . absint( $post->ID ) . '" data-mrqseo-save>' . esc_html( Copy::text( 'workspace.save' ) ) . '</button> <span class="mrqseo-bulk-message" role="status" aria-live="polite"></span></td></tr>';
		}
		if ( ! $count ) {
			echo '<tr><td colspan="7">' . esc_html( Copy::text( 'workspace.none' ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
		self::pages( $page, (int) $query->max_num_pages, $search, $filter );
	}

	/**
	 * Link to adjacent pages while preserving the search and filter.
	 *
	 * @param int    $page   Current page.
	 * @param int    $total  Page count.
	 * @param string $search Search text.
	 * @param string $filter Filter key.
	 */
	private static function pages( int $page, int $total, string $search, string $filter ): void {
		if ( $total <= 1 ) {
			return;
		}
		echo '<p class="mrqseo-pages">';
		if ( $page > 1 ) {
			echo '<a href="' . esc_url( self::url( $page - 1, $search, $filter ) ) . '">' . esc_html( Copy::text( 'ui.previous' ) ) . '</a> ';
		}
		echo esc_html( sprintf( Copy::text( 'workspace.pages' ), $page, $total ) );
		if ( $page < $total ) {
			echo ' <a href="' . esc_url( self::url( $page + 1, $search, $filter ) ) . '">' . esc_html( Copy::text( 'ui.next' ) ) . '</a>';
		}
		echo '</p>';
	}

	/**
	 * Build a bulk editor URL.
	 *
	 * @param int    $page   Page number.
	 * @param string $search Search text.
	 * @param string $filter Filter key.
	 */
	private static function url( int $page, string $search, string $filter ): string {
		$args = array( 'paged' => $page );
		if ( '' !== $search ) {
			$args['mrqseo_search'] = $search;
		}
		if ( '' !== $filter ) {
			$args['mrqseo_filter'] = $filter;
		}
		return add_query_arg( $args, Navigation::url( 'bulk' ) );
	}
}
