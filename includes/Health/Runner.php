<?php
/**
 * Scheduled local diagnostics and bounded aggregation of saved reports.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Health;

use FlagshipSEO\UX\Copy;

use FlagshipSEO\Analysis\Worker;
use FlagshipSEO\Background\Manager;
use FlagshipSEO\Settings;

/** Publish one consistent snapshot after the last content batch. */
final class Runner {
	public const WEEKLY = 'mrqseo_health_weekly';
	public const JOB    = 'mrqseo_health_scan';
	public const STATE  = 'mrqseo_health_progress';
	public const REPORT = 'mrqseo_health_report';
	private const SIZE  = 25;

	/**
	 * Connect to the shared preferences.
	 *
	 * @param Settings $settings Site configuration.
	 */
	public function __construct( private Settings $settings ) {}

	/** Start the weekly clock and recover unfinished jobs on admin visits. */
	public static function schedule(): void {
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			return;
		}
		if ( ! wp_next_scheduled( self::WEEKLY ) ) {
			wp_schedule_event( time() + WEEK_IN_SECONDS, 'weekly', self::WEEKLY );
		}
		if ( ( ! get_option( self::REPORT ) || get_option( self::STATE ) ) && ! self::running() ) {
			Manager::schedule( self::JOB );
		}
	}

	/**
	 * The manager's lease uses direct SQL, so check it outside the option cache.
	 */
	public static function running(): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Admin-only inspection of the manager's active lease.
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name=%s", self::JOB . '_lease' ) ) > time();
	}

	/** Keep completed reports when deactivated or disabled. */
	public static function stop(): void {
		wp_unschedule_hook( self::WEEKLY );
		wp_unschedule_hook( self::JOB );
		delete_option( self::STATE );
	}

	/** Weekly runs alone are eligible for the optional digest. */
	public function weekly(): void {
		$this->run( true );
	}

	/**
	 * Process a small batch, continuing on another cron tick when necessary.
	 *
	 * @param bool $weekly Whether this was invoked by the weekly schedule.
	 */
	public function run( bool $weekly = false ): void {
		if ( ! wp_doing_cron() || empty( $this->settings->get()['modules']['health'] ) ) {
			return;
		}
		Manager::run(
			self::JOB,
			function () use ( $weekly ) {
				$state = get_option( self::STATE );
				if ( ! $state ) {
					$state                      = array(
						'checks'      => Checks::local(),
						'cursor'      => 0,
						'digest'      => false,
						'analyzed'    => 0,
						'unavailable' => 0,
						'issues'      => array(),
						'affected'    => 0,
					);
					$state['checks']['sitemap'] = Checks::sitemap();
					$state['checks']           += Checks::homepage();
					$state['checks']['robots']  = Checks::robots();
				}
				if ( $weekly ) {
					$state['digest'] = $this->settings->get()['health']['digest'];
				}
				if ( self::aggregate( $state ) ) {
					update_option( self::STATE, $state, false );
					Manager::schedule( self::JOB );
					return;
				}
				// The wizard can change site identity while content batches are running.
				$state['checks'] = Checks::local() + $state['checks'];
				$state['time']   = time();
				$state['score']  = self::score( $state['checks'] );
				uasort( $state['issues'], static fn( $a, $b ) => $b['count'] <=> $a['count'] );
				update_option( self::REPORT, $state, false );
				\FlagshipSEO\UX\Activity::log( 'health', \FlagshipSEO\UX\Copy::text( 'health.scan' ) );
				delete_option( self::STATE );
				if ( $state['digest'] && $this->settings->get()['health']['digest'] ) {
					self::digest( $state );
				}
			}
		);
	}

	/**
	 * Count each non-ignored warning once per public post.
	 *
	 * @param array $state In-progress summary.
	 */
	private static function aggregate( array &$state ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Keyset scan of saved snapshots in cron. No content extraction.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT p.ID FROM {$wpdb->posts} p WHERE p.ID > %d AND p.post_status='publish' AND p.post_password='' AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id=p.ID AND m.meta_key=%s) ORDER BY p.ID LIMIT %d", $state['cursor'], Worker::RESULT, self::SIZE ) );
		foreach ( $ids as $id ) {
			$id              = (int) $id;
			$state['cursor'] = $id;
			if ( ! is_post_publicly_viewable( $id ) || get_post_meta( $id, Worker::PENDING, true ) ) {
				continue;
			}
			$report = get_post_meta( $id, Worker::RESULT, true );
			if ( empty( $report['checks'] ) ) {
				++$state['unavailable'];
				continue;
			}
			++$state['analyzed'];
			$ignored = (array) get_post_meta( $id, Worker::IGNORED, true );
			$seen    = array();
			foreach ( $report['checks'] as $row ) {
				$key = $row['id'];
				if ( 'warning' !== $row['severity'] || isset( $seen[ $key ] ) || in_array( $key, $ignored, true ) ) {
					continue;
				}
				$seen[ $key ]              = true;
				$state['issues'][ $key ] ??= array(
					'count'    => 0,
					'hint'     => $row['hint'],
					'examples' => array(),
				);
				++$state['issues'][ $key ]['count'];
				if ( count( $state['issues'][ $key ]['examples'] ) < 3 ) {
					$state['issues'][ $key ]['examples'][] = $id;
				}
			}
			if ( $seen ) {
				++$state['affected'];
			}
		}
		return self::SIZE === count( $ids );
	}

	/**
	 * Equal-weight technical checks. Unverified checks earn no points.
	 *
	 * @param array $checks Technical results.
	 */
	public static function score( array $checks ): int {
		$passed = array_filter( $checks, static fn( $check ) => 'pass' === $check['severity'] );
		return (int) round( 100 * count( $passed ) / max( 1, count( $checks ) ) );
	}

	/**
	 * Deliver one plain-text summary to the configured site administrator.
	 *
	 * @param array $state Completed snapshot.
	 */
	private static function digest( array $state ): void {
		$address = sanitize_email( get_option( 'admin_email' ) );
		if ( ! is_email( $address ) ) {
			return;
		}
		$tasks = Dashboard::tasks();
		$lines = array(
			home_url( '/' ),
			/* translators: %d: technical health score. */
			sprintf( Copy::text( 'health.score-mail' ), $state['score'] ),
		);
		foreach ( $state['checks'] as $key => $check ) {
			if ( 'pass' !== $check['severity'] ) {
				$lines[] = '- ' . implode( ' ', Dashboard::explain( $key, $check['severity'] ) ) . ' ' . $tasks[ $key ][1];
			}
		}
		/* translators: 1: posts with warnings, 2: analyzed posts. */
		$lines[] = sprintf( Copy::text( 'health.mail-count' ), $state['affected'], $state['analyzed'] );
		$lines[] = Dashboard::url();
		if ( wp_mail( $address, Copy::text( 'health.subject' ), implode( "\n", $lines ) ) ) {
			\FlagshipSEO\UX\Activity::log( 'health', \FlagshipSEO\UX\Copy::text( 'health.mail' ) );
		}
	}
}
