<?php
/**
 * Convert rendered page HTML to readable Markdown.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Markdown;

use FlagshipSEO\Html;
use WP_HTML_Tag_Processor;

/** Read the main article region and write structured plain Markdown. */
final class Converter {

	/**
	 * Convert HTML into Markdown.
	 *
	 * @param string $html Rendered content or full page HTML.
	 */
	public static function convert( string $html ): string {
		$tokens = self::tokens( $html );
		if ( ! $tokens ) {
			return '';
		}
		return self::finish( self::render_nodes( $tokens ) );
	}

	/**
	 * Collect token nodes from the best content region.
	 *
	 * @param string $html HTML document or fragment.
	 * @return list<array> Node tree.
	 */
	private static function tokens( string $html ): array {
		$rules = require dirname( __DIR__, 2 ) . '/data/markdown.php';
		$probe = Html::cursor( $html );
		$best  = 0;
		foreach ( Html::content_tokens( $probe ) as $priority => $token ) {
			$best = max( $best, (int) $priority );
		}

		$processor  = Html::cursor( $html );
		$stack      = array(
			array(
				'tag'      => '#root',
				'children' => array(),
			),
		);
		$skip       = '';
		$skip_depth = 0;
		$append     = static function ( array $node ) use ( &$stack ): void {
			$index                         = count( $stack ) - 1;
			$stack[ $index ]['children'][] = $node;
		};
		// Close implicit descendants from the inside out, preserving their content.
		$close_to = static function ( int $index ) use ( &$stack, $append ): void {
			for ( $i = count( $stack ) - 1; $i >= $index; --$i ) {
				$node = array_pop( $stack );
				$append( $node );
			}
		};
		foreach ( Html::content_tokens( $processor ) as $priority => $token ) {
			if ( (int) $priority < $best ) {
				continue;
			}
			if ( '#text' === $token ) {
				if ( '' === $skip ) {
					$append(
						array(
							'tag'  => '#text',
							'text' => $processor->get_modifiable_text(),
						)
					);
				}
				continue;
			}
			if ( ! preg_match( '/^[A-Z][A-Z0-9-]*$/', $token ) ) {
				continue;
			}
			if ( 'BR' === $token && 'BR' !== $processor->get_tag() ) {
				// An ignored region boundary arrived as a separator.
				continue;
			}
			// The tag processor consumes raw text and its closing tag as one token.
			if ( in_array( $token, $rules['atomic'], true ) ) {
				continue;
			}
			$close = $processor->is_tag_closer();
			if ( '' !== $skip ) {
				if ( $token === $skip ) {
					$skip_depth += $close ? -1 : 1;
					if ( $skip_depth <= 0 ) {
						$skip       = '';
						$skip_depth = 0;
					}
				}
				continue;
			}
			if ( $close ) {
				for ( $i = count( $stack ) - 1; 0 < $i; --$i ) {
					if ( strtolower( $token ) === $stack[ $i ]['tag'] ) {
						break;
					}
				}
				if ( 0 < $i ) {
					$close_to( $i );
				}
				continue;
			}
			$void = in_array( $token, $rules['void'], true );
			if ( ! $void && ( in_array( $token, $rules['skip'], true ) || in_array( strtolower( (string) $processor->get_attribute( 'role' ) ), $rules['roles'], true )
				|| null !== $processor->get_attribute( 'hidden' ) || 'true' === strtolower( (string) $processor->get_attribute( 'aria-hidden' ) ) ) ) {
				$skip       = $token;
				$skip_depth = 1;
				continue;
			}
			if ( 'LI' === $token ) {
				for ( $i = count( $stack ) - 1; $i > 0; --$i ) {
					if ( in_array( $stack[ $i ]['tag'], array( 'ul', 'ol' ), true ) ) {
						break;
					}
					if ( 'li' === $stack[ $i ]['tag'] ) {
						$close_to( $i );
						break;
					}
				}
			}
			$node = array(
				'tag'   => strtolower( $token ),
				'attrs' => self::attributes( $processor, $token ),
			);
			if ( $void ) {
				$append( $node );
				continue;
			}
			$node['children'] = array();
			$stack[]          = $node;
		}
		$close_to( 1 );
		return $stack[0]['children'];
	}

	/**
	 * Keep only the attributes each element needs.
	 *
	 * @param WP_HTML_Tag_Processor $processor Cursor on the tag.
	 * @param string                $tag       Tag name.
	 * @return array<string, string> Attributes.
	 */
	private static function attributes( WP_HTML_Tag_Processor $processor, string $tag ): array {
		$names = match ( $tag ) {
			'A'    => array( 'href', 'title' ),
			'IMG'  => array( 'src', 'alt', 'title' ),
			'CODE' => array( 'class' ),
			'OL'   => array( 'start' ),
			default => array(),
		};
		$attrs = array();
		foreach ( $names as $name ) {
			$value = $processor->get_attribute( $name );
			if ( is_string( $value ) && '' !== trim( $value ) ) {
				$attrs[ $name ] = $value;
			}
		}
		return $attrs;
	}

	/**
	 * Render parsed nodes.
	 *
	 * @param list<array> $nodes Node list.
	 */
	private static function render_nodes( array $nodes ): string {
		$out = '';
		foreach ( $nodes as $node ) {
			$tag      = $node['tag'];
			$children = $node['children'] ?? array();
			if ( '#text' === $tag ) {
				$text = $node['text'];
				$out .= self::literal( preg_replace( '/[\s\p{Z}]+/u', ' ', $text ) ?? '' );
				continue;
			}
			if ( 'br' === $tag ) {
				$out .= "\n";
				continue;
			}
			if ( 'hr' === $tag ) {
				$out .= "\n\n---\n\n";
				continue;
			}
			if ( 'img' === $tag ) {
				$out .= self::image( $node['attrs'] ?? array() );
				continue;
			}
			if ( 'pre' === $tag ) {
				$out .= self::code_block( $node );
				continue;
			}
			if ( in_array( $tag, array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) ) {
				$level = (int) substr( $tag, 1 );
				$text  = self::inline( self::render_nodes( $children ) );
				if ( '' !== $text ) {
					$out .= "\n\n" . str_repeat( '#', $level ) . ' ' . $text . "\n\n";
				}
				continue;
			}
			if ( 'p' === $tag ) {
				$text = self::inline( self::render_nodes( $children ) );
				if ( '' !== $text ) {
					$out .= "\n\n" . $text . "\n\n";
				}
				continue;
			}
			if ( in_array( $tag, array( 'div', 'section', 'article', 'main', 'body', 'html' ), true ) ) {
				$inner = trim( self::render_nodes( $children ) );
				if ( '' !== $inner ) {
					$out .= "\n\n" . $inner . "\n\n";
				}
				continue;
			}
			if ( 'blockquote' === $tag ) {
				$inner = trim( self::render_nodes( $children ) );
				if ( '' !== $inner ) {
					$lines = explode( "\n", $inner );
					$out  .= "\n\n" . implode( "\n", array_map( static fn( $line ) => '' === $line ? '>' : '> ' . $line, $lines ) ) . "\n\n";
				}
				continue;
			}
			if ( 'ul' === $tag || 'ol' === $tag ) {
				$out .= self::listing( $node, 'ol' === $tag );
				continue;
			}
			if ( 'table' === $tag ) {
				$out .= self::table( $node );
				continue;
			}
			if ( 'code' === $tag ) {
				$text = self::raw_text( $children );
				if ( '' !== $text ) {
					$out .= self::inline_code( $text );
				}
				continue;
			}
			if ( 'strong' === $tag || 'b' === $tag || 'em' === $tag || 'i' === $tag || 'del' === $tag || 's' === $tag || 'strike' === $tag ) {
				$inner = self::inline( self::render_nodes( $children ) );
				if ( '' === $inner ) {
					continue;
				}
				$out .= match ( $tag ) {
					'strong', 'b' => '**' . $inner . '**',
					'em', 'i'     => '*' . $inner . '*',
					default       => '~~' . $inner . '~~',
				};
				continue;
			}
			if ( 'a' === $tag ) {
				$text = self::inline( self::render_nodes( $children ) );
				$href = self::url( $node['attrs']['href'] ?? '' );
				if ( '' === $href ) {
					$out .= $text;
				} else {
					$out .= '[' . ( '' !== $text ? $text : self::literal( $href ) ) . '](' . $href . ')';
				}
				continue;
			}
			if ( 'dt' === $tag ) {
				$text = self::inline( self::render_nodes( $children ) );
				if ( '' !== $text ) {
					$out .= "\n\n**" . $text . '** ';
				}
				continue;
			}
			if ( 'dd' === $tag ) {
				$text = self::inline( self::render_nodes( $children ) );
				if ( '' !== $text ) {
					$out .= $text . "\n\n";
				}
				continue;
			}
			if ( 'figcaption' === $tag ) {
				$text = self::inline( self::render_nodes( $children ) );
				if ( '' !== $text ) {
					$out .= "\n\n_" . $text . "_\n\n";
				}
				continue;
			}
			if ( 'summary' === $tag ) {
				$text = self::inline( self::render_nodes( $children ) );
				if ( '' !== $text ) {
					$out .= "\n\n**" . $text . "**\n\n";
				}
				continue;
			}
			$out .= self::render_nodes( $children );
		}
		return $out;
	}

	/**
	 * Collapse whitespace in one inline fragment.
	 *
	 * @param string $text Rendered inline Markdown.
	 */
	private static function inline( string $text ): string {
		$text = preg_replace( '/[\s\p{Z}]+/u', ' ', $text ) ?? '';
		return trim( $text );
	}

	/**
	 * Render one list and its nested lists.
	 *
	 * @param array $node    List node.
	 * @param bool  $ordered Ordered list.
	 */
	private static function listing( array $node, bool $ordered ): string {
		$start  = $ordered ? max( 1, (int) ( $node['attrs']['start'] ?? 1 ) ) : 1;
		$lines  = array();
		$number = $start;
		foreach ( $node['children'] ?? array() as $item ) {
			if ( 'li' !== ( $item['tag'] ?? '' ) ) {
				continue;
			}
			$marker = $ordered ? $number . '. ' : '- ';
			if ( $ordered ) {
				++$number;
			}
			$width  = strlen( $marker );
			$body   = array();
			$nested = array();
			foreach ( $item['children'] ?? array() as $child ) {
				if ( in_array( $child['tag'] ?? '', array( 'ul', 'ol' ), true ) ) {
					$nested[] = trim( self::listing( $child, 'ol' === $child['tag'] ) );
				} else {
					$body[] = $child;
				}
			}
			$text = trim( preg_replace( '/\n{2,}/', "\n", self::render_nodes( $body ) ) ?? '' );
			$rows = explode( "\n", $text );
			$rows = array_map( static fn( $line ) => trim( $line ), $rows );
			$line = $marker . ( $rows[0] ?? '' );
			foreach ( array_slice( $rows, 1 ) as $extra ) {
				$line .= "\n" . str_repeat( ' ', $width ) . $extra;
			}
			foreach ( $nested as $group ) {
				foreach ( explode( "\n", $group ) as $sub ) {
					$line .= "\n" . str_repeat( ' ', $width ) . $sub;
				}
			}
			$lines[] = rtrim( $line );
		}
		return $lines ? "\n\n" . implode( "\n", $lines ) . "\n\n" : '';
	}

	/**
	 * Render a Markdown table with a header row.
	 *
	 * @param array $node Table node.
	 */
	private static function table( array $node ): string {
		$rows = array();
		self::collect_rows( $node['children'] ?? array(), $rows );
		$cells = array();
		foreach ( $rows as $row ) {
			$line = array();
			foreach ( $row['children'] ?? array() as $cell ) {
				if ( ! in_array( $cell['tag'] ?? '', array( 'th', 'td' ), true ) ) {
					continue;
				}
				$text   = self::inline( self::render_nodes( $cell['children'] ?? array() ) );
				$line[] = str_replace( '|', '\\|', $text );
			}
			if ( $line ) {
				$cells[] = $line;
			}
		}
		if ( ! $cells ) {
			return '';
		}
		$columns = max( array_map( 'count', $cells ) );
		// Only the header must match the separator width. Keep sparse tables bounded.
		$cells[0] = array_pad( $cells[0], $columns, '' );
		$lines    = array( '| ' . implode( ' | ', $cells[0] ) . ' |', '| ' . implode( ' | ', array_fill( 0, $columns, '---' ) ) . ' |' );
		foreach ( array_slice( $cells, 1 ) as $row ) {
			$lines[] = '| ' . implode( ' | ', $row ) . ' |';
		}
		return "\n\n" . implode( "\n", $lines ) . "\n\n";
	}

	/**
	 * Gather table rows without descending into nested tables.
	 *
	 * @param list<array> $nodes Children.
	 * @param list<array> $rows  Collected rows.
	 */
	private static function collect_rows( array $nodes, array &$rows ): void {
		foreach ( $nodes as $node ) {
			if ( 'tr' === ( $node['tag'] ?? '' ) ) {
				$rows[] = $node;
			} elseif ( in_array( $node['tag'] ?? '', array( 'thead', 'tbody', 'tfoot' ), true ) ) {
				self::collect_rows( $node['children'] ?? array(), $rows );
			}
		}
	}

	/**
	 * Render a fenced code block and keep its whitespace.
	 *
	 * @param array $node Pre node.
	 */
	private static function code_block( array $node ): string {
		$text = rtrim( self::raw_text( $node['children'] ?? array() ), "\r\n" );
		if ( '' === trim( $text ) ) {
			return '';
		}
		$fence = self::fence( $text );
		$lang  = self::language( $node['children'] ?? array() );
		return "\n\n" . $fence . $lang . "\n" . $text . "\n" . $fence . "\n\n";
	}

	/**
	 * Wrap inline code with enough backticks.
	 *
	 * @param string $text Code text.
	 */
	private static function inline_code( string $text ): string {
		if ( str_contains( $text, '`' ) ) {
			$fence = self::fence( $text );
			return $fence . ' ' . $text . ' ' . $fence;
		}
		return '`' . $text . '`';
	}

	/**
	 * Longest run of backticks plus one.
	 *
	 * @param string $text Code text.
	 */
	private static function fence( string $text ): string {
		preg_match_all( '/`+/', $text, $matches );
		$longest = $matches[0] ? max( array_map( 'strlen', $matches[0] ) ) : 0;
		return str_repeat( '`', max( 3, $longest + 1 ) );
	}

	/**
	 * Read a safe language token from a wrapped code element.
	 *
	 * @param list<array> $nodes Children.
	 */
	private static function language( array $nodes ): string {
		foreach ( $nodes as $node ) {
			if ( 'code' === ( $node['tag'] ?? '' ) && preg_match( '/(?:^|\s)(?:language|lang)-([a-z0-9_+#-]+)/i', (string) ( $node['attrs']['class'] ?? '' ), $match ) ) {
				return strtolower( $match[1] );
			}
			if ( ! empty( $node['children'] ) ) {
				$found = self::language( $node['children'] );
				if ( '' !== $found ) {
					return $found;
				}
			}
		}
		return '';
	}

	/**
	 * Collect raw text, preserving source spacing.
	 *
	 * @param list<array> $nodes Node children.
	 */
	private static function raw_text( array $nodes ): string {
		$text = '';
		foreach ( $nodes as $node ) {
			if ( '#text' === ( $node['tag'] ?? '' ) ) {
				$text .= $node['text'];
			} elseif ( 'br' === ( $node['tag'] ?? '' ) ) {
				$text .= "\n";
			} else {
				$text .= self::raw_text( $node['children'] ?? array() );
			}
		}
		return $text;
	}

	/**
	 * Markdown image with alt text.
	 *
	 * @param array<string, string> $attrs Source attributes.
	 */
	private static function image( array $attrs ): string {
		$src = self::url( $attrs['src'] ?? '', true );
		if ( '' === $src ) {
			return '';
		}
		$alt   = self::literal( self::inline( (string) ( $attrs['alt'] ?? '' ) ) );
		$title = self::inline( (string) ( $attrs['title'] ?? '' ) );
		return '![' . $alt . '](' . $src . ( '' !== $title ? ' "' . str_replace( '"', '\\"', $title ) . '"' : '' ) . ')';
	}

	/**
	 * Allow safe destinations and encode spaces and parentheses.
	 *
	 * @param string $value Raw attribute value.
	 * @param bool   $image Whether this is an image source.
	 */
	private static function url( string $value, bool $image = false ): string {
		$value = trim( preg_replace( '/[\r\n\t]+/', '', $value ) ?? '' );
		if ( '' === $value ) {
			return '';
		}
		$parts = wp_parse_url( $value );
		if ( false === $parts || str_contains( $value, '\\' ) ) {
			return '';
		}
		$scheme = strtolower( (string) ( $parts['scheme'] ?? '' ) );
		if ( '' !== $scheme && ! in_array( $scheme, $image ? array( 'http', 'https' ) : array( 'http', 'https', 'mailto', 'tel' ), true ) ) {
			return '';
		}
		return str_replace( array( ' ', '(', ')', '<', '>' ), array( '%20', '%28', '%29', '%3C', '%3E' ), $value );
	}

	/**
	 * Tidy blank lines outside code fences and add one final newline.
	 *
	 * @param string $markdown Rendered Markdown.
	 */
	private static function finish( string $markdown ): string {
		$lines = explode( "\n", str_replace( array( "\r\n", "\r" ), "\n", trim( $markdown ) ) );
		$out   = array();
		$fence = '';
		$blank = 0;
		foreach ( $lines as $line ) {
			if ( '' === $fence && $blank >= 2 && '' === trim( $line ) ) {
				continue;
			}
			$out[] = '' === $fence ? rtrim( $line ) : $line;
			if ( '' === trim( $line ) ) {
				++$blank;
			} else {
				$blank = 0;
			}
			if ( preg_match( '/^(`{3,})/', ltrim( $line ), $match ) ) {
				if ( '' === $fence ) {
					$fence = $match[1];
				} elseif ( $match[1] === $fence ) {
					$fence = '';
				}
			}
		}
		return rtrim( implode( "\n", $out ) ) . "\n";
	}

	/**
	 * Preserve literal punctuation outside code without creating links or HTML.
	 *
	 * @param string $text Visible text.
	 */
	private static function literal( string $text ): string {
		return str_replace( '<', '&lt;', addcslashes( $text, '\\[]*_`' ) );
	}
}
