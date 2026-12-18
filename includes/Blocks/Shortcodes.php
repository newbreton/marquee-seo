<?php
/**
 * Shortcodes for builders without the block editor.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Blocks;

/** Register the contents list and hide-from-previews shortcodes. */
final class Shortcodes {

	/** Register both shortcodes. */
	public static function register(): void {
		add_shortcode( 'mrqseo_toc', array( self::class, 'toc' ) );
		add_shortcode( 'mrqseo_nosnippet', array( self::class, 'nosnippet' ) );
	}

	/**
	 * Render a contents list placeholder.
	 *
	 * @param array|string $atts Shortcode attributes.
	 */
	public static function toc( $atts = array() ): string {
		$atts    = shortcode_atts( array( 'heading' => '' ), is_array( $atts ) ? $atts : array(), 'mrqseo_toc' );
		$heading = isset( $atts['heading'] ) && is_string( $atts['heading'] ) ? sanitize_text_field( $atts['heading'] ) : '';
		return Toc::placeholder( $heading );
	}

	/**
	 * Wrap enclosed content in a data-nosnippet element.
	 *
	 * @param array|string $atts    Shortcode attributes.
	 * @param string|null  $content Enclosed content.
	 */
	public static function nosnippet( $atts = array(), $content = null ): string {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Inner shortcode HTML is produced by WordPress.
		return '<span class="mrqseo-nosnippet" data-nosnippet>' . do_shortcode( (string) $content ) . '</span>';
	}
}
