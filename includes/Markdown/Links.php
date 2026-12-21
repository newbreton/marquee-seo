<?php
/**
 * Alternate link tag pointing at the Markdown copy.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Markdown;

use WP_Post;

/** Advertise the .md address in the page head without duplicating tags. */
final class Links {

	/**
	 * Build the alternate link markup for one post.
	 *
	 * @param WP_Post $post Public post.
	 */
	public static function link( WP_Post $post ): string {
		if ( ! Delivery::eligible( $post ) ) {
			return '';
		}
		$url = Delivery::markdown_url( $post );
		if ( '' === $url ) {
			return '';
		}
		return '<link rel="alternate" type="text/markdown" href="' . esc_url( $url ) . "\" />\n";
	}

	/**
	 * Output the alternate link when no other copy is present.
	 *
	 * @param array $existing Detected head metadata.
	 */
	public static function render( array $existing ): void {
		if ( isset( $existing['markdown'] ) || is_feed() || is_embed() || is_preview() || ! is_singular() ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		$link = self::link( $post );
		if ( '' !== $link ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- link() escapes its URL.
			echo $link;
		}
	}
}
