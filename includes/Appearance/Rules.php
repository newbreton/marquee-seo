<?php
/**
 * Search appearance settings and robots rules.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Appearance;

/** Normalizes settings and combines directives with WordPress's robots output. */
final class Rules {
	/** Post or term metadata containing explicit snippet overrides. */
	public const META = '_mrqseo_snippet_controls';

	/** Default snippet settings. Empty limits let the search engine choose. */
	public const SNIPPETS = array(
		'max-snippet'       => '',
		'max-image-preview' => 'large',
		'max-video-preview' => '',
		'nosnippet'         => '0',
		'noimageindex'      => '0',
	);

	/** Default indexing choices for routes. */
	public const INDEXING = array(
		'pagination' => false,
		'date'       => false,
		'search'     => true,
		'attachment' => false,
		'taxonomies' => array(),
		'author'     => 'leave',
	);

	/**
	 * Normalize global settings and preserve inactive taxonomy preferences.
	 *
	 * @param mixed $raw Stored or submitted settings.
	 * @return array Normalized settings.
	 */
	public static function settings( mixed $raw ): array {
		$raw      = is_array( $raw ) ? $raw : array();
		$input    = is_array( $raw['indexing'] ?? null ) ? $raw['indexing'] : array();
		$indexing = self::INDEXING;
		foreach ( array( 'pagination', 'date', 'search', 'attachment' ) as $key ) {
			$indexing[ $key ] = in_array( $input[ $key ] ?? $indexing[ $key ], array( '1', 1, true ), true );
		}
		if ( in_array( $input['author'] ?? '', array( 'leave', 'noindex', 'redirect' ), true ) ) {
			$indexing['author'] = $input['author'];
		}
		foreach ( (array) ( $input['taxonomies'] ?? array() ) as $taxonomy => $enabled ) {
			if ( preg_match( '/\A[a-z0-9_-]{1,32}\z/', (string) $taxonomy ) ) {
				$indexing['taxonomies'][ $taxonomy ] = in_array( $enabled, array( '1', 1, true ), true );
			}
		}
		return array(
			'snippets' => array_replace( self::SNIPPETS, self::snippets( $raw['snippets'] ?? null ) ),
			'indexing' => $indexing,
		);
	}

	/**
	 * Validate explicit controls. Blank override fields inherit.
	 *
	 * @param mixed $raw         Submitted controls.
	 * @param bool  $use_default Whether to keep explicit blank numeric defaults.
	 * @return array Validated controls.
	 */
	public static function snippets( mixed $raw, bool $use_default = true ): array {
		$values = array();
		foreach ( self::SNIPPETS as $key => $default ) {
			$value = is_array( $raw ) ? ( $raw[ $key ] ?? null ) : null;
			$value = is_string( $value ) || is_int( $value ) ? trim( (string) $value ) : null;
			$valid = match ( $key ) {
				'max-image-preview'     => in_array( $value, array( 'none', 'standard', 'large' ), true ),
				'nosnippet', 'noimageindex' => in_array( $value, array( '0', '1' ), true ),
				default => ( $use_default && '' === $value ) || ( null !== $value && 1 === preg_match( '/\A(?:-1|0|[1-9][0-9]{0,9})\z/', $value ) ),
			};
			if ( $valid ) {
				$values[ $key ] = $value;
			}
		}
		return $values;
	}

	/**
	 * Apply validated controls to the existing directive map.
	 *
	 * @param array $robots   Existing directives.
	 * @param array $controls Effective controls after applying overrides.
	 * @param bool  $noindex  Whether this route should be excluded from indexing.
	 * @return array Merged directives.
	 */
	public static function robots( array $robots, array $controls, bool $noindex ): array {
		foreach ( $controls as $key => $value ) {
			if ( in_array( $key, array( 'nosnippet', 'noimageindex' ), true ) ) {
				if ( '1' === $value ) {
					$robots[ $key ] = true;
				}
			} elseif ( '' !== $value ) {
				$existing = $robots[ $key ] ?? null;
				if ( 'max-image-preview' === $key ) {
					$ranks = array(
						'none'     => 0,
						'standard' => 1,
						'large'    => 2,
					);
					if ( is_string( $existing ) && isset( $ranks[ $existing ] ) && $ranks[ $existing ] < $ranks[ $value ] ) {
						continue;
					}
				} elseif ( is_numeric( $existing ) && (int) $existing >= 0 && ( '-1' === $value || (int) $existing < (int) $value ) ) {
					$value = (string) $existing;
				}
				$robots[ $key ] = $value;
			}
		}
		if ( ! empty( $robots['nosnippet'] ) ) {
			unset( $robots['max-snippet'] );
		}
		if ( $noindex ) {
			unset( $robots['index'], $robots['all'] );
			$robots['noindex'] = true;
		}
		return $robots;
	}
}
