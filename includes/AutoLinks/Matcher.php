<?php
/**
 * Match rules against article text nodes and insert links.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\AutoLinks;

use FlagshipSEO\Html;
use FlagshipSEO\Sitemaps\Policy;
use WP_Post;

/** Walk token boundaries so existing markup and skipped elements stay intact. */
final class Matcher {

	/**
	 * Apply rules to HTML and return the new HTML with a list of matches.
	 *
	 * @param string $html     Content HTML.
	 * @param array  $settings Normalized auto-link settings.
	 * @param string $self_url Current page address.
	 * @return array{html: string, matches: list<array>} Result.
	 */
	public static function apply( string $html, array $settings, string $self_url = '' ): array {
		$spec  = Options::spec();
		$rules = self::rules( $settings['rules'] ?? array(), $self_url );
		if ( ! $rules || '' === trim( $html ) ) {
			return array(
				'html'    => $html,
				'matches' => array(),
			);
		}
		$exclude_patterns = array();
		foreach ( $settings['exclude'] ?? array() as $phrase ) {
			$pattern = self::pattern( (string) $phrase );
			if ( '' !== $pattern ) {
				$exclude_patterns[] = $pattern;
			}
		}
		$page_limit   = max( 1, (int) ( $settings['page-limit'] ?? $spec['defaults']['page-limit'] ) );
		$phrase_limit = max( 1, (int) ( $settings['phrase-limit'] ?? $spec['defaults']['phrase-limit'] ) );
		$counts       = array_fill( 0, count( $rules ), 0 );
		$page_count   = 0;
		$matches      = array();
		$replacements = array();

		$probe = Html::cursor( $html );
		$best  = 0;
		foreach ( Html::content_tokens( $probe ) as $priority => $token ) {
			unset( $token );
			$best = max( $best, (int) $priority );
		}
		$cursor     = Html::cursor( $html );
		$skip       = '';
		$skip_depth = 0;
		foreach ( Html::content_tokens( $cursor ) as $priority => $token ) {
			if ( (int) $priority !== $best ) {
				continue;
			}
			if ( $skip_depth > 0 ) {
				if ( $token === $skip ) {
					$skip_depth += $cursor->is_tag_closer() ? -1 : 1;
					if ( $skip_depth <= 0 ) {
						$skip_depth = 0;
						$skip       = '';
					}
				}
				continue;
			}
			if ( '#text' === $token ) {
				if ( $page_count >= $page_limit ) {
					break;
				}
				$text = $cursor->get_modifiable_text();
				if ( '' === trim( $text ) ) {
					continue;
				}
				$candidates = array();
				foreach ( $rules as $index => $rule ) {
					if ( $counts[ $index ] >= $phrase_limit ) {
						continue;
					}
					if ( ! preg_match_all( $rule['pattern'], $text, $found, PREG_OFFSET_CAPTURE ) ) {
						continue;
					}
					foreach ( $found[0] as $hit ) {
						if ( self::excluded( $hit[0], $exclude_patterns ) ) {
							continue;
						}
						$candidates[] = array(
							'start'  => (int) $hit[1],
							'length' => strlen( $hit[0] ),
							'match'  => $hit[0],
							'rule'   => $index,
						);
					}
				}
				if ( ! $candidates ) {
					continue;
				}
				usort(
					$candidates,
					static function ( array $a, array $b ): int {
						if ( $a['start'] !== $b['start'] ) {
							return $a['start'] <=> $b['start'];
						}
						if ( $a['length'] !== $b['length'] ) {
							return $b['length'] <=> $a['length'];
						}
						return $a['rule'] <=> $b['rule'];
					}
				);
				$pieces = array();
				$offset = 0;
				$added  = 0;
				foreach ( $candidates as $candidate ) {
					if ( $page_count >= $page_limit ) {
						break;
					}
					if ( $candidate['start'] < $offset || $counts[ $candidate['rule'] ] >= $phrase_limit ) {
						continue;
					}
					$rule     = $rules[ $candidate['rule'] ];
					$matched  = $candidate['match'];
					$pieces[] = self::text( substr( $text, $offset, $candidate['start'] - $offset ) );
					$pieces[] = '<a href="' . esc_url( $rule['url'] ) . '">' . self::text( $matched ) . '</a>';
					++$counts[ $candidate['rule'] ];
					++$page_count;
					++$added;
					$offset    = $candidate['start'] + $candidate['length'];
					$context   = self::context( $text, $candidate['start'], $candidate['length'] );
					$matches[] = array(
						'phrase'  => $rule['phrase'],
						'matched' => $matched,
						'url'     => $rule['url'],
						'context' => $context,
					);
				}
				if ( ! $added ) {
					continue;
				}
				$pieces[]       = self::text( substr( $text, $offset ) );
				$span           = $cursor->token_span();
				$replacements[] = array(
					'start'  => $span[0],
					'length' => $span[1],
					'html'   => implode( '', $pieces ),
				);
				continue;
			}
			if ( in_array( $token, $spec['skip'], true ) && ! $cursor->is_tag_closer() ) {
				if ( in_array( $token, $spec['void'], true ) ) {
					continue;
				}
				$skip       = $token;
				$skip_depth = 1;
			}
		}
		if ( ! $replacements ) {
			return array(
				'html'    => $html,
				'matches' => array(),
			);
		}
		usort(
			$replacements,
			static fn( array $a, array $b ): int => $b['start'] <=> $a['start']
		);
		foreach ( $replacements as $replacement ) {
			$html = substr( $html, 0, $replacement['start'] ) . $replacement['html'] . substr( $html, $replacement['start'] + $replacement['length'] );
		}
		return array(
			'html'    => $html,
			'matches' => $matches,
		);
	}

	/**
	 * Resolve rules to public page addresses and skip self links.
	 *
	 * @param list<array{phrase: string, target: string}> $saved   Saved rules.
	 * @param string                                      $self_url Current page address.
	 * @return list<array{phrase: string, url: string, pattern: string}> Prepared rules.
	 */
	private static function rules( array $saved, string $self_url ): array {
		$rules = array();
		foreach ( $saved as $rule ) {
			$phrase  = Options::phrase( $rule['phrase'] ?? '' );
			$url     = self::url( (string) ( $rule['target'] ?? '' ) );
			$pattern = self::pattern( $phrase );
			if ( '' === $phrase || '' === $url || '' === $pattern ) {
				continue;
			}
			if ( '' !== $self_url && Policy::key( $url ) === Policy::key( $self_url ) ) {
				continue;
			}
			$rules[] = array(
				'phrase'  => $phrase,
				'url'     => $url,
				'pattern' => $pattern,
			);
		}
		return $rules;
	}

	/**
	 * Resolve one stored target to a public page address.
	 *
	 * @param string $target Numeric page ID or site path.
	 */
	public static function url( string $target ): string {
		if ( '' === $target ) {
			return '';
		}
		if ( preg_match( '/^[1-9][0-9]{0,9}$/D', $target ) ) {
			$post = get_post( (int) $target );
			if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status || ! is_post_publicly_viewable( $post ) ) {
				return '';
			}
			return (string) get_permalink( $post );
		}
		$url = (string) home_url( $target );
		return preg_match( '#^https?://#i', $url ) ? $url : '';
	}

	/**
	 * UTF-8 word-boundary pattern for one phrase.
	 *
	 * @param string $phrase Normalized phrase.
	 */
	private static function pattern( string $phrase ): string {
		$words = preg_split( '/[\s\p{Z}]+/u', trim( $phrase ) );
		if ( ! $words ) {
			return '';
		}
		$quoted = array_map( static fn( string $word ): string => preg_quote( $word, '/' ), $words );
		return '/(?<![\p{L}\p{N}])' . implode( '[\s\p{Z}]+', $quoted ) . '(?![\p{L}\p{N}])/iu';
	}

	/**
	 * Check whether matched text contains an excluded word or phrase.
	 *
	 * @param string $matched  Matched text.
	 * @param array  $patterns Exclusion patterns.
	 */
	private static function excluded( string $matched, array $patterns ): bool {
		foreach ( $patterns as $pattern ) {
			if ( preg_match( $pattern, $matched ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Escape plain text for an HTML text node.
	 *
	 * @param string $text Plain text.
	 */
	private static function text( string $text ): string {
		return htmlspecialchars( $text, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8' );
	}

	/**
	 * Build a short readable context around one match.
	 *
	 * @param string $text   Full text node.
	 * @param int    $start  Byte offset.
	 * @param int    $length Byte length.
	 */
	private static function context( string $text, int $start, int $length ): string {
		$before_chars = mb_strlen( substr( $text, 0, $start ), 'UTF-8' );
		$match_chars  = mb_strlen( substr( $text, $start, $length ), 'UTF-8' );
		$prefix       = mb_substr( $text, 0, $before_chars, 'UTF-8' );
		$matched      = mb_substr( $text, $before_chars, $match_chars, 'UTF-8' );
		$suffix       = mb_substr( $text, $before_chars + $match_chars, null, 'UTF-8' );
		$before       = mb_strlen( $prefix, 'UTF-8' ) > 40 ? '…' . mb_substr( $prefix, -40, null, 'UTF-8' ) : $prefix;
		$after        = mb_strlen( $suffix, 'UTF-8' ) > 40 ? mb_substr( $suffix, 0, 40, 'UTF-8' ) . '…' : $suffix;
		return trim( preg_replace( '/[\s\p{Z}]+/u', ' ', $before . $matched . $after ) ?? '' );
	}
}
