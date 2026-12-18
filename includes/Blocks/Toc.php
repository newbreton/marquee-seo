<?php
/**
 * Table of contents block and shortcode rendering.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Blocks;

use FlagshipSEO\UX\Copy;

/** Replace contents markers with a list built from the page headings. */
final class Toc {

	/** Marker start. */
	public const PREFIX = '<!--mrqseo-toc:';

	/** Marker end. */
	public const SUFFIX = '-->';

	/**
	 * Build a marker carrying the optional heading text.
	 *
	 * @param string $heading Heading text.
	 */
	public static function placeholder( string $heading = '' ): string {
		return self::PREFIX . bin2hex( (string) wp_json_encode( array( 'heading' => $heading ) ) ) . self::SUFFIX;
	}

	/**
	 * Replace markers in rendered content with the contents list.
	 *
	 * @param string $content Rendered content.
	 */
	public static function filter( string $content ): string {
		if ( false === strpos( $content, self::PREFIX ) ) {
			return $content;
		}
		if ( ( function_exists( 'is_admin' ) && is_admin() ) || ( function_exists( 'is_feed' ) && is_feed() ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return $content;
		}

		list( $content, $anchors ) = self::scan( $content );

		$output = '';
		$offset = 0;
		$length = strlen( $content );
		while ( $offset < $length ) {
			$start = strpos( $content, self::PREFIX, $offset );
			if ( false === $start ) {
				break;
			}
			$end = strpos( $content, self::SUFFIX, $start + strlen( self::PREFIX ) );
			if ( false === $end ) {
				break;
			}
			$payload = substr( $content, $start + strlen( self::PREFIX ), $end - $start - strlen( self::PREFIX ) );
			$after   = $end + strlen( self::SUFFIX );
			$output .= substr( $content, $offset, $start - $offset );
			$nav     = self::nav( $anchors, self::heading( $payload ) );
			if ( str_ends_with( $output, '<p>' ) && 0 === substr_compare( $content, '</p>', $after, 4 ) ) {
				$output = substr( $output, 0, -3 );
				$after += 4;
			}
			$output .= $nav;
			$offset  = $after;
		}

		return $output . substr( $content, $offset );
	}

	/**
	 * Assign heading ids and collect anchors in document order.
	 *
	 * @param string $content Rendered content.
	 * @return array{0: string, 1: list<array{level: int, id: string, text: string}>} Updated HTML and anchors.
	 */
	private static function scan( string $content ): array {
		$headings  = array();
		$processor = new \WP_HTML_Tag_Processor( $content );
		$open      = '';
		$text      = '';

		while ( $processor->next_token() ) {
			$name = (string) $processor->get_token_name();
			if ( '' !== $open ) {
				if ( $processor->is_tag_closer() && $name === $open ) {
					$headings[] = array(
						'level' => (int) substr( $open, 1 ),
						'text'  => trim( (string) preg_replace( '/[\s\p{Z}]+/u', ' ', $text ) ),
					);
					$open       = '';
					$text       = '';
				} elseif ( '#text' === $name ) {
					$text .= $processor->get_modifiable_text();
				}
				continue;
			}
			if ( ! $processor->is_tag_closer() && in_array( $name, array( 'H2', 'H3', 'H4' ), true ) ) {
				$open = $name;
				$text = '';
			}
		}

		if ( ! $headings ) {
			return array( $content, array() );
		}

		$anchors = array();
		$used    = array();
		$index   = 0;
		$updated = new \WP_HTML_Tag_Processor( $content );

		while ( $updated->next_tag() ) {
			$tag = (string) $updated->get_tag();
			if ( ! in_array( $tag, array( 'H2', 'H3', 'H4' ), true ) || ! isset( $headings[ $index ] ) ) {
				continue;
			}
			$heading = $headings[ $index ];
			$id      = (string) $updated->get_attribute( 'id' );
			if ( '' === $id || isset( $used[ $id ] ) ) {
				$base = sanitize_title( $heading['text'] );
				if ( '' === $base ) {
					$base = 'section';
				}
				$id   = $base;
				$next = 2;
				while ( isset( $used[ $id ] ) ) {
					$id = $base . '-' . $next;
					++$next;
				}
				$updated->set_attribute( 'id', $id );
			}
			$used[ $id ] = true;
			$anchors[]   = array(
				'level' => $heading['level'],
				'id'    => $id,
				'text'  => $heading['text'],
			);
			++$index;
		}

		return array( $updated->get_updated_html(), $anchors );
	}

	/**
	 * Decode a marker payload into heading text.
	 *
	 * @param string $payload Base64 payload.
	 */
	private static function heading( string $payload ): string {
		if ( '' === $payload || 1 !== preg_match( '/\A[a-f0-9]+\z/', $payload ) ) {
			return '';
		}
		$decoded = hex2bin( $payload );
		if ( false === $decoded ) {
			return '';
		}
		$data = json_decode( $decoded, true, 5 );
		return is_array( $data ) && isset( $data['heading'] ) && is_string( $data['heading'] ) ? $data['heading'] : '';
	}

	/**
	 * Build the contents navigation markup.
	 *
	 * @param array  $anchors Heading anchors.
	 * @param string $heading Custom title.
	 */
	private static function nav( array $anchors, string $heading ): string {
		$title = '' !== trim( $heading ) ? trim( $heading ) : Copy::text( 'blocks.toc-default' );
		$items = '';
		foreach ( $anchors as $anchor ) {
			if ( '' === $anchor['text'] ) {
				continue;
			}
			$items .= '<li class="mrqseo-toc-level-' . (int) $anchor['level'] . '"><a href="#' . esc_attr( $anchor['id'] ) . '">' . esc_html( $anchor['text'] ) . '</a></li>';
		}
		if ( '' === $items ) {
			return '';
		}
		return '<nav class="mrqseo-toc" aria-label="' . esc_attr( $title ) . '"><p class="mrqseo-toc-title">' . esc_html( $title ) . '</p><ol class="mrqseo-toc-list">' . $items . '</ol></nav>';
	}
}
