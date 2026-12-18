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
		$groups = array();
		foreach ( $bots as $id => $bot ) {
			// Allowed agents must inherit existing rules, including wildcard restrictions.
			if ( ! Options::allowed( $settings, $id ) ) {
				$groups[] = 'User-agent: ' . $bot['agent'] . "\nDisallow: /";
			}
		}
		return $groups ? Copy::text( 'ai-discovery.robots-comment' ) . "\n" . implode( "\n\n", $groups ) . "\n" : '';
	}

	/** Preview core rules plus contributions from other registered filters. */
	public static function base(): string {
		$base       = "User-agent: *\nDisallow: " . wp_parse_url( admin_url(), PHP_URL_PATH ) . "\nAllow: " . wp_parse_url( admin_url( 'admin-ajax.php' ), PHP_URL_PATH ) . "\n";
		$callback   = array( self::class, 'filter' );
		$registered = remove_filter( 'robots_txt', $callback, PHP_INT_MAX );
		try {
			return (string) apply_filters( 'robots_txt', $base, (bool) get_option( 'blog_public' ) );
		} finally {
			if ( $registered ) {
				add_filter( 'robots_txt', $callback, PHP_INT_MAX, 2 );
			}
		}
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
