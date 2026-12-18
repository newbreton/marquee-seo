<?php
/**
 * Optional structured data from Questions and Key Facts blocks.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Blocks;

use FlagshipSEO\Settings;

/** Encode FAQPage and ItemList only when the advanced option is on. */
final class Schema {

	/** Whether the advanced option is enabled on this site. */
	public static function enabled(): bool {
		return ! empty( Settings::site()->get()['blocks']['schema'] );
	}

	/**
	 * Build a FAQPage script for complete question and answer pairs.
	 *
	 * @param array $items Rows with question and answer keys.
	 */
	public static function faq( array $items ): string {
		if ( ! self::enabled() ) {
			return '';
		}

		$entities = array();

		foreach ( $items as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['question'], $item['answer'] ) || ! is_string( $item['question'] ) || ! is_string( $item['answer'] ) ) {
				continue;
			}

			$question = trim( $item['question'] );
			$answer   = trim( $item['answer'] );

			if ( '' === $question || '' === $answer ) {
				continue;
			}

			$entities[] = array(
				'@type'          => 'Question',
				'name'           => $question,
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $answer,
				),
			);
		}

		if ( ! $entities ) {
			return '';
		}

		return self::encode(
			array(
				'@context'   => 'https://schema.org',
				'@type'      => 'FAQPage',
				'mainEntity' => $entities,
			)
		);
	}

	/**
	 * Build an ItemList script for the Key Facts block.
	 *
	 * @param array $facts Fact texts.
	 */
	public static function facts( array $facts ): string {
		if ( ! self::enabled() ) {
			return '';
		}

		$elements = array();
		$position = 0;

		foreach ( $facts as $fact ) {
			if ( ! is_string( $fact ) ) {
				continue;
			}

			$trimmed = trim( $fact );

			if ( '' === $trimmed ) {
				continue;
			}

			++$position;
			$elements[] = array(
				'@type'    => 'ListItem',
				'position' => $position,
				'name'     => $trimmed,
			);
		}

		if ( ! $elements ) {
			return '';
		}

		return self::encode(
			array(
				'@context'        => 'https://schema.org',
				'@type'           => 'ItemList',
				'itemListElement' => $elements,
			)
		);
	}

	/**
	 * Encode user text safely for a script element.
	 *
	 * @param array $data Structured data.
	 */
	private static function encode( array $data ): string {
		return '<script type="application/ld+json">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>';
	}
}
