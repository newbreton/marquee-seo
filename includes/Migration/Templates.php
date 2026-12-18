<?php
/**
 * Title template migration planner.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Migration;

use FlagshipSEO\Settings;

/** Plans title template imports from another plugin's option data. */
final class Templates {

	/**
	 * Build a migration plan for title templates.
	 *
	 * @param string $source_id Source identifier.
	 * @param bool   $replace   Whether to replace existing non-default values.
	 * @return array Plan array with templates, rows, counts, and changed flag.
	 */
	public static function plan( string $source_id, bool $replace ): array {
		$current = Settings::site()->get()['title_templates'];

		$templates = array(
			'contexts'   => self::normalize_contexts( $current['contexts'] ?? array() ),
			'post_types' => is_array( $current['post_types'] ?? null ) ? $current['post_types'] : array(),
		);

		$rows   = array();
		$counts = array(
			'templates' => 0,
			'kept'      => 0,
			'flagged'   => 0,
			'same'      => 0,
		);

		$source_def = Sources::get( $source_id );
		$def        = is_array( $source_def ) ? ( $source_def['templates'] ?? null ) : null;

		if ( ! is_array( $def ) || empty( $def['option'] ) ) {
			return array(
				'templates' => $templates,
				'rows'      => $rows,
				'counts'    => $counts,
				'changed'   => false,
			);
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only inspection of another plugin's saved option for preview.
		$raw = get_option( $def['option'] );

		if ( isset( $def['format'] ) && 'json' === $def['format'] ) {
			if ( is_string( $raw ) ) {
				$decoded = json_decode( $raw, true, 10 );
				$raw     = is_array( $decoded ) ? $decoded : null;
			}
		}

		if ( ! is_array( $raw ) ) {
			return array(
				'templates' => $templates,
				'rows'      => $rows,
				'counts'    => $counts,
				'changed'   => false,
			);
		}

		// Process context templates.
		if ( ! empty( $def['contexts'] ) && is_array( $def['contexts'] ) ) {
			foreach ( $def['contexts'] as $context => $path ) {
				$source = self::value( $raw, (array) $path );

				if ( '' === $source ) {
					continue;
				}

				$converted = Mapper::tokens( $source_id, $source );
				$default   = Settings::TITLE_TEMPLATES[ $context ] ?? '';
				$old       = $templates['contexts'][ $context ] ?? $default;
				$flagged   = $converted['flagged'];
				$new_value = $converted['value'];

				if ( ! empty( $flagged ) ) {
					$outcome = 'flagged';
					++$counts['flagged'];
				} elseif ( $new_value === $old ) {
					$outcome = 'same';
					++$counts['same'];
				} elseif ( $old !== $default && ! $replace ) {
					$outcome = 'kept';
					++$counts['kept'];
				} else {
					$outcome = 'import';
					++$counts['templates'];
					$templates['contexts'][ $context ] = $new_value;
				}

				$rows[] = array(
					'key'     => 'contexts.' . $context,
					'context' => (string) $context,
					'type'    => '',
					'name'    => '',
					'old'     => $old,
					'source'  => $source,
					'new'     => trim( $new_value ),
					'outcome' => $outcome,
					'flagged' => $flagged,
				);
			}
		}

		// Process post type templates.
		if ( ! empty( $def['types'] ) && is_array( $def['types'] ) ) {
			foreach ( Sources::post_types() as $type ) {
				$source = '';

				foreach ( $def['types'] as $path ) {
					$source = self::value( $raw, (array) $path, $type );
					if ( '' !== $source ) {
						break;
					}
				}

				if ( '' === $source ) {
					continue;
				}

				$converted = Mapper::tokens( $source_id, $source );
				$default   = Settings::TITLE_TEMPLATES['singular'] ?? '';
				$old       = $templates['post_types'][ $type ] ?? $default;
				$flagged   = $converted['flagged'];
				$new_value = $converted['value'];

				$post_type_obj = get_post_type_object( $type );
				$name          = ( $post_type_obj && isset( $post_type_obj->labels ) ) ? $post_type_obj->labels->name : $type;

				if ( ! empty( $flagged ) ) {
					$outcome = 'flagged';
					++$counts['flagged'];
				} elseif ( $new_value === $old ) {
					$outcome = 'same';
					++$counts['same'];
				} elseif ( $old !== $default && ! $replace ) {
					$outcome = 'kept';
					++$counts['kept'];
				} else {
					$outcome = 'import';
					++$counts['templates'];
					$templates['post_types'][ $type ] = $new_value;
				}

				$rows[] = array(
					'key'     => 'post_types.' . $type,
					'context' => '',
					'type'    => $type,
					'name'    => $name,
					'old'     => $old,
					'source'  => $source,
					'new'     => trim( $new_value ),
					'outcome' => $outcome,
					'flagged' => $flagged,
				);
			}
		}

		// Normalize current for comparison.
		$current_normalized = array(
			'contexts'   => self::normalize_contexts( $current['contexts'] ?? array() ),
			'post_types' => is_array( $current['post_types'] ?? null ) ? $current['post_types'] : array(),
		);

		$changed = ( $templates !== $current_normalized );

		return array(
			'templates' => $templates,
			'rows'      => $rows,
			'counts'    => $counts,
			'changed'   => $changed,
		);
	}

	/**
	 * Fill missing context keys with defaults.
	 *
	 * @param array $contexts Raw contexts array.
	 * @return array Normalized contexts.
	 */
	private static function normalize_contexts( array $contexts ): array {
		$normalized = array();

		foreach ( Settings::TITLE_TEMPLATES as $context => $default ) {
			$normalized[ $context ] = (string) ( $contexts[ $context ] ?? $default );
		}

		return $normalized;
	}

	/**
	 * Walk a nested data array by path segments, substituting %s with type.
	 *
	 * @param array  $data Source data array.
	 * @param array  $path Path segments.
	 * @param string $type Post type for %s substitution.
	 * @return string Resolved value or empty string.
	 */
	private static function value( array $data, array $path, string $type = '' ): string {
		$current = $data;

		foreach ( $path as $segment ) {
			$segment = (string) $segment;

			if ( str_contains( $segment, '%s' ) ) {
				if ( '' === $type ) {
					return '';
				}
				$segment = str_replace( '%s', $type, $segment );
			}

			if ( ! is_array( $current ) || ! array_key_exists( $segment, $current ) ) {
				return '';
			}

			$current = $current[ $segment ];
		}

		if ( ! is_string( $current ) ) {
			return '';
		}

		$current = trim( $current );

		return $current;
	}
}
