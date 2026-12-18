<?php
/**
 * Migration value mapping helpers.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Migration;

use FlagshipSEO\Editor\Focus;
use FlagshipSEO\Meta\Fields;
use FlagshipSEO\Meta\TitleTemplate;
use WP_Post;

/** Converts source plugin values, template variables and keyphrases. */
final class Mapper {

	/**
	 * Convert source tokens to Flagship SEO tokens.
	 *
	 * @param string $source_id Source identifier.
	 * @param string $value     Raw value.
	 * @return array{value:string, flagged:list<string>}
	 */
	public static function tokens( string $source_id, string $value ): array {
		$pattern = Sources::token_pattern( $source_id );

		if ( '' === $pattern ) {
			return array(
				'value'   => $value,
				'flagged' => array(),
			);
		}

		$map     = Sources::token_map( $source_id );
		$flagged = array();

		$converted = preg_replace_callback(
			$pattern,
			static function ( array $matches ) use ( $map, &$flagged ): string {
				$full = $matches[0];
				$key  = isset( $matches[1] ) ? strtolower( (string) $matches[1] ) : '';

				if ( '' !== $key && isset( $map[ $key ] ) ) {
					return $map[ $key ];
				}

				if ( ! in_array( $full, $flagged, true ) ) {
					$flagged[] = $full;
				}

				return $full;
			},
			$value
		);

		if ( null === $converted ) {
			return array(
				'value'   => $value,
				'flagged' => array(),
			);
		}

		return array(
			'value'   => $converted,
			'flagged' => $flagged,
		);
	}

	/**
	 * Decode legacy lists without instantiating objects from source data.
	 *
	 * @param string $raw Stored list.
	 */
	public static function decode_list( string $raw ): ?array {
		if ( ! str_starts_with( $raw, 'a:' ) || ! is_serialized( $raw ) ) {
			return null;
		}
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize, WordPress.PHP.NoSilencedErrors.Discouraged -- Malformed source arrays are skipped. Classes are disabled.
		$list = @unserialize(
			$raw,
			array(
				'allowed_classes' => false,
				'max_depth'       => 8,
			)
		);
		return is_array( $list ) ? $list : null;
	}

	/**
	 * Fill our tokens with values from one post.
	 *
	 * @param string $converted Converted template text.
	 * @param int    $post_id   Post ID.
	 */
	public static function expand( string $converted, int $post_id ): string {
		$post = get_post( $post_id );

		return TitleTemplate::render(
			$converted,
			static fn ( string $key ): string => Fields::text(
				self::variable( strtolower( $key ), $post instanceof WP_Post ? $post : null )
			)
		);
	}

	/**
	 * Normalize source keyphrase data into a Focus selection.
	 *
	 * @param string $source_id Source identifier.
	 * @param mixed  $raw       Primary raw value.
	 * @param mixed  $extra     Optional additional raw value.
	 * @return array{phrases:list<string>, primary:string}
	 */
	public static function keyphrases( string $source_id, mixed $raw, mixed $extra = null ): array {
		$fields = Sources::fields( $source_id );
		$format = is_string( $fields['keyphrase']['format'] ?? null ) ? $fields['keyphrase']['format'] : 'comma';

		if ( 'yoast' === $format ) {
			$primary = is_scalar( $raw ) ? trim( (string) $raw ) : '';
			$phrases = '' === $primary ? array() : array( $primary );

			if ( is_string( $extra ) && '' !== trim( $extra ) ) {
				$decoded = json_decode( $extra, true, 5 );
				if ( is_array( $decoded ) ) {
					foreach ( $decoded as $item ) {
						$word = is_array( $item ) && is_string( $item['keyword'] ?? null )
							? $item['keyword']
							: ( is_string( $item ) ? $item : '' );
						if ( '' !== trim( $word ) ) {
							$phrases[] = $word;
						}
					}
				}
			}

			return Focus::normalize( $phrases, $primary );
		}

		if ( 'aioseo' === $format ) {
			$data = null;
			if ( is_array( $raw ) ) {
				$data = $raw;
			} elseif ( is_string( $raw ) ) {
				$decoded = json_decode( trim( $raw ), true, 5 );
				if ( is_array( $decoded ) ) {
					$data = $decoded;
				}
			}

			if ( is_array( $data ) ) {
				$primary = is_string( $data['focus']['keyphrase'] ?? null ) ? $data['focus']['keyphrase'] : '';
				$phrases = '' === trim( $primary ) ? array() : array( $primary );

				if ( is_array( $data['additional'] ?? null ) ) {
					foreach ( $data['additional'] as $item ) {
						$word = is_array( $item ) && is_string( $item['keyphrase'] ?? null )
							? $item['keyphrase']
							: ( is_string( $item ) ? $item : '' );
						if ( '' !== trim( $word ) ) {
							$phrases[] = $word;
						}
					}
				}

				return Focus::normalize( $phrases, $primary );
			}
		}

		// Comma-separated lists and the default format.
		$items   = is_array( $raw ) ? array_values( $raw ) : explode( ',', is_scalar( $raw ) ? (string) $raw : '' );
		$phrases = array();

		foreach ( $items as $item ) {
			$word = is_scalar( $item ) ? trim( (string) $item ) : '';
			if ( '' !== $word ) {
				$phrases[] = $word;
			}
		}

		return Focus::normalize( $phrases, $phrases[0] ?? '' );
	}

	/**
	 * Interpret a flag or list field value.
	 *
	 * @param array $field Field definition.
	 * @param mixed $raw   Raw value.
	 * @return bool|null True when the flag is set, null otherwise.
	 */
	public static function flag( array $field, mixed $raw ): ?bool {
		$type = $field['type'] ?? '';

		if ( 'flag' === $type ) {
			$map = is_array( $field['map'] ?? null ) ? $field['map'] : array();
			$key = strtolower( trim( is_scalar( $raw ) ? (string) $raw : '' ) );

			foreach ( $map as $k => $v ) {
				if ( true === $v && strtolower( (string) $k ) === $key ) {
					return true;
				}
			}

			return null;
		}

		if ( 'list' === $type ) {
			$needle = strtolower( (string) ( $field['value'] ?? '' ) );

			if ( is_string( $raw ) ) {
				$unserialized = self::decode_list( $raw );
				if ( is_array( $unserialized ) ) {
					$raw = $unserialized;
				} else {
					$raw = explode( ',', $raw );
				}
			}

			if ( is_array( $raw ) ) {
				foreach ( $raw as $item ) {
					if ( is_scalar( $item ) && strtolower( trim( (string) $item ) ) === $needle ) {
						return true;
					}
				}
			}

			return null;
		}

		return null;
	}

	/**
	 * Resolve an attachment ID or image URL to an image attachment ID.
	 *
	 * @param mixed $raw Raw value.
	 * @return int|null Attachment ID when it is an image.
	 */
	public static function image( mixed $raw ): ?int {
		if ( ! is_scalar( $raw ) ) {
			return null;
		}

		$value = trim( (string) $raw );
		if ( '' === $value ) {
			return null;
		}

		if ( ctype_digit( $value ) ) {
			$id = (int) $value;
			return $id > 0 && wp_attachment_is_image( $id ) ? $id : null;
		}

		$parts = wp_parse_url( $value );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || ! in_array( strtolower( (string) ( $parts['scheme'] ?? '' ) ), array( 'http', 'https' ), true ) ) {
			return null;
		}

		$id = (int) attachment_url_to_postid( esc_url_raw( $value, array( 'http', 'https' ) ) );

		return $id > 0 && wp_attachment_is_image( $id ) ? $id : null;
	}

	/**
	 * Resolve a single variable key to its string value.
	 *
	 * @param string       $key  Lower-case variable key.
	 * @param WP_Post|null $post Post context.
	 */
	private static function variable( string $key, ?WP_Post $post ): string {
		switch ( $key ) {
			case 'title':
				return $post ? get_the_title( $post ) : '';
			case 'sitename':
				return get_bloginfo( 'name' );
			case 'tagline':
				return get_bloginfo( 'description' );
			case 'sep':
				return apply_filters( 'document_title_separator', '-' );
			case 'category':
				return $post ? (string) ( get_the_category( $post->ID )[0]->name ?? '' ) : '';
			case 'author':
				return $post ? (string) get_the_author_meta( 'display_name', $post->post_author ) : '';
			case 'date':
				return $post ? get_the_date( '', $post ) : '';
			case 'modified':
				return $post ? get_the_modified_date( '', $post ) : '';
			case 'year':
				return wp_date( 'Y' );
			case 'excerpt':
				return $post ? $post->post_excerpt : '';
			case 'term':
			case 'page':
				return '';
		}

		if ( $post && preg_match( '/\Acf_(?:\{([a-z0-9_.:-]+)\}|([a-z0-9_.:-]+))\z/i', $key, $m ) ) {
			$field = '' !== $m[1] ? $m[1] : ( $m[2] ?? '' );

			return '' === $field || is_protected_meta( $field, 'post' ) ? '' : (string) get_post_meta( $post->ID, $field, true );
		}

		return '';
	}
}
