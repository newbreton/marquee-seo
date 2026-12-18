<?php
/**
 * AI rules for the virtual robots file.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Ai;

use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;

/** Build and append AI user-agent groups. */
final class Robots {

	/** Whether a real robots file would hide the virtual one. */
	public static function physical(): bool {
		return defined( 'ABSPATH' ) && file_exists( ABSPATH . 'robots.txt' );
	}

	/**
	 * Build the AI section for the current choices.
	 *
	 * @param array $settings Normalized AI settings.
	 */
	public static function section( array $settings ): string {
		$bots = Options::bots();
		if ( ! $bots ) {
			return '';
		}
		$output = Copy::text( 'ai-discovery.robots-comment' ) . "\n";
		foreach ( $bots as $id => $bot ) {
			$rule    = Options::allowed( $settings, $id ) ? 'Allow: /' : 'Disallow: /';
			$output .= 'User-agent: ' . $bot['agent'] . "\n" . $rule . "\n\n";
		}
		return rtrim( $output, "\n" ) . "\n";
	}

	/**
	 * Append the AI section to WordPress's virtual robots output.
	 *
	 * @param string $output Current file text.
	 * @param bool   $is_public Whether the site is public.
	 */
	public static function filter( string $output, bool $is_public = true ): string {
		if ( ! $is_public ) {
			return $output;
		}
		$settings = Settings::site()->get()['ai-discovery'] ?? array();
		$section  = self::section( is_array( $settings ) ? $settings : array() );
		if ( '' === $section ) {
			return $output;
		}
		return rtrim( $output ) . ( '' === trim( $output ) ? '' : "\n\n" ) . $section;
	}
}
