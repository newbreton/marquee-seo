<?php
/**
 * Read observations from rendered HTML.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Analysis;

use FlagshipSEO\Html;
use WP_HTML_Tag_Processor;

/** Separate article prose from surrounding page landmarks. */
final class Document {
	/**
	 * Inspect the page without parsing HTML with regular expressions.
	 *
	 * @param string $html Rendered page or filtered fragment.
	 * @param string $url Permalink.
	 */
	public static function read( string $html, string $url ): array {
		$page   = new WP_HTML_Tag_Processor( $html );
		$result = array(
			'text'     => Html::text( $html ) ?? '',
			'language' => '',
			'mixed'    => 0,
			'head'     => Html::head_tags( $html ),
		);
		$secure = 'https' === strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
		while ( $page->next_tag() ) {
			$tag = $page->get_tag();
			if ( 'HTML' === $tag ) {
				$result['language'] = (string) $page->get_attribute( 'lang' );
			}
			if ( ! $secure ) {
				continue;
			}
			$source = match ( $tag ) {
				'LINK' => in_array( strtolower( (string) $page->get_attribute( 'rel' ) ), array( 'stylesheet', 'preload', 'icon' ), true ) ? 'href' : '',
				'OBJECT' => 'data',
				'IMG', 'SCRIPT', 'IFRAME', 'AUDIO', 'VIDEO', 'SOURCE', 'TRACK', 'EMBED', 'INPUT' => 'src',
				default => '',
			};
			if ( ( $source && self::insecure( $page->get_attribute( $source ) ) )
				|| ( 'VIDEO' === $tag && self::insecure( $page->get_attribute( 'poster' ) ) )
				|| ( in_array( $tag, array( 'SOURCE', 'IMG' ), true ) && preg_match( '/(?:^|,)\s*http:\/\//i', (string) $page->get_attribute( 'srcset' ) ) ) ) {
				++$result['mixed'];
			}
		}
		return $result + self::region( $html, $url, false ) + self::region( $html, $url, true );
	}

	/**
	 * Check the scheme of a decoded resource URL.
	 *
	 * @param mixed $value Attribute.
	 */
	private static function insecure( mixed $value ): bool {
		return str_starts_with( strtolower( trim( (string) $value ) ), 'http://' );
	}

	/**
	 * Accumulate block text, heading offsets and link counts in document order.
	 *
	 * @param string $html Source markup.
	 * @param string $url Permalink.
	 * @param bool   $landmarks Include the surrounding article header.
	 */
	private static function region( string $html, string $url, bool $landmarks ): array {
		$cursor  = new WP_HTML_Tag_Processor( $html );
		$host    = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$best    = -1;
		$empty   = $landmarks
			? array(
				'headings' => array(),
				'author'   => false,
				'date'     => false,
			)
			: array(
				'paragraphs'   => array(),
				'sections'     => array(),
				'alts'         => array(),
				'missing'      => 0,
				'picture_urls' => array(),
				'internal'     => 0,
				'external'     => 0,
				'list'         => false,
				'sources'      => false,
			);
		$data    = $empty;
		$block   = '';
		$buffer  = '';
		$section = '';
		$visible = array();
		foreach ( Html::content_tokens( $cursor, $landmarks ) as $priority => $tag ) {
			if ( $priority > $best ) {
				$best    = $priority;
				$data    = $empty;
				$block   = '';
				$buffer  = '';
				$section = '';
				$visible = array();
			}
			if ( '#text' === $tag ) {
				$part = $cursor->get_modifiable_text();
				if ( '' !== $block ) {
					$buffer .= $part;
				}
				if ( ! $landmarks ) {
					$section .= $part;
				} elseif ( '' !== trim( $part ) ) {
					foreach ( $visible as $kind => $element ) {
						$data[ $kind ] = true;
					}
				}
				continue;
			}
			$close   = $cursor->is_tag_closer();
			$heading = in_array( $tag, array( 'H1', 'H2', 'H3', 'H4', 'H5', 'H6' ), true );
			if ( $heading || 'P' === $tag ) {
				if ( '' !== $block ) {
					if ( $landmarks && 'P' !== $block ) {
						$data['headings'][] = array( (int) $block[1], trim( $buffer ) );
					} elseif ( ! $landmarks && 'P' === $block && '' !== trim( $buffer ) ) {
						$data['paragraphs'][] = trim( $buffer );
					}
				}
				$block  = $close ? '' : $tag;
				$buffer = '';
			}
			if ( ! $landmarks && $heading && ! $close ) {
				$data['sections'][] = $section;
				$section            = '';
			}
			if ( in_array( $tag, array( 'P', 'BR', 'DIV', 'LI', 'TR', 'TD', 'SECTION' ), true ) || $heading ) {
				$section .= ' ';
				$buffer  .= ' ';
			}
			if ( $close ) {
				foreach ( $visible as $kind => $element ) {
					if ( $tag === $element ) {
						unset( $visible[ $kind ] );
					}
				}
				continue;
			}
			if ( $landmarks ) {
				$labels = strtolower( $cursor->get_attribute( 'rel' ) . ' ' . $cursor->get_attribute( 'class' ) . ' ' . $cursor->get_attribute( 'itemprop' ) );
				if ( preg_match( '/\b(?:author|byline)\b/', $labels ) ) {
					$visible['author'] = $tag;
				}
				if ( 'TIME' === $tag || preg_match( '/\b(?:datepublished|datemodified|published|updated|post-date)\b/', $labels ) ) {
					$visible['date'] = $tag;
				}
				continue;
			}
			if ( 'IMG' === $tag ) {
				$alt            = $cursor->get_attribute( 'alt' );
				$data['alts'][] = (string) $alt;
				if ( null === $alt && ! in_array( strtolower( (string) $cursor->get_attribute( 'role' ) ), array( 'none', 'presentation' ), true ) ) {
					++$data['missing'];
					$src = $cursor->get_attribute( 'src' );
					if ( is_string( $src ) && '' !== trim( $src ) && strlen( $src ) <= 2048 && ! in_array( $src, $data['picture_urls'], true ) && count( $data['picture_urls'] ) < 10 ) {
						$data['picture_urls'][] = $src;
					}
				}
			} elseif ( 'A' === $tag ) {
				$href   = trim( (string) $cursor->get_attribute( 'href' ) );
				$target = wp_parse_url( $href );
				if ( '' !== $href && '#' !== $href[0] && is_array( $target ) && in_array( strtolower( $target['scheme'] ?? 'https' ), array( 'http', 'https' ), true ) ) {
					$external = isset( $target['host'] ) && strtolower( $target['host'] ) !== $host;
					++$data[ $external ? 'external' : 'internal' ];
				}
			} elseif ( in_array( $tag, array( 'OL', 'UL', 'TABLE' ), true ) ) {
				$data['list'] = true;
			} elseif ( 'CITE' === $tag || $cursor->get_attribute( 'cite' ) ) {
				$data['sources'] = true;
			}
		}
		if ( ! $landmarks ) {
			$data['sections'][] = $section;
			if ( 'P' === $block && '' !== trim( $buffer ) ) {
				$data['paragraphs'][] = trim( $buffer );
			}
		} elseif ( $block && 'P' !== $block ) {
			$data['headings'][] = array( (int) $block[1], trim( $buffer ) );
		}
		return $data;
	}
}
