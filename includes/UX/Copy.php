<?php
/**
 * Flagship SEO admin framework.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

/** Load each module's translated copy on demand. */
final class Copy {
	/**
	 * Loaded dictionaries.
	 *
	 * @var array
	 */
	private static array $files = array();

	/**
	 * Look up a qualified setting or message ID.
	 *
	 * @param string $id Module and entry separated by a dot.
	 */
	public static function get( string $id ): array {
		$module = explode( '.', $id, 2 )[0];
		if ( ! preg_match( '/^[a-z0-9-]+$/D', $module ) ) {
			return array();
		}
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : '';
		if ( ! isset( self::$files[ $locale ][ $module ] ) ) {
			$file                              = dirname( __DIR__, 2 ) . '/data/copy/' . $module . '.php';
			self::$files[ $locale ][ $module ] = is_readable( $file ) ? require $file : array();
		}
		return self::$files[ $locale ][ $module ][ $id ] ?? array();
	}

	/**
	 * Plain label for a menu, link or button. Escape at the output context.
	 *
	 * @param string $id Qualified copy ID.
	 */
	public static function text( string $id ): string {
		return Glossary::plain( self::get( $id )['label'] ?? '' );
	}
}
