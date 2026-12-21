<?php
/**
 * Whole Markdown document with front matter.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Markdown;

use FlagshipSEO\Meta\Descriptions;
use FlagshipSEO\Meta\Fields;
use WP_Post;

/** Put the public page details above the converted article body. */
final class Document {

	/**
	 * Build the complete Markdown response.
	 *
	 * @param WP_Post $post Public post.
	 * @param string  $html Rendered content or page HTML.
	 */
	public static function render( WP_Post $post, string $html ): string {
		$body = Converter::convert( $html );
		$head = self::front_matter( $post );
		return '' === $body ? $head : $head . "\n" . $body;
	}

	/**
	 * Quote page details as simple YAML front matter.
	 *
	 * @param WP_Post $post Public post.
	 */
	public static function front_matter( WP_Post $post ): string {
		$description = Fields::text( Fields::get( $post, 'description' ) );
		if ( '' === $description ) {
			$description = Descriptions::excerpt_or_cache( $post );
		}
		$lines = array(
			'---',
			'title: ' . self::quote( Fields::text( $post->post_title ) ),
			'url: ' . self::quote( (string) get_permalink( $post ) ),
			'updated: ' . self::quote( (string) get_post_modified_time( 'c', true, $post ) ),
			'description: ' . self::quote( $description ),
			'---',
		);
		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Keep one line and escape YAML double-quoted values.
	 *
	 * @param string $value Plain text.
	 */
	private static function quote( string $value ): string {
		$value = str_replace( array( "\r", "\n", "\t" ), ' ', $value );
		return '"' . str_replace( array( '\\', '"' ), array( '\\\\', '\\"' ), $value ) . '"';
	}
}
