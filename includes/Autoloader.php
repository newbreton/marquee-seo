<?php
/**
 * Runtime class loading.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO;

/** Maps the FlagshipSEO namespace to includes/. */
final class Autoloader {

	/** Register the autoloader with PHP. */
	public static function register(): void {
		spl_autoload_register( array( self::class, 'load' ) );
	}

	/**
	 * Load a class or interface in the plugin namespace.
	 *
	 * @param string $class_name Fully qualified name requested by PHP.
	 */
	public static function load( string $class_name ): void {
		$prefix = __NAMESPACE__ . '\\';
		if ( ! str_starts_with( $class_name, $prefix ) ) {
			return;
		}

		$relative = substr( $class_name, strlen( $prefix ) );
		if ( ! preg_match( '/\A[A-Za-z_][A-Za-z0-9_\\\\]*\z/', $relative ) ) {
			return;
		}

		$file = __DIR__ . '/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
