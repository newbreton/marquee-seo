<?php
/**
 * Dynamic WP-CLI output helpers.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Cli;

use FlagshipSEO\UX\Copy;

/** Call WP-CLI methods only when the class exists and keep static analysis clean. */
final class Output {

	/**
	 * Call one WP-CLI static method.
	 *
	 * @param string $method Method name.
	 * @param mixed  ...$args Arguments.
	 * @return mixed Result or null outside WP-CLI.
	 */
	private static function call( string $method, mixed ...$args ): mixed {
		$handler = 'WP_CLI';
		if ( ! class_exists( $handler ) || ! is_callable( array( $handler, $method ) ) ) {
			return null;
		}
		return call_user_func_array( array( $handler, $method ), $args );
	}

	/** Enforce an explicit --user without changing the default CLI operator. */
	public static function authorize(): void {
		if ( get_current_user_id() && ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			self::error( Copy::text( 'cli.denied' ) );
		}
	}

	/**
	 * Register one WP-CLI command group.
	 *
	 * @param string $name    Command name.
	 * @param string $handler Handler class.
	 */
	public static function command( string $name, string $handler ): void {
		self::call( 'add_command', $name, $handler );
	}

	/**
	 * Print one line.
	 *
	 * @param string $message Text.
	 */
	public static function line( string $message ): void {
		self::call( 'line', $message );
	}

	/**
	 * Print a success message.
	 *
	 * @param string $message Text.
	 */
	public static function success( string $message ): void {
		self::call( 'success', $message );
	}

	/**
	 * Print a warning.
	 *
	 * @param string $message Text.
	 */
	public static function warning( string $message ): void {
		self::call( 'warning', $message );
	}

	/**
	 * Stop with an error message.
	 *
	 * @param string $message Text.
	 * @throws \RuntimeException When WP-CLI does not exit the request.
	 */
	public static function error( string $message ): never {
		self::call( 'error', $message );
		// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Plain CLI fallback message.
		throw new \RuntimeException( $message );
	}

	/**
	 * Ask a yes or no question.
	 *
	 * @param string $question Text.
	 */
	public static function confirm( string $question ): bool {
		// WP-CLI exits on refusal and returns void on acceptance.
		return false !== self::call( 'confirm', $question );
	}
}
