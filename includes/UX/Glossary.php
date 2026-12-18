<?php
/**
 * Flagship SEO admin framework.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

/** Plain definitions with one disclosure per term on the current screen. */
final class Glossary {
	/**
	 * Terms already explained on this screen.
	 *
	 * @var array
	 */
	private static array $shown = array();
	private const MARKER        = '/\{\{([^{}]+)\}\}/u';

	/**
	 * Glossary as written in data/glossary.php.
	 *
	 * @var array|null
	 */
	private static ?array $definitions = null;

	/** Return the original terms and definitions for display. */
	public static function definitions(): array {
		return self::$definitions ??= require dirname( __DIR__, 2 ) . '/data/glossary.php';
	}

	/**
	 * Remove markers when interactive content cannot appear.
	 *
	 * @param string $text Plain copy.
	 */
	public static function plain( string $text ): string {
		return preg_replace( self::MARKER, '$1', $text ) ?? '';
	}

	/**
	 * Return escaped copy and keyboard-operated help.
	 *
	 * @param string $text Marked copy.
	 * @param bool   $buttons_only Place help outside a label.
	 */
	public static function render( string $text, bool $buttons_only = false ): string {
		$terms  = array_change_key_case( self::definitions() );
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen()?->id : '';
		$parts  = preg_split( self::MARKER, $text, -1, PREG_SPLIT_DELIM_CAPTURE );
		$html   = '';
		foreach ( $parts as $index => $part ) {
			if ( ! $buttons_only ) {
				$html .= esc_html( $part );
			}
			$key = strtolower( $part );
			if ( 0 === $index % 2 || ! isset( $terms[ $key ] ) || isset( self::$shown[ $screen ][ $key ] ) ) {
				continue;
			}
			self::$shown[ $screen ][ $key ] = true;
			$id                             = wp_unique_id( 'mrqseo-definition-' );
			$html                          .= ' <span class="mrqseo-definition"><button type="button" class="button-link" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '" aria-describedby="' . esc_attr( $id ) . '">' . esc_html( Copy::text( 'ui.what' ) ) . '<span class="screen-reader-text"> ' . esc_html( $part ) . '</span></button><span role="tooltip" id="' . esc_attr( $id ) . '" hidden>' . esc_html( $terms[ $key ] ) . '</span></span>';
		}
		return $html;
	}

	/** Allow only the glossary markup. */
	public static function tags(): array {
		return array(
			'span'   => array_fill_keys( array( 'class', 'id', 'role', 'hidden' ), true ),
			'button' => array_fill_keys( array( 'class', 'type', 'aria-expanded', 'aria-controls', 'aria-describedby' ), true ),
		);
	}
}
