<?php
/**
 * Breadcrumbs block rendering.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Blocks;

use FlagshipSEO\UX\Copy;

/** Build the path of links for the current page. */
final class Breadcrumbs {

	/** Render the breadcrumb trail for the current request. */
	public static function html(): string {
		$items = self::items();
		if ( ! $items ) {
			return '';
		}
		$count  = count( $items );
		$output = '<nav class="mrqseo-breadcrumbs" aria-label="' . esc_attr( Copy::text( 'blocks.breadcrumb-label' ) ) . '"><ol class="mrqseo-breadcrumbs-list">';
		foreach ( $items as $index => $item ) {
			if ( $index === $count - 1 || '' === $item['url'] ) {
				$output .= '<li><span aria-current="page">' . esc_html( $item['label'] ) . '</span></li>';
			} else {
				$output .= '<li><a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['label'] ) . '</a></li>';
			}
		}
		return $output . '</ol></nav>';
	}

	/**
	 * Build the trail for the current query.
	 *
	 * @return list<array{label: string, url: string}> Breadcrumb items.
	 */
	private static function items(): array {
		$items = array(
			array(
				'label' => Copy::text( 'blocks.home' ),
				'url'   => home_url( '/' ),
			),
		);

		if ( function_exists( 'is_front_page' ) && is_front_page() ) {
			return array(
				array(
					'label' => Copy::text( 'blocks.home' ),
					'url'   => '',
				),
			);
		} elseif ( function_exists( 'is_search' ) && is_search() ) {
			$items[] = array(
				'label' => Copy::text( 'blocks.search-title' ),
				'url'   => '',
			);
		} elseif ( function_exists( 'is_404' ) && is_404() ) {
			$items[] = array(
				'label' => Copy::text( 'blocks.not-found' ),
				'url'   => '',
			);
		} elseif ( function_exists( 'is_singular' ) && is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof \WP_Post ) {
				if ( 'page' === $post->post_type ) {
					foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor ) {
						$items[] = array(
							'label' => wp_strip_all_tags( get_the_title( $ancestor ) ),
							'url'   => (string) get_permalink( $ancestor ),
						);
					}
				}
				$items[] = array(
					'label' => wp_strip_all_tags( get_the_title( $post ) ),
					'url'   => '',
				);
			}
		} elseif ( function_exists( 'is_category' ) && ( is_category() || ( function_exists( 'is_tag' ) && is_tag() ) || ( function_exists( 'is_tax' ) && is_tax() ) ) ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term ) {
				$items[] = array(
					'label' => wp_strip_all_tags( $term->name ),
					'url'   => '',
				);
			}
		} elseif ( function_exists( 'is_home' ) && is_home() ) {
			$page_id = (int) get_option( 'page_for_posts' );
			$title   = $page_id ? wp_strip_all_tags( get_the_title( $page_id ) ) : '';
			$items[] = array(
				'label' => '' !== $title ? $title : Copy::text( 'blocks.home' ),
				'url'   => '',
			);
		} elseif ( function_exists( 'is_archive' ) && is_archive() ) {
			$items[] = array(
				'label' => wp_strip_all_tags( get_the_archive_title() ),
				'url'   => '',
			);
		}

		if ( count( $items ) > 1 ) {
			$last = end( $items );
			if ( isset( $last['label'] ) && Copy::text( 'blocks.home' ) === $last['label'] ) {
				array_pop( $items );
			}
		}

		return $items;
	}
}
