<?php
/**
 * WP-CLI redirect export and import commands.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Cli;

use FlagshipSEO\Redirects\Rules;
use FlagshipSEO\Settings;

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
		$path   = isset( $args[0] ) && is_string( $args[0] ) ? $args[0] : '';
		$format = Redirects::format( $assoc_args['format'] ?? '', $path );
		$rules  = Rules::normalize( Settings::site()->get()['redirects'] ?? array() );
		$output = Redirects::export( $rules, $format );
		if ( '' !== $path ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Explicit CLI export to a requested path.
			$written = file_put_contents( $path, $output );
			if ( false === $written ) {
				Output::error( 'Could not write the redirect file.' );
				return;
			}
			Output::success( sprintf( 'Exported %d redirects to %s.', count( $rules ), $path ) );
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
		$path = isset( $args[0] ) && is_string( $args[0] ) ? $args[0] : '';
		if ( '' === $path || ! is_readable( $path ) ) {
			Output::error( 'Provide a readable redirect file.' );
			return;
		}
		$format = Redirects::format( $assoc_args['format'] ?? '', $path );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read a CLI input file.
		$content = file_get_contents( $path );
		if ( ! is_string( $content ) ) {
			Output::error( 'Could not read the redirect file.' );
			return;
		}
		if ( empty( $assoc_args['yes'] ) && ! Output::confirm( 'Import redirects from this file?' ) ) {
			return;
		}
		$settings = Settings::site()->get();
		$current  = Rules::normalize( $settings['redirects'] ?? array() );
		$result   = Redirects::import( $content, $format, $current, ! empty( $assoc_args['replace'] ) );
		foreach ( $result['errors'] as $error ) {
			Output::warning( $error );
		}
		$settings['redirects'] = $result['rules'];
		update_option( Settings::OPTION, $settings );
		Output::success( sprintf( 'Imported %d redirects and skipped %d.', $result['added'], $result['skipped'] ) );
	}
}
