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
		add_action( 'template_redirect', array( self::class, 'record' ), -1 );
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
		global $wpdb;
		$key = self::key() . '_' . $bot;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- The unique option name makes first visits and increments atomic.
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, 1, 'no') ON DUPLICATE KEY UPDATE option_value = option_value + 1",
				$key
			)
		);
		wp_cache_delete( $key, 'options' );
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
			if ( '' !== $token && preg_match( '/(?<![a-z0-9_-])' . preg_quote( $token, '/' ) . '(?![a-z0-9_-])/i', $agent ) && strlen( $token ) > $length ) {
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
		return self::PREFIX . current_datetime()->modify( sprintf( '%+d days', -$offset ) )->format( 'Ymd' );
	}

	/**
	 * Sum counts over recent days, highest first.
	 *
	 * @param int $days Days to include.
	 * @return array<string, int> Bot totals.
	 */
	public static function counts( int $days = 7 ): array {
		global $wpdb;
		$totals = array();
		if ( $days < 1 ) {
			return $totals;
		}
		$first = self::key( min( $days, self::KEEP_DAYS ) - 1 );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Fetch the full date range in one indexed read on the admin dashboard.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name BETWEEN %s AND %s",
				$first,
				self::key() . '_zzzz'
			)
		);
		foreach ( $rows as $row ) {
			$suffix = substr( $row->option_name, strlen( self::PREFIX ) );
			if ( ! preg_match( '/^\d{8}(?:_([a-z0-9-]+))?$/D', $suffix, $match ) ) {
				continue;
			}
			// Older versions stored one array per day. Keep those counts until they expire.
			$counts = isset( $match[1] ) ? array( $match[1] => $row->option_value ) : get_option( $row->option_name );
			foreach ( (array) $counts as $bot => $count ) {
				if ( (int) $count > 0 && isset( Options::bots()[ $bot ] ) ) {
					$totals[ $bot ] = ( $totals[ $bot ] ?? 0 ) + (int) $count;
				}
			}
		}
		arsort( $totals );
		return $totals;
	}

	/** Delete days older than the retention window. */
	public static function prune(): void {
		global $wpdb;
		$cutoff = self::key( self::KEEP_DAYS - 1 );
		$prefix = self::PREFIX;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads only this plugin's dated count option names.
		$names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name < %s", $wpdb->esc_like( $prefix ) . '%', $cutoff ) );
		foreach ( (array) $names as $name ) {
			delete_option( (string) $name );
		}
	}
}
