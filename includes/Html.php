<?php
/**
 * HTML reading helpers shared by content consumers.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO;

use WP_HTML_Tag_Processor;

/** Extracts article text without interpreting comments, scripts, or styles as text. */
final class Html {

	/**
	 * Create a token cursor that also exposes exact tag boundaries.
	 *
	 * @param string $html Markup to scan.
	 */
	public static function cursor( string $html ): WP_HTML_Tag_Processor {
		return new class( $html ) extends WP_HTML_Tag_Processor {
			/**
			 * Resolve the current tag boundary on WordPress 6.5+.
			 *
			 * @param bool $after Use the closing edge.
			 */
			public function boundary( bool $after ): int {
				$this->set_bookmark( 'image' );
				$span = $this->bookmarks['image'];
				if ( ! $after ) {
					return $span->start;
				}
				// Early processors exclude the final angle bracket from tag spans.
				$end = $span->start + $span->length;
				return '>' === $this->html[ $end - 1 ] ? $end : $end + 1;
			}

			/**
			 * Return the byte offset and length of the current token.
			 *
			 * @return array{0: int, 1: int} Start and length.
			 */
			public function token_span(): array {
				$this->set_bookmark( 'token' );
				$span = $this->bookmarks['token'];
				return array( $span->start, $span->length );
			}
		};
	}

	/**
	 * Add captions at processor bookmarks, then edit attributes on a fresh cursor.
	 *
	 * @param string   $html Content markup.
	 * @param callable $visit Returns attribute edits and optional plain caption.
	 */
	public static function images( string $html, callable $visit ): string {
		$tags    = self::cursor( $html );
		$edits   = array();
		$insert  = array();
		$figures = array();
		$pending = '';
		$picture = false;
		$linked  = false;
		while ( $tags->next_tag( array( 'tag_closers' => 'visit' ) ) ) {
			$name  = $tags->get_tag();
			$close = $tags->is_tag_closer();
			if ( 'FIGURE' === $name ) {
				if ( ! $close ) {
					$figures[] = array(
						'count'   => 0,
						'caption' => '',
						'manual'  => false,
					);
				} else {
					$figure = array_pop( $figures );
					if ( $figure && 1 === $figure['count'] && ! $figure['manual'] && '' !== $figure['caption'] ) {
						$insert[ $tags->boundary( false ) ] = '<figcaption class="mrqseo-image-caption">' . esc_html( $figure['caption'] ) . '</figcaption>';
					}
				}
				continue;
			}
			$key = array_key_last( $figures );
			if ( 'FIGCAPTION' === $name && null !== $key ) {
				$figures[ $key ]['manual'] = true;
			}
			if ( 'A' === $name ) {
				$linked = ! $close;
			}
			if ( 'PICTURE' === $name ) {
				$picture = ! $close;
			}
			if ( 'IMG' === $name && ! $close ) {
				list( $attrs, $caption ) = $visit( $tags );
				$edits[]                 = $attrs;
				if ( null !== $key ) {
					++$figures[ $key ]['count'];
					$figures[ $key ]['caption'] = $caption;
				} else {
					$pending = $caption;
				}
			}
			if ( '' !== $pending && ! $linked && ! $picture ) {
				$insert[ $tags->boundary( true ) ] = '<span class="mrqseo-image-caption">' . esc_html( $pending ) . '</span>';
				$pending                           = '';
			}
		}
		if ( $insert ) {
			$output = '';
			$offset = 0;
			foreach ( $insert as $position => $caption ) {
				$output .= substr( $html, $offset, $position - $offset ) . $caption;
				$offset  = $position;
			}
			$html = $output . substr( $html, $offset );
		}
		$cursor = new WP_HTML_Tag_Processor( $html );
		foreach ( $edits as $attributes ) {
			if ( ! $cursor->next_tag( 'IMG' ) ) {
				break;
			}
			foreach ( $attributes as $name => $value ) {
				$cursor->set_attribute( $name, $value );
			}
		}
		return $cursor->get_updated_html();
	}

	/**
	 * Visit real anchors while preserving unrelated markup verbatim.
	 *
	 * @param string   $html Original HTML.
	 * @param callable $visit Callback receiving an HTML cursor and decoded href.
	 */
	public static function links( string $html, callable $visit ): string {
		$processor = new WP_HTML_Tag_Processor( $html );
		while ( $processor->next_tag( 'A' ) ) {
			$href = $processor->get_attribute( 'href' );
			if ( is_string( $href ) && '' !== trim( $href ) ) {
				$visit( $processor, trim( $href ) );
			}
		}
		return $processor->get_updated_html();
	}

	/**
	 * Find a content image, preferring the main element in full page HTML.
	 *
	 * @param string $html Rendered content or page.
	 * @return array|null Source attributes of the first image.
	 */
	public static function first_image( string $html ): ?array {
		$processor = new WP_HTML_Tag_Processor( $html );
		$first     = null;
		$best      = -1;
		foreach ( self::content_tokens( $processor ) as $priority => $token ) {
			if ( $priority > $best ) {
				$best  = $priority;
				$first = null;
			}
			if ( 'IMG' !== $token || $processor->is_tag_closer() || null !== $first ) {
				continue;
			}
			$src = $processor->get_attribute( 'src' );
			if ( ! is_string( $src ) || '' === trim( $src ) || preg_match( '/\A(?!https?:)[a-z][a-z0-9+.-]*:/i', trim( $src ) ) ) {
				continue;
			}
			$width  = (string) $processor->get_attribute( 'width' );
			$height = (string) $processor->get_attribute( 'height' );
			$first  = array(
				'url'    => trim( $src ),
				'width'  => ctype_digit( $width ) ? (int) $width : 0,
				'height' => ctype_digit( $height ) ? (int) $height : 0,
			);
			if ( 3 === $best ) {
				break;
			}
		}
		return $first;
	}

	/**
	 * Keep repeated singleton tags for site diagnostics.
	 *
	 * @param string $html Anonymous homepage response.
	 */
	public static function head_occurrences( string $html ): array {
		$cursor = new WP_HTML_Tag_Processor( $html );
		$tags   = array();
		while ( $cursor->next_tag( array( 'tag_closers' => 'visit' ) ) ) {
			$tag = $cursor->get_tag();
			if ( 'BODY' === $tag || ( 'HEAD' === $tag && $cursor->is_tag_closer() ) ) {
				break;
			}
			if ( $cursor->is_tag_closer() ) {
				continue;
			}
			if ( 'TITLE' === $tag ) {
				$tags['title'][] = $cursor->get_modifiable_text();
			} elseif ( 'LINK' === $tag && in_array( 'canonical', preg_split( '/\s+/', strtolower( (string) $cursor->get_attribute( 'rel' ) ) ), true ) ) {
				$tags['canonical'][] = trim( (string) $cursor->get_attribute( 'href' ) );
			} elseif ( 'META' === $tag ) {
				$name = strtolower( trim( (string) ( $cursor->get_attribute( 'name' ) ?? $cursor->get_attribute( 'property' ) ) ) );
				if ( in_array( $name, array( 'description', 'robots', 'og:title', 'og:description', 'og:url', 'og:type', 'og:site_name', 'twitter:card', 'twitter:title', 'twitter:description' ), true ) ) {
					$tags[ $name ][] = (string) $cursor->get_attribute( 'content' );
				}
			}
		}
		return $tags;
	}

	/**
	 * Detect description, canonical and social metadata separately.
	 *
	 * @param string $html Original head markup.
	 */
	public static function head_tags( string $html ): array {
		$processor = new WP_HTML_Tag_Processor( $html );
		$tags      = array();
		while ( $processor->next_tag() ) {
			if ( 'SCRIPT' === $processor->get_tag() && 'application/ld+json' === strtolower( trim( explode( ';', (string) $processor->get_attribute( 'type' ) )[0] ) ) ) {
				$tags['schema'] = true;
			} elseif ( 'TITLE' === $processor->get_tag() ) {
				$tags['title'] = $processor->get_modifiable_text();
			} elseif ( 'LINK' === $processor->get_tag() ) {
				$relations = preg_split( '/\s+/', strtolower( (string) $processor->get_attribute( 'rel' ) ) );
				if ( in_array( 'canonical', $relations, true ) ) {
					$tags['canonical'] = $processor->get_attribute( 'href' ) ?? true;
				}
				if ( in_array( 'alternate', $relations, true ) && 'text/markdown' === strtolower( trim( explode( ';', (string) $processor->get_attribute( 'type' ) )[0] ) ) ) {
					$tags['markdown'] = true;
				}
			} elseif ( 'META' === $processor->get_tag() ) {
				foreach ( array( 'property', 'name' ) as $attribute ) {
					$name = strtolower( trim( (string) $processor->get_attribute( $attribute ) ) );
					if ( in_array( $name, array( 'description', 'robots' ), true ) && 'name' === $attribute ) {
						$tags[ $name ] = $processor->get_attribute( 'content' ) ?? true;
					}
					if ( str_starts_with( $name, 'og:' ) || str_starts_with( $name, 'twitter:' ) || str_starts_with( $name, 'article:' ) ) {
						$tags['social'] = true;
					}
				}
			}
		}
		return $tags;
	}

	/**
	 * Check whether the HTML contains article text or media.
	 *
	 * @param string $html Rendered HTML.
	 * @return bool Whether there is content to analyze.
	 */
	public static function has_content( string $html ): bool {
		$content = self::inspect( $html );
		return null !== $content['text'] || $content['media'];
	}

	/**
	 * Extract plain text with readable word boundaries.
	 *
	 * @param string $html Rendered HTML.
	 * @return string|null Article text, if present.
	 */
	public static function text( string $html ): ?string {
		return self::inspect( $html )['text'];
	}

	/**
	 * Prefer the content body, then the main landmark, an article or the document.
	 * Discard page furniture without losing nested divs or article headings.
	 *
	 * @param WP_HTML_Tag_Processor $processor HTML cursor shared with the consumer.
	 * @param bool                  $landmarks Keep the surrounding main landmark for headings and bylines.
	 */
	public static function content_tokens( WP_HTML_Tag_Processor $processor, bool $landmarks = false ): \Generator {
		$best     = 0;
		$region   = '';
		$depth    = 0;
		$skip     = '';
		$hidden   = 0;
		$document = false;
		$primary  = false;
		while ( $processor->next_token() ) {
			$token = $processor->get_token_name();
			$close = $processor->is_tag_closer();
			if ( $hidden ) {
				if ( $token === $skip ) {
					$hidden += $close ? -1 : 1;
				}
				continue;
			}
			if ( 'BODY' === $token || 'HTML' === $token ) {
				$document = true;
			}
			$role      = ! $close && in_array( $token, array( 'DIV', 'SECTION', 'ARTICLE', 'SPAN' ), true ) ? strtolower( (string) $processor->get_attribute( 'role' ) ) : '';
			$container = ! $close && in_array( $token, array( 'MAIN', 'DIV', 'SECTION', 'ARTICLE', 'UL' ), true );
			$classes   = $container ? (string) $processor->get_attribute( 'class' ) : '';
			$content   = $container && ( preg_match( '/(?:^|\s)articleBody(?:\s|$)/i', (string) $processor->get_attribute( 'itemprop' ) )
				|| preg_match( '/(?:^|\s)(?:entry-content|post-content|wp-block-post-content)(?:\s|$)/i', $classes ) );
			$related   = preg_match( '/(?:^|\s)(?:(?:[a-z0-9_-]+-)?related-?(?:posts|articles)|wp-block-post-template)(?:\s|$)/i', $classes );
			$ignore    = $related || ( $document && $primary && 'ARTICLE' === $token && ! $depth && 'main' !== $role && ! $content ) || in_array( $token, array( 'HEAD', 'TEMPLATE', 'NAV', 'FOOTER' ), true )
				|| in_array( $role, array( 'banner', 'navigation', 'contentinfo', 'complementary' ), true )
				|| ( $document && ( 'ASIDE' === $token || ( 'HEADER' === $token && ! $depth ) ) );
			if ( ! $close && ( null !== $processor->get_attribute( 'hidden' ) || 'true' === strtolower( (string) $processor->get_attribute( 'aria-hidden' ) ) ) ) {
				if ( in_array( $token, array( 'AREA', 'BASE', 'BR', 'COL', 'EMBED', 'HR', 'IMG', 'INPUT', 'LINK', 'META', 'PARAM', 'SOURCE', 'TRACK', 'WBR', 'SCRIPT', 'STYLE', 'TEXTAREA', 'TITLE' ), true ) ) {
					continue;
				}
				$ignore = true;
			}
			if ( ! $close && $ignore ) {
				$skip   = $token;
				$hidden = 1;
				yield $best => 'BR';
				continue;
			}
			if ( ! $depth && ! $close && in_array( $token, array( 'H1', 'P', 'FIGURE', 'IMG' ), true ) ) {
				$primary = true;
			}
			$priority = 'MAIN' === $token || 'main' === $role ? 2 : ( $document && 'ARTICLE' === $token ? 1 : 0 );
			if ( $content && ! $landmarks ) {
				$priority = 3;
			}
			if ( ! $close && ( $priority > $best || ( $priority && $priority === $best && ! $depth ) ) ) {
				$region = $token;
				$depth  = 1;
				$best   = $priority;
			} elseif ( $depth && $token === $region ) {
				$depth += $close ? -1 : 1;
				if ( ! $depth && $best >= 2 ) {
					break;
				}
			}
			if ( ! $best || $depth ) {
				yield $best => $token;
			}
		}
	}

	/**
	 * Inspect the main element when present, or the supplied fragment otherwise.
	 *
	 * @param string $html Rendered HTML.
	 * @return array{text: ?string, media: bool} Extracted text and media presence.
	 */
	private static function inspect( string $html ): array {
		$processor = new WP_HTML_Tag_Processor( $html );
		$text      = '';
		$media     = false;
		$best      = -1;
		$breaks    = array( 'ADDRESS', 'ARTICLE', 'ASIDE', 'BLOCKQUOTE', 'BR', 'CAPTION', 'DD', 'DIV', 'DL', 'DT', 'FIGCAPTION', 'FIGURE', 'FOOTER', 'FORM', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'HEADER', 'HR', 'LI', 'NAV', 'OL', 'P', 'PRE', 'SECTION', 'TABLE', 'TD', 'TH', 'TR', 'UL' );

		foreach ( self::content_tokens( $processor ) as $priority => $token ) {
			if ( $priority > $best ) {
				$best  = $priority;
				$text  = '';
				$media = false;
			}
			if ( '#text' === $token ) {
				$text .= $processor->get_modifiable_text();
			} elseif ( in_array( $token, $breaks, true ) ) {
				$text .= ' ';
			} elseif ( in_array( $token, array( 'IMG', 'SVG', 'VIDEO', 'AUDIO', 'IFRAME', 'EMBED', 'OBJECT', 'CANVAS' ), true ) ) {
				$media = true;
			}
		}

		// Collapse whitespace in plain text after tokenization.
		$text = trim( preg_replace( '/[\s\p{Z}]+/u', ' ', $text ) ?? $text );
		return array(
			'text'  => '' === $text ? null : $text,
			'media' => $media,
		);
	}
}
