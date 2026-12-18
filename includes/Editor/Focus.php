<?php
/**
 * Editor-only keyphrase and priority fields.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Editor;

use FlagshipSEO\Meta\Fields;
use WP_Post;
use WP_Term;

/** Stores an ordered set of distinct keyphrases and its primary member. */
final class Focus {

	/** Shared post and term metadata key for keyphrases. */
	public const KEYPHRASES = '_mrqseo_keyphrases';

	/** Shared post and term metadata key for the priority toggle. */
	public const PRIORITY = '_mrqseo_priority_page';

	/** Maximum saved keyphrases per item. */
	public const LIMIT = 10;

	/** Maximum saved characters per phrase. */
	public const LENGTH = 120;

	/**
	 * Get the normalized keyphrase selection for an editor item.
	 *
	 * @param WP_Post|WP_Term $subject Editor item.
	 * @return array{phrases: list<string>, primary: string} Stored selection.
	 */
	public static function get( WP_Post|WP_Term $subject ): array {
		$saved = $subject instanceof WP_Post
			? get_post_meta( $subject->ID, self::KEYPHRASES, true )
			: get_term_meta( $subject->term_id, self::KEYPHRASES, true );
		return self::normalize( $saved['phrases'] ?? array(), $saved['primary'] ?? '' );
	}

	/**
	 * Read the priority toggle for an editor item.
	 *
	 * @param WP_Post|WP_Term $subject Editor item.
	 * @return bool Whether it is marked as a priority page.
	 */
	public static function priority( WP_Post|WP_Term $subject ): bool {
		return '1' === ( $subject instanceof WP_Post
			? get_post_meta( $subject->ID, self::PRIORITY, true )
			: get_term_meta( $subject->term_id, self::PRIORITY, true ) );
	}

	/**
	 * Save the submitted editor fields after the caller verifies authorization.
	 *
	 * @param WP_Post|WP_Term $subject Editor item.
	 * @param array           $values  Unslashed form values.
	 */
	public static function save( WP_Post|WP_Term $subject, array $values ): void {
		$type = $subject instanceof WP_Post ? 'post' : 'term';
		$id   = $subject instanceof WP_Post ? $subject->ID : $subject->term_id;
		if ( is_string( $values['keyphrases'] ?? null ) && is_string( $values['primary'] ?? '' ) ) {
			$phrases   = preg_split( '/\R/u', $values['keyphrases'], self::LIMIT * 4 );
			$selection = self::normalize( $phrases, $values['primary'] ?? '' );
			// Simple view keeps the saved choice only while it remains in the list.
			if ( ! isset( $values['primary'] ) && $selection['phrases'] ) {
				$saved = self::key( self::get( $subject )['primary'] );
				foreach ( $selection['phrases'] as $phrase ) {
					if ( self::key( $phrase ) === $saved ) {
						$selection['primary'] = $phrase;
						break;
					}
				}
			}
			if ( $selection['phrases'] ) {
				update_metadata( $type, $id, self::KEYPHRASES, wp_slash( $selection ) );
			} else {
				delete_metadata( $type, $id, self::KEYPHRASES );
			}
		}
		if ( isset( $values['priority'] ) && in_array( $values['priority'], array( '0', '1' ), true ) ) {
			if ( '1' === $values['priority'] ) {
				update_metadata( $type, $id, self::PRIORITY, '1' );
			} else {
				delete_metadata( $type, $id, self::PRIORITY );
			}
		}
	}

	/**
	 * Deduplicate phrases and ensure the selected primary is in the set.
	 *
	 * @param mixed $values  A submitted or stored list.
	 * @param mixed $primary The chosen primary phrase, if present.
	 * @return array{phrases: list<string>, primary: string} Valid selection.
	 */
	public static function normalize( mixed $values, mixed $primary ): array {
		$phrases = array();
		foreach ( is_array( $values ) ? $values : array() as $value ) {
			$phrase = self::phrase( $value );
			if ( '' !== $phrase ) {
				$phrases[ self::key( $phrase ) ] ??= $phrase;
			}
			if ( count( $phrases ) >= self::LIMIT ) {
				break;
			}
		}

		$primary = self::phrase( $primary );
		if ( '' !== $primary ) {
			$key = self::key( $primary );
			if ( ! isset( $phrases[ $key ] ) && count( $phrases ) === self::LIMIT ) {
				array_pop( $phrases );
			}
			$phrases[ $key ] ??= $primary;
			$primary           = $phrases[ $key ];
		}
		$phrases = array_values( $phrases );
		return array(
			'phrases' => $phrases,
			'primary' => '' === $primary ? ( $phrases[0] ?? '' ) : $primary,
		);
	}

	/**
	 * Normalize a single phrase for storage and lookup.
	 *
	 * @param mixed $value Submitted phrase.
	 * @return string Clean phrase.
	 */
	public static function phrase( mixed $value ): string {
		return is_string( $value ) ? trim( mb_substr( Fields::text( $value ), 0, self::LENGTH, 'UTF-8' ) ) : '';
	}

	/**
	 * Return a case-insensitive lookup key without storing the phrase as a term name.
	 *
	 * @param string $phrase Clean phrase.
	 * @return string SHA-256 lookup key.
	 */
	public static function key( string $phrase ): string {
		$folded = function_exists( 'mb_convert_case' ) ? mb_convert_case( $phrase, MB_CASE_FOLD, 'UTF-8' ) : strtolower( $phrase );
		return hash( 'sha256', $folded );
	}
}
