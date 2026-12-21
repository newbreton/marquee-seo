<?php
/**
 * WP-CLI commands for health, analysis, migration and redirects.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Cli;

use FlagshipSEO\Analysis\Worker;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\Health\Checks;
use FlagshipSEO\Health\Runner;
use FlagshipSEO\Migration\Importer;
use FlagshipSEO\Migration\Sources;
use FlagshipSEO\Settings;

/** Registered only when WP-CLI is present. */
final class Commands {

	/** Register the flagship-seo command groups. */
	public static function register(): void {
		if ( ! class_exists( '\WP_CLI' ) ) {
			return;
		}
		Output::command( 'flagship-seo', self::class );
		Output::command( 'flagship-seo redirects', RedirectsCommand::class );
	}

	/**
	 * Run local health checks and print each result.
	 *
	 * ## EXAMPLES
	 *
	 *     wp flagship-seo health
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Named arguments.
	 */
	public function health( array $args, array $assoc_args ): void {
		Output::authorize();
		unset( $args, $assoc_args );
		$checks            = Checks::local();
		$checks['sitemap'] = Checks::sitemap();
		$checks           += Checks::homepage();
		$checks['robots']  = Checks::robots();
		foreach ( $checks as $id => $check ) {
			Output::line( sprintf( '%-12s %-10s %s', (string) $id, (string) ( $check['severity'] ?? 'warning' ), (string) ( $check['detail'] ?? '' ) ) );
		}
		Output::line( sprintf( Copy::text( 'cli.score' ), Runner::score( $checks ) ) );
		Output::success( Copy::text( 'cli.health-complete' ) );
	}

	/**
	 * Analyze one or more posts now.
	 *
	 * ## OPTIONS
	 *
	 * [<id>...] : Post IDs to analyze.
	 * [--all] : Analyze recent published public posts.
	 * [--limit=<number>] : Maximum posts for --all. Default 50.
	 *
	 * @param array $args       Post IDs.
	 * @param array $assoc_args Named arguments.
	 */
	public function analyze( array $args, array $assoc_args ): void {
		Output::authorize();
		$settings = Settings::site()->get();
		if ( empty( $settings['modules']['analysis'] ) || false === has_action( Worker::JOB ) ) {
			Output::error( Copy::text( 'cli.analysis-off' ) );
			return;
		}
		if ( $args && ! empty( $assoc_args['all'] ) ) {
			Output::error( Copy::text( 'cli.analysis-choice' ) );
		}
		$ids = array();
		foreach ( $args as $arg ) {
			$id = filter_var( $arg, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
			if ( false === $id ) {
				Output::error( Copy::text( 'cli.analysis-id' ) );
			}
			$ids[ $id ] = $id;
		}
		if ( ! $ids && ! empty( $assoc_args['all'] ) ) {
			$limit = isset( $assoc_args['limit'] ) ? max( 1, min( 500, absint( $assoc_args['limit'] ) ) ) : 50;
			$ids   = array_map(
				'intval',
				get_posts(
					array(
						'post_type'              => array_values( get_post_types( array( 'public' => true ) ) ),
						'post_status'            => 'publish',
						'has_password'           => false,
						'posts_per_page'         => $limit,
						'fields'                 => 'ids',
						'orderby'                => 'ID',
						'order'                  => 'DESC',
						'update_post_term_cache' => false,
					)
				)
			);
		}
		if ( ! $ids ) {
			Output::error( Copy::text( 'cli.analysis-usage' ) );
			return;
		}
		$previous = get_current_user_id();
		$admin    = $previous ? 0 : self::administrator_id();
		if ( $admin ) {
			wp_set_current_user( $admin );
		}
		$analyzed = 0;
		add_filter( 'wp_doing_cron', '__return_true' );
		try {
			foreach ( $ids as $id ) {
				if ( ! get_post( $id ) || ! current_user_can( 'edit_post', $id ) ) {
					Output::warning( sprintf( Copy::text( 'cli.analysis-skip-missing' ), $id ) );
					continue;
				}
				if ( ! Worker::queue( $id ) ) {
					Output::warning( sprintf( Copy::text( 'cli.analysis-skip-queue' ), $id ) );
					continue;
				}
				// Consume this event before work so a concurrent save can schedule its own.
				wp_clear_scheduled_hook( Worker::JOB, array( $id ) );
				$started = time();
				do_action( Worker::JOB, $id );
				$report = get_post_meta( $id, Worker::RESULT, true );
				if ( get_post_meta( $id, Worker::PENDING, true ) || ! is_array( $report ) || ( $report['time'] ?? 0 ) < $started ) {
					Output::warning( sprintf( Copy::text( 'cli.analysis-skip-failed' ), $id ) );
					continue;
				}
				++$analyzed;
			}
		} finally {
			remove_filter( 'wp_doing_cron', '__return_true' );
			wp_set_current_user( $previous );
		}
		if ( ! $analyzed ) {
			Output::error( Copy::text( 'cli.analysis-none' ) );
		}
		Output::success( sprintf( Copy::text( 'cli.analysis-done' ), $analyzed ) );
	}

	/**
	 * List data that can be imported from other SEO plugins.
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Named arguments.
	 */
	public function scan( array $args, array $assoc_args ): void {
		Output::authorize();
		unset( $args, $assoc_args );
		$sources = Sources::all();
		if ( ! $sources ) {
			Output::line( Copy::text( 'cli.no-sources' ) );
			return;
		}
		foreach ( $sources as $id => $definition ) {
			$active = Sources::is_active( (string) $id );
			$count  = $active ? Sources::count_posts( (string) $id ) : 0;
			Output::line( sprintf( Copy::text( 'cli.scan-line' ), $active ? Copy::text( 'cli.active' ) : Copy::text( 'cli.absent' ), (string) $id, (string) ( $definition['label'] ?? $id ), $count ) );
		}
		Output::success( Copy::text( 'cli.scan-complete' ) );
	}

	/**
	 * Import data from another SEO plugin now.
	 *
	 * ## OPTIONS
	 *
	 * <source> : Source ID from scan.
	 * [--replace] : Replace matching manual values.
	 * [--yes] : Skip confirmation.
	 *
	 * @param array $args       Source ID.
	 * @param array $assoc_args Named arguments.
	 */
	public function import( array $args, array $assoc_args ): void {
		Output::authorize();
		if ( empty( Settings::site()->get()['modules']['migration'] ) ) {
			Output::error( Copy::text( 'cli.migration-off' ) );
		}
		$source = 1 === count( $args ) && is_string( $args[0] ) ? $args[0] : '';
		if ( '' === $source || ! Sources::is_active( $source ) ) {
			Output::error( Copy::text( 'cli.import-source' ) );
			return;
		}
		if ( empty( $assoc_args['yes'] ) && ! Output::confirm( sprintf( Copy::text( 'cli.import-confirm' ), $source ) ) ) {
			return;
		}
		$previous = get_current_user_id();
		$admin    = $previous ? 0 : self::administrator_id();
		if ( $admin ) {
			wp_set_current_user( $admin );
		}
		add_filter( 'wp_doing_cron', '__return_true' );
		try {
			$token = Importer::start( $source, ! empty( $assoc_args['replace'] ) );
			if ( false === $token ) {
				Output::error( Copy::text( 'cli.import-start' ) );
				return;
			}
			$state = Importer::state();
			do {
				$before = $state;
				Importer::run( $token );
				$state = Importer::state();
			} while ( $state !== $before && ( $state['token'] ?? '' ) === $token && empty( $state['complete'] ) && empty( $state['failed'] ) );
			if ( ( $state['token'] ?? '' ) !== $token || empty( $state['complete'] ) || ! empty( $state['failed'] ) ) {
				Output::error( Copy::text( 'cli.import-unfinished' ) );
				return;
			}
			wp_clear_scheduled_hook( Importer::JOB, array( $token ) );
			$counts = is_array( $state['counts'] ?? null ) ? $state['counts'] : array();
			Output::success( sprintf( Copy::text( 'cli.import-done' ), (int) ( $counts['values'] ?? 0 ), (int) ( $counts['redirects'] ?? 0 ) ) );
		} finally {
			remove_filter( 'wp_doing_cron', '__return_true' );
			wp_set_current_user( $previous );
		}
	}

	/** First administrator account for actor-based background work. */
	private static function administrator_id(): int {
		$users = get_users(
			array(
				'role'   => 'administrator',
				'number' => 1,
				'fields' => 'ID',
			)
		);
		return (int) ( $users[0] ?? 0 );
	}
}
