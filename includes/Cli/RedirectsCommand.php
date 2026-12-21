<?php
/**
 * WP-CLI redirect export and import commands.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Cli;

use FlagshipSEO\Redirects\Rules;
use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;

/** Export or import redirect rules as CSV or JSON. */
final class RedirectsCommand {

	/**
	 * Export redirect rules to standard output or a file.
	 *
	 * ## OPTIONS
	 *
	 * [<file>] : Optional file path to write.
	 * [--format=<format>] : csv or json. Default inferred from the file name.
	 *
	 * @param array $args       Optional file path.
	 * @param array $assoc_args Named arguments.
	 */
	public function export( array $args, array $assoc_args ): void {
		Output::authorize();
		$path = isset( $args[0] ) && is_string( $args[0] ) ? $args[0] : '';
		if ( isset( $assoc_args['format'] ) && ! in_array( strtolower( (string) $assoc_args['format'] ), array( 'csv', 'json' ), true ) ) {
			Output::error( Copy::text( 'cli.format-choice' ) );
		}
		$format = Redirects::format( $assoc_args['format'] ?? '', $path );
		$rules  = Rules::normalize( Settings::site()->get()['redirects'] ?? array() );
		$output = Redirects::export( $rules, $format );
		if ( '' !== $path ) {
			if ( wp_is_stream( $path ) ) {
				Output::error( Copy::text( 'cli.local-file' ) );
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Explicit CLI export to a requested path.
			$written = file_put_contents( $path, $output );
			if ( strlen( $output ) !== $written ) {
				Output::error( Copy::text( 'cli.write-failed' ) );
				return;
			}
			Output::success( sprintf( Copy::text( 'cli.exported' ), count( $rules ), $path ) );
			return;
		}
		Output::line( rtrim( $output, "\n" ) );
	}

	/**
	 * Import redirect rules from a CSV or JSON file.
	 *
	 * ## OPTIONS
	 *
	 * <file> : File path to read.
	 * [--format=<format>] : csv or json. Default inferred from the file name.
	 * [--replace] : Replace all current redirects.
	 * [--yes] : Skip confirmation.
	 *
	 * @param array $args       File path.
	 * @param array $assoc_args Named arguments.
	 */
	public function import( array $args, array $assoc_args ): void {
		Output::authorize();
		$path = isset( $args[0] ) && is_string( $args[0] ) ? $args[0] : '';
		if ( '' === $path || wp_is_stream( $path ) || ! is_file( $path ) || ! is_readable( $path ) ) {
			Output::error( Copy::text( 'cli.read-file' ) );
			return;
		}
		if ( isset( $assoc_args['format'] ) && ! in_array( strtolower( (string) $assoc_args['format'] ), array( 'csv', 'json' ), true ) ) {
			Output::error( Copy::text( 'cli.format-choice' ) );
		}
		$format = Redirects::format( $assoc_args['format'] ?? '', $path );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read a CLI input file.
		$content = file_get_contents( $path );
		if ( ! is_string( $content ) ) {
			Output::error( Copy::text( 'cli.read-failed' ) );
			return;
		}
		if ( empty( $assoc_args['yes'] ) && ! Output::confirm( Copy::text( 'cli.import-redirect-confirm' ) ) ) {
			return;
		}
		$settings = Settings::site()->get();
		$current  = Rules::normalize( $settings['redirects'] ?? array() );
		$result   = Redirects::import( $content, $format, $current, ! empty( $assoc_args['replace'] ) );
		foreach ( $result['errors'] as $error ) {
			Output::warning( $error );
		}
		if ( ! $result['added'] && $result['errors'] ) {
			Output::error( Copy::text( 'cli.no-redirects' ) );
		}
		Settings::site()->restore( array( 'redirects' => $result['rules'] ) );
		if ( Settings::site()->get()['redirects'] !== $result['rules'] ) {
			Output::error( Copy::text( 'cli.save-redirects' ) );
		}
		Output::success( sprintf( Copy::text( 'cli.import-redirects-done' ), $result['added'], $result['skipped'] ) );
	}
}
