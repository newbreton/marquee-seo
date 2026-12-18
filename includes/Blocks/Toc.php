<?php
/**
 * Table of contents block and shortcode rendering.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Blocks;

use FlagshipSEO\Html;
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
		$paragraphs                = self::paragraphs( $content );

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
			$nav     = self::nav( $anchors, self::heading( $payload ) );
			$before  = $start;
			if ( isset( $paragraphs[ $start ] ) ) {
				list( $before, $after, $leading ) = $paragraphs[ $start ];
				$nav                              = $leading . $nav;
			}
			$output .= substr( $content, $offset, $before - $offset ) . $nav;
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
		// Reserve even later anchors and IDs on non-heading elements.
		$used     = array();
		$headings = array();
		$updated  = Html::cursor( $content );
		$skip     = '';
		$depth    = 0;
		$open     = '';

		$position = 0;
		while ( $updated->next_token() ) {
			$name  = $updated->get_token_name();
			$close = $updated->is_tag_closer();
			if ( ! $close && $updated->get_tag() ) {
				++$position;
				$id          = (string) $updated->get_attribute( 'id' );
				$duplicate   = isset( $used[ $id ] );
				$used[ $id ] = true;
			}
			if ( $depth ) {
				if ( $skip === $name ) {
					$depth += $close ? -1 : 1;
				}
				continue;
			}
			if ( ! $close && $updated->get_tag() && null !== $updated->get_attribute( 'data-nosnippet' ) && in_array( $name, array( 'SPAN', 'DIV', 'SECTION', 'ARTICLE', 'MAIN', 'ASIDE', 'P', 'H2', 'H3', 'H4' ), true ) ) {
					$skip  = $name;
					$depth = 1;
					continue;
			}
			if ( '' !== $open ) {
				if ( '#text' === $name ) {
					$text .= $updated->get_modifiable_text();
				} elseif ( $close && $name === $open ) {
					$text = trim( (string) preg_replace( '/[\s\p{Z}]+/u', ' ', $text ) );
					if ( '' !== $text ) {
						$headings[ $index ] = array(
							'level' => (int) substr( $open, 1 ),
							'id'    => $anchor,
							'text'  => $text,
						);
					}
					$open = '';
				}
				continue;
			}
			if ( ! $close && in_array( $name, array( 'H2', 'H3', 'H4' ), true ) ) {
				$open   = $name;
				$index  = $position;
				$anchor = $duplicate ? '' : $id;
				$text   = '';
			}
		}

		$anchors = array();
		$updated = Html::cursor( $content );
		$index   = 0;
		while ( $updated->next_tag() ) {
			++$index;
			if ( ! isset( $headings[ $index ] ) ) {
				continue;
			}
			$heading = $headings[ $index ];
			if ( '' === $heading['id'] ) {
				$base = sanitize_title( $heading['text'] );
				$base = '' === $base ? 'section' : $base;
				$id   = $base;
				$next = 2;
				while ( isset( $used[ $id ] ) ) {
					$id = $base . '-' . $next;
					++$next;
				}
				$heading['id'] = $id;
				$used[ $id ]   = true;
				$updated->set_attribute( 'id', $id );
			}
			$anchors[] = $heading;
		}
		return array( $updated->get_updated_html(), $anchors );
	}

	/**
	 * Move a contents list outside its paragraph without dropping any surrounding text.
	 *
	 * @param string $content Rendered content.
	 */
	private static function paragraphs( string $content ): array {
		$tags   = Html::cursor( $content );
		$ranges = array();
		$start  = null;
		while ( $tags->next_tag(
			array(
				'tag_name'    => 'P',
				'tag_closers' => 'visit',
			)
		) ) {
			if ( ! $tags->is_tag_closer() ) {
				$start = $tags->boundary( false );
				$inner = $tags->boundary( true );
			} elseif ( null !== $start ) {
				$end    = $tags->boundary( true );
				$value  = substr( $content, $inner, $tags->boundary( false ) - $inner );
				$marker = strpos( $value, self::PREFIX );
				if ( false !== $marker ) {
					$finish = strpos( $value, self::SUFFIX, $marker );
					if ( false !== $finish && false === strpos( $value, self::PREFIX, $marker + 1 ) ) {
						$rest                       = substr( $value, 0, $marker ) . substr( $value, $finish + strlen( self::SUFFIX ) );
						$leading                    = '' === trim( $rest ) ? '' : substr( $content, $start, $inner - $start ) . $rest . '</p>';
						$ranges[ $inner + $marker ] = array( $start, $end, $leading );
					}
				}
				$start = null;
			}
		}
		return $ranges;
	}

	/**
	 * Decode a marker payload into heading text.
	 *
	 * @param string $payload Base64 payload.
	 */
	private static function heading( string $payload ): string {
		if ( '' === $payload || 0 !== strlen( $payload ) % 2 || 1 !== preg_match( '/\A[a-f0-9]+\z/', $payload ) ) {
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
