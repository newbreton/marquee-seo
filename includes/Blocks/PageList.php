<?php
/**
 * Page List block rendering.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Blocks;

use FlagshipSEO\Background\Manager;
use FlagshipSEO\Settings;
use FlagshipSEO\Sitemaps\Directory;
use FlagshipSEO\Sitemaps\Policy;
use FlagshipSEO\UX\Copy;

/** Render a cached hierarchical list of published pages. */
final class PageList {

	/** Cache key for the rendered list. */
	public const TRANSIENT = 'mrqseo_page_list';

	/** One batch per event. */
	public const JOB = 'mrqseo_page_list_build';

	/** Refresh the directory when visibility, links or labels change. */
	public static function register(): void {
		add_action( self::JOB, static fn() => Manager::run( self::JOB, array( self::class, 'build' ) ) );
		add_action(
			'clean_post_cache',
			static function ( $id, $post ) {
				if ( 'page' === $post->post_type ) {
					self::clear();
				}
			},
			10,
			2
		);
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
			add_action(
				$hook,
				static function ( $mid, $id, $key ) {
					if ( '_mrqseo_noindex' === $key ) {
						self::clear();
					}
				},
				10,
				3
			);
		}
		foreach ( array( 'add_option_' . Settings::OPTION, 'update_option_' . Settings::OPTION, 'update_option_permalink_structure', 'update_option_page_on_front', 'update_option_show_on_front', 'mrqseo_sitemap_changed' ) as $hook ) {
			add_action( $hook, array( self::class, 'clear' ), 10, 0 );
		}
	}

	/** Discard the manifest. Older chunks expire and cannot match a new generation. */
	public static function clear(): void {
		delete_transient( self::TRANSIENT );
	}

	/** Serve only completed generations, never query the page tree on a public request. */
	public static function html(): string {
		$state = get_transient( self::TRANSIENT );
		if ( ! is_array( $state ) ) {
			$state = null;
		}
		if ( ! empty( $state['complete'] ) ) {
			$list = Directory::read_chunks( $state, true );
			if ( null !== $list ) {
				if ( '' === $list ) {
					return '';
				}
				$label = Copy::text( 'blocks.label-page-list' );
				return '<nav class="mrqseo-page-list" aria-label="' . esc_attr( $label ) . '"><p class="mrqseo-block-title">' . esc_html( $label ) . '</p>' . $list . '</nav>';
			}
			$state = null;
		}
		if ( ! $state ) {
			set_transient(
				self::TRANSIENT,
				array(
					'token'  => wp_generate_uuid4(),
					'chunks' => 0,
					'page'   => 1,
				),
				DAY_IN_SECONDS
			);
		}
		Manager::schedule( self::JOB );
		return '<p data-mrqseo-directory>' . esc_html( Directory::pending_message() ) . '</p>';
	}

	/** Build one bounded page with the sitemap visibility policy, even if XML output is disabled. */
	public static function build(): void {
		$state = get_transient( self::TRANSIENT );
		if ( ! is_array( $state ) || ! empty( $state['complete'] ) ) {
			return;
		}

		$options = Settings::site()->get()['sitemaps'];
		$limit   = Directory::limit();
		$pages   = array();
		if ( $options['posts']['page'] ?? true ) {
			$args                 = Policy::query(
				array(
					'post_type'      => 'page',
					'post_status'    => 'publish',
					'posts_per_page' => $limit,
					'paged'          => $state['page'],
					'orderby'        => 'menu_order title ID',
					'order'          => 'ASC',
					'no_found_rows'  => true,
				),
				true
			);
			$args['post__not_in'] = wp_parse_id_list( apply_filters( 'mrqseo_sitemap_excluded_ids', array(), 'posts', $args ) );
			$pages                = ( new \WP_Query( $args ) )->posts;
		}

		$entries = array();
		foreach ( $pages as $page ) {
			$entries[] = array(
				'loc'  => get_permalink( $page ),
				'page' => $page,
			);
		}
		$visible   = array_column( Policy::filter( $entries, $options['exclude'] ), 'page' );
		$ids       = array_fill_keys( wp_list_pluck( $visible, 'ID' ), true );
		$by_parent = array();
		foreach ( $visible as $page ) {
			// Keep children visible when their parent is excluded or on another page.
			$parent                 = isset( $ids[ $page->post_parent ] ) ? $page->post_parent : 0;
			$by_parent[ $parent ][] = $page;
		}
		$html = self::branch( $by_parent, 0 );
		if ( ( Manager::manifest( self::TRANSIENT )['token'] ?? null ) !== $state['token'] ) {
			return;
		}
		if ( '' !== $html ) {
			set_transient(
				'mrqseo_sitemap_pagelist_' . $state['chunks'],
				array(
					'token' => $state['token'],
					'html'  => $html,
				),
				2 * DAY_IN_SECONDS
			);
			++$state['chunks'];
		}
		++$state['page'];
		$state['complete'] = count( $pages ) < $limit;
		set_transient( self::TRANSIENT, $state, DAY_IN_SECONDS );
		if ( ! $state['complete'] ) {
			Manager::schedule( self::JOB );
		}
	}

	/**
	 * Render one level of the page tree.
	 *
	 * @param array $by_parent Pages grouped by parent ID.
	 * @param int   $parent_id Current parent ID.
	 */
	private static function branch( array $by_parent, int $parent_id ): string {
		if ( empty( $by_parent[ $parent_id ] ) ) {
			return '';
		}
		$html = '<ul>';
		foreach ( $by_parent[ $parent_id ] as $page ) {
			$html .= '<li><a href="' . esc_url( (string) get_permalink( $page ) ) . '">' . esc_html( wp_strip_all_tags( get_the_title( $page ) ) ) . '</a>' . self::branch( $by_parent, (int) $page->ID ) . '</li>';
		}
		return $html . '</ul>';
	}
}
