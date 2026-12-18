<?php
/**
 * Page List block rendering.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Blocks;

use FlagshipSEO\UX\Copy;

/** Render a cached hierarchical list of published pages. */
final class PageList {

	/** Cache key for the rendered list. */
	public const TRANSIENT = 'mrqseo_page_list';

	/** Return the page list, cached until a post changes. */
	public static function html(): string {
		if ( ! function_exists( 'get_pages' ) ) {
			return '';
		}
		$cached = get_transient( self::TRANSIENT );
		if ( is_string( $cached ) && '' !== $cached ) {
			return $cached;
		}
		$html = self::build();
		if ( '' === $html ) {
			return '';
		}
		set_transient( self::TRANSIENT, $html, ( defined( 'HOUR_IN_SECONDS' ) ? HOUR_IN_SECONDS : 3600 ) * 12 );
		return $html;
	}

	/** Clear the cached page list. */
	public static function clear(): void {
		delete_transient( self::TRANSIENT );
	}

	/** Build the navigation wrapper and nested list. */
	private static function build(): string {
		$pages = get_pages(
			array(
				'post_status'  => 'publish',
				'sort_column'  => 'menu_order,post_title',
				'hierarchical' => 1,
			)
		);
		if ( empty( $pages ) ) {
			return '';
		}
		$by_parent = array();
		foreach ( $pages as $page ) {
			$by_parent[ (int) $page->post_parent ][] = $page;
		}
		$list = self::branch( $by_parent, 0 );
		if ( '' === $list ) {
			return '';
		}
		return '<nav class="mrqseo-page-list" aria-label="' . esc_attr( Copy::text( 'blocks.label-page-list' ) ) . '"><p class="mrqseo-block-title">' . esc_html( Copy::text( 'blocks.label-page-list' ) ) . '</p>' . $list . '</nav>';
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
		$html = '<ul class="mrqseo-page-list-items">';
		foreach ( $by_parent[ $parent_id ] as $page ) {
			$html .= '<li><a href="' . esc_url( (string) get_permalink( $page ) ) . '">' . esc_html( wp_strip_all_tags( get_the_title( $page ) ) ) . '</a>' . self::branch( $by_parent, (int) $page->ID ) . '</li>';
		}
		return $html . '</ul>';
	}
}
