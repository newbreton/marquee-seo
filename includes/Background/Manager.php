<?php
/**
 * Shared scheduling and exclusive batch execution.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Background;

/** Workers own one short database lease per site and queue. */
final class Manager {

	/**
	 * Schedule a single continuation, recording failures for Diagnostics.
	 *
	 * @param string $job Hook name.
	 * @param array  $args Worker arguments.
	 */
	public static function schedule( string $job, array $args = array() ): bool {
		if ( wp_next_scheduled( $job, $args ) ) {
			return true;
		}
		$result = wp_schedule_single_event( time(), $job, $args, true );
		if ( true !== $result && ! wp_next_scheduled( $job, $args ) ) {
			update_option( $job . '_error', time(), false );
			return false;
		}
		delete_option( $job . '_error' );
		return true;
	}

	/**
	 * Protect a bounded batch from concurrent requests and recover abandoned leases.
	 *
	 * @param string   $job Queue name.
	 * @param callable $work Batch handler.
	 */
	public static function run( string $job, callable $work ): void {
		self::exclusive(
			$job,
			static function () use ( $job, $work ) {
				$work();
				update_option( $job . '_last', time(), false );
				return true;
			}
		);
	}

	/**
	 * Serialize workers and admin state changes without counting edits as batches.
	 *
	 * @param string   $job Queue name.
	 * @param callable $work Operation returning success.
	 * @throws \Throwable Propagates worker failures after releasing the lock.
	 */
	public static function exclusive( string $job, callable $work ): bool {
		global $wpdb;
		static $active = array();
		$name          = hash( 'sha256', DB_NAME . ':' . $wpdb->options . ':' . $job );
		if ( isset( $active[ $name ] ) ) {
			return false;
		}
		$active[ $name ] = true;
		$sqlite          = defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE;
		$nested          = $sqlite && isset( $GLOBALS['@pdo'] ) && $GLOBALS['@pdo'] instanceof \PDO && $GLOBALS['@pdo']->inTransaction();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Hold a connection lock beyond the stale lease timeout. SQLite serializes writes through the lease transaction.
		try {
			if ( $sqlite && ! $nested ) {
				if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
					return false;
				}
			} elseif ( ! $sqlite && '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $name ) ) ) {
				return false;
			}
			try {
				$result = self::leased( $job, $work );
				return $sqlite && ! $nested ? false !== $wpdb->query( 'COMMIT' ) && $result : $result;
			} catch ( \Throwable $error ) {
				if ( $sqlite && ! $nested ) {
					$wpdb->query( 'ROLLBACK' );
				}
				throw $error;
			} finally {
				if ( ! $sqlite ) {
					$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $name ) );
				}
			}
		} finally {
			unset( $active[ $name ] );
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Retain compatibility with outstanding leases from older workers.
	 *
	 * @param string   $job Queue name.
	 * @param callable $work Protected callback.
	 */
	private static function leased( string $job, callable $work ): bool {
		global $wpdb;
		$key   = $job . '_lease';
		$lease = ( time() + 120 ) . ':' . wp_generate_uuid4();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Atomic ownership requires the unique option_name index and conditional release.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value < %s", $key, (string) time() ) );
		$won = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name,option_value,autoload) VALUES (%s,%s,'no')", $key, $lease ) );
		if ( 1 !== $won ) {
			return false;
		}
		try {
			return $work();
		} finally {
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", $key, $lease ) );
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Reload a manifest after a batch so another request's invalidation is visible.
	 *
	 * @param string $name Transient key.
	 */
	public static function manifest( string $name ): mixed {
		if ( wp_using_ext_object_cache() ) {
			return wp_cache_get( $name, 'transient', true );
		}
		wp_cache_delete( '_transient_' . $name, 'options' );
		wp_cache_delete( '_transient_timeout_' . $name, 'options' );
		return get_transient( $name );
	}

	/** Report each active queue without exposing post contents. */
	public static function report(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<h2>' . esc_html__( 'Background jobs', 'flagship-seo' ) . '</h2>';
		$jobs = array(
			'mrqseo_regenerate_descriptions' => __( 'Descriptions', 'flagship-seo' ),
			'mrqseo_check_sitemap_pages'     => __( 'XML sitemap', 'flagship-seo' ),
			'mrqseo_sitemap_build'           => __( 'HTML sitemap', 'flagship-seo' ),
		);
		foreach ( $jobs as $job => $label ) {
			$last = get_option( $job . '_last' );
			$when = wp_get_scheduled_event( $job, 'mrqseo_regenerate_descriptions' === $job ? array( get_option( 'mrqseo_description_progress' )['token'] ?? '' ) : array() );
			/* translators: 1: Queue name, 2: Last execution, 3: Next scheduled execution. */
			echo '<p>' . esc_html( sprintf( __( '%1$s. Last run %2$s. Next run %3$s.', 'flagship-seo' ), $label, $last ? wp_date( 'Y-m-d H:i:s', $last ) : __( 'never', 'flagship-seo' ), $when ? wp_date( 'Y-m-d H:i:s', $when->timestamp ) : __( 'none', 'flagship-seo' ) ) ) . '</p>';
			if ( get_option( $job . '_error' ) ) {
				echo '<p role="alert">' . esc_html__( 'Scheduling failed. Check WP-Cron and resume the job.', 'flagship-seo' ) . '</p>';
			}
		}
	}
}
