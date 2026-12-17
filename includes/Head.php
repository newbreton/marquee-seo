<?php
/**
 * Coordinate metadata output at the end of wp_head.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO;

/** One shared inspection pass, even when only one module is enabled. */
final class Head {
	/**
	 * Owned output buffer level.
	 *
	 * @var int|null
	 */
	private static ?int $level = null;

	/**
	 * Already flushed head fragments.
	 *
	 * @var string
	 */
	private static string $flushed = '';

	/**
	 * Subscribe a module to the inspected head.
	 *
	 * @param callable $callback Renderer accepting the detected tag map.
	 */
	public static function register( callable $callback ): void {
		add_action( 'wp_head', array( self::class, 'start' ), PHP_INT_MIN );
		add_action( 'wp_head', array( self::class, 'finish' ), PHP_INT_MAX );
		add_action( 'mrqseo_render_head', $callback );
	}

	/** Observe the first head only. */
	public static function start(): void {
		if ( 1 === did_action( 'wp_head' ) && null === self::$level && ob_start( array( self::class, 'preserve' ) ) ) {
			self::$level = ob_get_level();
			remove_action( 'wp_head', array( self::class, 'finish' ), PHP_INT_MAX );
			add_action( 'wp_head', array( self::class, 'finish' ), PHP_INT_MAX );
		}
	}

	/**
	 * Preserve original markup.
	 *
	 * @param string $markup Existing output.
	 * @param int    $phase Buffer operation.
	 */
	public static function preserve( string $markup, int $phase ): string {
		if ( $phase & PHP_OUTPUT_HANDLER_FLUSH && ! ( $phase & PHP_OUTPUT_HANDLER_CLEAN ) ) {
			self::$flushed .= $markup;
		}
		return $markup;
	}

	/** Leave third-party buffers alone and emit only missing metadata. */
	public static function finish(): void {
		if ( ob_get_level() !== self::$level || self::class . '::preserve' !== ( ob_get_status()['name'] ?? '' ) ) {
			return;
		}
		$markup      = ob_get_contents();
		self::$level = null;
		ob_end_flush();
		if ( is_string( $markup ) ) {
			do_action( 'mrqseo_render_head', Html::head_tags( self::$flushed . $markup ) );
		}
	}
}
