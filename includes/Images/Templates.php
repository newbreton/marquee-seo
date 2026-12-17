<?php
/**
 * Shared image suggestions.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Images;

use FlagshipSEO\Meta\Fields;
use WP_Post;

/** Render plain text, leaving context-specific escaping to the caller. */
final class Templates {
	public const FIELDS = array( 'alt', 'title', 'caption' );
	public const ALT    = '_wp_attachment_image_alt';

	/** Auto-generation is opt-in. */
	public static function defaults(): array {
		$options = array();
		foreach ( self::FIELDS as $field ) {
			$options[ $field ]               = false;
			$options[ $field . '_template' ] = '%filename%';
		}
		return $options;
	}

	/**
	 * Clean a media path, including common generated size suffixes.
	 *
	 * @param string $src Image URL or path.
	 */
	public static function filename( string $src ): string {
		if ( preg_match( '~^(?!https?:)[a-z][a-z0-9+.-]*:~i', $src ) ) {
			return '';
		}
		$name = rawurldecode( basename( (string) wp_parse_url( $src, PHP_URL_PATH ) ) );
		$name = preg_replace( '/\.[a-z0-9]{2,8}$/i', '', $name );
		$name = preg_replace( '/(?:-(?:\d+x\d+|scaled|rotated|e\d{13}))+$/i', '', $name );
		return Fields::text( str_replace( array( '-', '_', '.' ), ' ', $name ) );
	}

	/**
	 * Expand a template without evaluating tokens in replacement values.
	 *
	 * @param string $template Saved template.
	 * @param array  $values Plain token values.
	 */
	public static function expand( string $template, array $values ): string {
		$text = preg_replace_callback( '/%([a-z_]+)%/i', static fn( $parts ) => $values[ strtolower( $parts[1] ) ] ?? '', $template );
		return trim( Fields::text( $text ), " \t\n\r|-" );
	}

	/**
	 * Use the current post on the front end and the viewable parent in Media.
	 *
	 * @param string       $src Image source.
	 * @param WP_Post|null $context Post being rendered.
	 * @param WP_Post|null $image Attachment when available.
	 */
	public static function values( string $src, ?WP_Post $context, ?WP_Post $image = null ): array {
		$categories = $context ? get_the_category( $context->ID ) : array();
		return array(
			'filename' => self::filename( $src ),
			'title'    => $context->post_title ?? $image->post_title ?? '',
			'sitename' => get_bloginfo( 'name' ),
			'category' => $categories[0]->name ?? '',
		);
	}
}
