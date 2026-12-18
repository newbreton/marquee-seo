<?php
/**
 * Turn rendered observations and post metadata into editor feedback.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Analysis;

use FlagshipSEO\UX\Copy;

/** A stable ID lets an editor ignore one check without losing its evidence. */
final class Report {
	/**
	 * Keep evidence and stable IDs separate from translated wording.
	 *
	 * @param string $id Check ID.
	 * @param string $severity Result.
	 * @param array  $facts Measurements.
	 * @param string $group Editor group.
	 * @param string $variant Optional finding variant.
	 */
	public static function row( string $id, string $severity, array $facts = array(), string $group = 'seo', string $variant = '' ): array {
		return self::describe(
			array(
				'id'       => $id,
				'severity' => $severity,
				'facts'    => $facts,
				'group'    => $group,
				'variant'  => $variant,
			)
		);
	}

	/**
	 * Reuse current copy for saved reports without inspecting page content.
	 *
	 * @param array $row New or legacy check.
	 */
	public static function describe( array $row ): array {
		$copy    = Copy::get( 'analysis.' . $row['id'] );
		$legacy  = ! isset( $row['facts'] );
		$variant = $row['variant'] ?? '';
		$pass    = 'pass' === $row['severity'] || 'passed' === $variant;
		$key     = $pass ? 'passed' : $variant;
		$values  = array();
		if ( '' === $key && 1 === ( $row['facts']['n'] ?? null ) && isset( $copy['single'] ) ) {
			$key = 'single';
		}
		foreach ( $row['facts'] ?? array() as $name => $value ) {
			$values[ '{' . $name . '}' ] = (string) $value;
		}
		$message = $copy[ $key ] ?? $copy['help'] ?? Copy::text( 'analysis.generic' );
		if ( $legacy ) {
			$message = $copy['label'] ?? Copy::text( 'analysis.generic' );
			if ( 'warning' === $row['severity'] ) {
				$message = $copy['summary'] ?? $message;
			} elseif ( $pass ) {
				$message .= ' ' . Copy::text( 'analysis.keep' );
			}
			if ( in_array( $row['id'], array( 'internal-links', 'external-links' ), true ) && preg_match( '/\d+/', $row['message'] ?? '', $match ) ) {
				$message = str_replace( '{n}', $match[0], $copy['help'] );
			}
		}
		$row['message'] = strtr( $message, $values );
		$row['why']     = $copy[ $key . 'why' ] ?? $copy['why'] ?? Copy::text( 'analysis.generic-why' );
		$row['hint']    = $pass ? Copy::text( 'analysis.keep' ) : ( $copy[ $variant . 'fix' ] ?? $copy['fix'] ?? Copy::text( 'analysis.generic-fix' ) );
		if ( $legacy && ! $pass && in_array( $row['id'], array( 'title-length', 'description-length', 'h1' ), true ) ) {
			$row['why']  = $copy['impact'] ?? $row['why'];
			$row['hint'] = Copy::text( 'analysis.legacy' );
		}
		return $row;
	}

	/**
	 * Compare whole phrases with flexible whitespace and slug separators.
	 *
	 * @param string $phrase Primary keyphrase.
	 * @param string $text Plain text.
	 */
	public static function occurrences( string $phrase, string $text ): int {
		$parts = preg_split( '/[\s_-]+/u', trim( $phrase ), -1, PREG_SPLIT_NO_EMPTY );
		if ( ! $parts ) {
			return 0;
		}
		$pattern = implode( '[\s_-]+', array_map( static fn( $word ) => preg_quote( $word, '/' ), $parts ) );
		return (int) preg_match_all( '/(?<![\p{L}\p{N}])' . $pattern . '(?![\p{L}\p{N}])/iu', $text );
	}

	/**
	 * Build a report from a single content snapshot.
	 *
	 * @param array $doc Rendered observations.
	 * @param array $meta Effective title, description and post context.
	 */
	public static function build( array $doc, array $meta ): array {
		$rows        = array();
		$title       = mb_strlen( $meta['title'], 'UTF-8' );
		$description = mb_strlen( $meta['description'], 'UTF-8' );
		foreach ( array(
			'title-length'       => array( $title, 30, 60 ),
			'description-length' => array( $description, 120, 160 ),
		) as $id => list( $size, $min, $max ) ) {
			$rows[] = self::row( $id, $size < $min || $size > $max ? 'warning' : 'pass', array( 'n' => $size ), 'seo', $size < $min ? 'short' : '' );
		}
		$previous  = 0;
		$h1        = 0;
		$skips     = 0;
		$questions = false;
		$subheads  = array();
		foreach ( $doc['headings'] as list( $level, $text ) ) {
			$h1       += (int) ( 1 === $level );
			$skips    += (int) ( $previous && $level > $previous + 1 );
			$previous  = $level;
			$questions = $questions || (bool) preg_match( '/[?？؟]\s*$/u', $text );
			if ( $level > 1 ) {
				$subheads[] = $text;
			}
		}
		$words  = Readability::words( $doc['text'] );
		$first  = $doc['paragraphs'][0] ?? '';
		$phrase = $meta['phrase'];
		if ( '' === $phrase ) {
			$rows[] = self::row( 'keyphrase', 'info' );
		} else {
			$locations = array(
				'title'       => array( $meta['title'] ),
				'description' => array( $meta['description'] ),
				'slug'        => array( rawurldecode( $meta['slug'] ) ),
				'intro'       => array( $first ),
				'subheading'  => $subheads,
				'alt'         => $doc['alts'],
			);
			foreach ( $locations as $id => $samples ) {
				$found = false;
				foreach ( $samples as $sample ) {
					if ( self::occurrences( $phrase, $sample ) ) {
						$found = true;
						break;
					}
				}
				$rows[] = self::row( 'keyphrase-' . $id, $found ? 'pass' : 'warning' );
			}
			$hits    = self::occurrences( $phrase, $doc['text'] );
			$density = 100 * $hits / max( 1, $words );
			$rows[]  = self::row(
				'keyphrase-density',
				$hits ? 'info' : 'warning',
				array(
					'n'     => $hits,
					'total' => $words,
					'rate'  => number_format_i18n( $density, 2 ),
				)
			);
			$rows[]  = self::row( 'keyphrase-stuffing', $hits >= 4 && $density > 3 ? 'warning' : 'pass' );
		}
		$rows[] = self::row( 'h1', 1 === $h1 ? 'pass' : 'warning', array( 'n' => $h1 ), 'seo', $h1 ? '' : 'short' );
		$rows[] = self::row( 'heading-levels', $skips ? 'warning' : 'pass', array( 'n' => $skips ) );
		$rows[] = self::row( 'image-alt', $doc['missing'] ? 'warning' : 'pass', array( 'n' => $doc['missing'] ) );
		$rows[] = self::row( 'internal-links', 'info', array( 'n' => $doc['internal'] ) );
		$rows[] = self::row( 'external-links', 'info', array( 'n' => $doc['external'] ) );
		$rows[] = self::row( 'mixed-content', $doc['mixed'] ? 'warning' : 'pass', array( 'n' => $doc['mixed'] ) );
		$rows[] = self::row( 'thin-content', $words < 300 ? 'warning' : 'pass', array( 'n' => $words ) );
		$width  = $meta['width'];
		$rows[] = self::row( 'featured-width', $width ? ( $width < 1200 ? 'warning' : 'pass' ) : 'info', array( 'n' => $width ), 'seo', $width ? '' : 'unknown' );
		foreach ( array( 'title', 'description' ) as $field ) {
			$empty  = '' === $meta[ $field ];
			$rows[] = self::row( 'duplicate-' . $field, $empty ? 'info' : ( $meta[ 'duplicate_' . $field ] ? 'warning' : 'pass' ), array(), 'seo', $empty ? 'unknown' : '' );
		}
		$lang  = strtolower( preg_split( '/[-_]/', $doc['language'] ? $doc['language'] : $meta['locale'] )[0] );
		$rows  = array_merge( $rows, Readability::checks( $doc, $lang ) );
		$intro = Readability::words( $first );
		$hints = array(
			'answer'    => $intro >= 5 && $intro <= 80 && ! preg_match( '/[?\x{ff1f}\x{061f}]\s*$/u', $first ) && ( ! $phrase || self::occurrences( $phrase, $first ) ),
			'questions' => $questions,
			'lists'     => $doc['list'],
			'author'    => $doc['author'],
			'dates'     => $doc['date'],
			'sources'   => $doc['sources'] || $doc['external'],
		);
		foreach ( $hints as $id => $found ) {
			$rows[] = self::row( 'structure-' . $id, 'hint', array(), 'structure', $found ? 'passed' : '' );
		}
		return $rows;
	}
}
