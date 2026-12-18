<?php
/**
 * Daily AI bot visit counts.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Ai;

/** Count matching user agents per day without storing addresses, then prune old days. */
final class Log {

	/** Option name prefix for one day's counts. */
	public const PREFIX = 'mrqseo_bot_day_';

	/** Daily prune hook. */
	public const PRUNE_JOB = 'mrqseo_bot_prune';

	/** Days of counts to keep. */
	public const KEEP_DAYS = 90;

	/** Register request counting and the prune schedule. */
	public static function register(): void {
		add_action( 'template_redirect', array( self::class, 'record' ), 20 );
		add_action( self::PRUNE_JOB, array( self::class, 'prune' ) );
		add_action( 'init', array( self::class, 'schedule' ) );
	}

	/** Schedule the daily prune event when missing. */
	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::PRUNE_JOB ) ) {
			wp_schedule_event( time() + 3600, 'daily', self::PRUNE_JOB );
		}
	}

	/** Count one front-end visit by a known bot; skip staff and signed-in users. */
	public static function record(): void {
		if ( ( function_exists( 'is_admin' ) && is_admin() )
			|| ( function_exists( 'is_user_logged_in' ) && is_user_logged_in() )
			|| ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() )
			|| ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) && is_string( $_SERVER['HTTP_USER_AGENT'] ) ? substr( trim( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) ), 0, 500 ) : '';
		$bot   = self::match( $agent );
		if ( '' === $bot ) {
			return;
		}
		$key            = self::key( 0 );
		$counts         = get_option( $key, array() );
		$counts         = is_array( $counts ) ? $counts : array();
		$counts[ $bot ] = (int) ( $counts[ $bot ] ?? 0 ) + 1;
		update_option( $key, $counts, false );
	}

	/**
	 * Find the longest matching bot token in a user-agent string.
	 *
	 * @param string $agent User-agent text.
	 */
	public static function match( string $agent ): string {
		if ( '' === trim( $agent ) ) {
			return '';
		}
		$best   = '';
		$length = 0;
		foreach ( Options::bots() as $id => $bot ) {
			$token = $bot['agent'];
			if ( '' !== $token && false !== stripos( $agent, $token ) && strlen( $token ) > $length ) {
				$best   = (string) $id;
				$length = strlen( $token );
			}
		}
		return $best;
	}

	/**
	 * Option key for a day offset.
	 *
	 * @param int $offset Days ago.
	 */
	public static function key( int $offset = 0 ): string {
		$day = defined( 'DAY_IN_SECONDS' ) ? DAY_IN_SECONDS : 86400;
		return self::PREFIX . wp_date( 'Ymd', time() - ( $offset * $day ) );
	}

	/**
	 * Sum counts over recent days, highest first.
	 *
	 * @param int $days Days to include.
	 * @return array<string, int> Bot totals.
	 */
	public static function counts( int $days = 7 ): array {
		$totals = array();
		for ( $offset = 0; $offset < $days; $offset++ ) {
			$counts = get_option( self::key( $offset ), array() );
			if ( ! is_array( $counts ) ) {
				continue;
			}
			foreach ( $counts as $bot => $count ) {
				$count = (int) $count;
				if ( $count > 0 ) {
					$totals[ (string) $bot ] = (int) ( $totals[ (string) $bot ] ?? 0 ) + $count;
				}
			}
		}
		arsort( $totals );
		return $totals;
	}

	/** Delete days older than the retention window. */
	public static function prune(): void {
		global $wpdb;
		$day    = defined( 'DAY_IN_SECONDS' ) ? DAY_IN_SECONDS : 86400;
		$cutoff = wp_date( 'Ymd', time() - ( self::KEEP_DAYS * $day ) );
		$prefix = self::PREFIX;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads only this plugin's dated count option names.
		$names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name < %s", $wpdb->esc_like( $prefix ) . '%', $prefix . $cutoff ) );
		foreach ( (array) $names as $name ) {
			delete_option( (string) $name );
		}
	}
}
