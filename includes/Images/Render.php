<?php
/**
 * Render-only image defaults.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Images;

use FlagshipSEO\Html;
use WP_HTML_Tag_Processor;
use WP_Post;

/** Treat explicit empty alt as a manual decision. */
final class Render {
	/**
	 * Core alt defaults by attachment.
	 *
	 * @var array
	 */
	private array $implicit = array();
	/**
	 * Pending caption by attachment.
	 *
	 * @var array
	 */
	private array $captions = array();

	/**
	 * Configure a request.
	 *
	 * @param array $options Validated templates.
	 */
	public function __construct( private array $options ) {}

	/** Install only when automatic rendering is enabled. */
	public function register(): void {
		add_filter( 'wp_get_attachment_image_context', array( $this, 'context' ), PHP_INT_MAX );
		add_filter( 'wp_get_attachment_image_attributes', array( $this, 'attributes' ), 1, 2 );
		add_filter( 'wp_get_attachment_image', array( $this, 'caption' ), 10, 2 );
		add_filter( 'the_content', array( $this, 'content' ), 20 );
	}

	/**
	 * Core merges alt="" before the attributes filter. This earlier hook has
	 * no arguments for the original attributes. Retain only an omission flag.
	 *
	 * @param string $context Core loading context.
	 */
	public function context( $context ) {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- Only the immediate caller has pre-merge attributes.
		$caller = debug_backtrace( 0, 4 )[3] ?? array();
		if ( 'wp_get_attachment_image' === ( $caller['function'] ?? '' ) ) {
			$args                             = $caller['args'];
			$this->implicit[ (int) $args[0] ] = ! array_key_exists( 'alt', wp_parse_args( $args[3] ?? array() ) );
		}
		return $context;
	}

	/**
	 * Generate missing fields without overwriting explicit image metadata.
	 *
	 * @param array        $attrs Source attributes.
	 * @param WP_Post|null $image Known attachment.
	 */
	private function generate( array $attrs, ?WP_Post $image ): array {
		if ( array_key_exists( 'alt', $attrs ) || empty( $attrs['src'] ) || ! is_string( $attrs['src'] ) || in_array( strtolower( (string) ( $attrs['role'] ?? '' ) ), array( 'presentation', 'none' ), true ) || 'true' === strtolower( (string) ( $attrs['aria-hidden'] ?? '' ) ) ) {
			return array();
		}
		if ( $image && metadata_exists( 'post', $image->ID, Templates::ALT ) ) {
			return $this->options['alt'] ? array( 'alt' => (string) get_post_meta( $image->ID, Templates::ALT, true ) ) : array();
		}
		$values = Templates::values( $attrs['src'], get_post(), $image );
		$result = array();
		foreach ( Templates::FIELDS as $field ) {
			if ( ! $this->options[ $field ] || isset( $attrs[ $field ] ) ) {
				continue;
			}
			if ( 'caption' === $field && ( ! empty( $image->post_excerpt ) || isset( $attrs['aria-describedby'] ) || isset( $attrs['data-caption'] ) || isset( $attrs['data-mrqseo-caption'] ) ) ) {
				continue;
			}
			$value = Templates::expand( $this->options[ $field . '_template' ], $values );
			if ( '' !== $value ) {
				$result[ $field ] = $value;
			}
		}
		return $result;
	}

	/**
	 * Filter core images before core escapes attributes.
	 *
	 * @param array   $attrs Merged attributes.
	 * @param WP_Post $image Attachment.
	 */
	public function attributes( array $attrs, WP_Post $image ): array {
		$id    = $image->ID;
		$input = $attrs;
		if ( ! empty( $this->implicit[ $id ] ) && '' === ( $attrs['alt'] ?? null ) ) {
			unset( $input['alt'] );
		}
		unset( $this->implicit[ $id ], $this->captions[ $id ] );
		$add = $this->generate( $input, $image );
		if ( isset( $add['caption'] ) ) {
			$this->captions[ $id ] = $add['caption'];
			unset( $add['caption'] );
		}
		return $add + $attrs;
	}

	/**
	 * Append visible text only to the matching core image.
	 *
	 * @param string $html Core markup.
	 * @param int    $id Attachment ID.
	 */
	public function caption( string $html, int $id ): string {
		$caption = $this->captions[ $id ] ?? '';
		unset( $this->captions[ $id ] );
		return '' !== $html && '' !== $caption ? $html . '<span class="mrqseo-image-caption">' . esc_html( $caption ) . '</span>' : $html;
	}

	/**
	 * Handle images rendered directly by blocks and classic content.
	 *
	 * @param string $html Rendered post.
	 */
	public function content( string $html ): string {
		if ( false === stripos( $html, '<img' ) ) {
			return $html;
		}
		return Html::images(
			$html,
			function ( WP_HTML_Tag_Processor $tag ): array {
				if ( null !== $tag->get_attribute( 'alt' ) ) {
					return array( array(), '' );
				}
				$attrs = array();
				foreach ( array( 'src', 'role', 'aria-hidden', 'title', 'aria-describedby', 'data-caption', 'data-mrqseo-caption' ) as $name ) {
					$attrs[ $name ] = $tag->get_attribute( $name );
				}
				$image = null;
				foreach ( $tag->class_list() as $class ) {
					if ( str_starts_with( $class, 'wp-image-' ) ) {
						$id        = absint( substr( $class, 9 ) );
						$candidate = $id ? get_post( $id ) : null;
						if ( $candidate && 'attachment' === $candidate->post_type && 'publish' === get_post_status( $candidate ) && is_string( $attrs['src'] ) && ( wp_get_attachment_url( $id ) === $attrs['src'] || wp_image_file_matches_image_meta( $attrs['src'], wp_get_attachment_metadata( $id ), $id ) ) ) {
							$image = $candidate;
						}
					}
				}
				$add     = $this->generate( $attrs, $image );
				$caption = $add['caption'] ?? '';
				unset( $add['caption'] );
				if ( '' !== $caption && ! isset( $add['alt'] ) ) {
					$add['data-mrqseo-caption'] = '1';
				}
				return array( $add, $caption );
			}
		);
	}
}
