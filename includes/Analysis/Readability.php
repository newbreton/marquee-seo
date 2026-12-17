<?php
/**
 * Language-aware writing estimates.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Analysis;

/** Heuristics are advice for editors, not grammar diagnoses. */
final class Readability {
	/**
	 * Count words in Unicode plain text.
	 *
	 * @param string $text Plain text.
	 */
	public static function words( string $text ): int {
		return (int) preg_match_all( '/[\p{L}\p{N}][\p{L}\p{M}\p{N}\x27’]*/u', $text );
	}

	/**
	 * Compile a literal list of words and phrases.
	 *
	 * @param array $terms Profile entries.
	 */
	private static function pattern( array $terms ): string {
		return '/\b(?:' . implode( '|', array_map( static fn( $term ) => preg_quote( $term, '/' ), $terms ) ) . ')\b/iu';
	}

	/**
	 * Estimate readability using prose paragraphs when available.
	 *
	 * @param array  $doc Observations.
	 * @param string $language Primary subtag.
	 */
	public static function checks( array $doc, string $language ): array {
		$profiles = require dirname( __DIR__, 2 ) . '/data/language-profiles.php';
		$profile  = $profiles[ $language ] ?? null;
		if ( ! $profile ) {
			return array( Report::row( 'readability-language', 'info', array(), 'readability' ) );
		}
		$paragraphs  = $doc['paragraphs'] ? $doc['paragraphs'] : array( $doc['text'] );
		$words       = 0;
		$syllables   = 0;
		$count       = 0;
		$passive     = 0;
		$transitions = 0;
		$repeated    = 0;
		$fillers     = 0;
		$long        = 0;
		$last        = '';
		$run         = 0;
		$transition  = self::pattern( $profile['transitions'] );
		$filler      = self::pattern( $profile['fillers'] );
		foreach ( $paragraphs as $paragraph ) {
			$long += (int) ( self::words( $paragraph ) > 150 );
			foreach ( preg_split( $profile['sentence'], trim( $paragraph ), -1, PREG_SPLIT_NO_EMPTY ) as $sentence ) {
				preg_match_all( '/[\p{L}\p{N}][\p{L}\p{M}\p{N}\x27’]*/u', $sentence, $matches );
				if ( ! $matches[0] ) {
					continue;
				}
				++$count;
				$words       += count( $matches[0] );
				$first        = strtolower( $matches[0][0] );
				$run          = $first === $last ? $run + 1 : 1;
				$repeated    += (int) ( 3 === $run );
				$last         = $first;
				$passive     += (int) preg_match( $profile['passive'], $sentence );
				$transitions += (int) preg_match( $transition, $sentence );
				$fillers     += (int) preg_match_all( $filler, $sentence );
				foreach ( $matches[0] as $word ) {
					$stem       = preg_replace( $profile['silent_end'], '', $word );
					$syllables += max( 1, preg_match_all( $profile['syllables'], $stem ) );
				}
			}
		}
		if ( ! $count ) {
			return array( Report::row( 'readability-prose', 'info', array(), 'readability' ) );
		}
		$average                        = $words / $count;
		list( $base, $length, $weight ) = $profile['flesch'];
		$ease                           = $base - $length * $average - $weight * $syllables / $words;
		$gap                            = max( array_map( array( self::class, 'words' ), $doc['sections'] ) );
		$checks                         = array(
			'flesch'                  => array( $ease < 60, number_format_i18n( $ease, 1 ) ),
			'sentence-length'         => array( $average > 20, number_format_i18n( $average, 1 ) ),
			'long-paragraphs'         => array( $long > 0, $long ),
			'passive-voice'           => array( $passive / $count > 0.1, $passive ),
			'transition-words'        => array( $count >= 3 && $transitions / $count < 0.2, $transitions ),
			'sentence-starts'         => array( $repeated > 0, $repeated ),
			'filler-words'            => array( $fillers > 0, $fillers ),
			'subheading-distribution' => array( $gap > 300, $gap ),
		);
		$rows                           = array();
		foreach ( $checks as $id => list( $warning, $value ) ) {
			$rows[] = Report::row(
				$id,
				$warning ? 'warning' : 'pass',
				array(
					'n'     => $value,
					'total' => $count,
				),
				'readability'
			);
		}
		return $rows;
	}
}
