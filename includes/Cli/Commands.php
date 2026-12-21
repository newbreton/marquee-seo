<?php
/**
 * WP-CLI commands for health, analysis, migration and redirects.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Cli;

use FlagshipSEO\Analysis\Worker;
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
		unset( $args, $assoc_args );
		$checks            = Checks::local();
		$checks['sitemap'] = Checks::sitemap();
		$checks           += Checks::homepage();
		$checks['robots']  = Checks::robots();
		foreach ( $checks as $id => $check ) {
			Output::line( sprintf( '%-12s %-10s %s', (string) $id, (string) ( $check['severity'] ?? 'warning' ), (string) ( $check['detail'] ?? '' ) ) );
		}
		Output::line( sprintf( 'Score: %d', Runner::score( $checks ) ) );
		Output::success( 'Health checks complete.' );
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
		$settings = Settings::site()->get();
		if ( empty( $settings['modules']['analysis'] ) || false === has_action( Worker::JOB ) ) {
			Output::error( 'The content analysis module is off.' );
			return;
		}
		$ids = array_values( array_filter( array_map( 'absint', $args ) ) );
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
						'order'                  => 'ASC',
						'update_post_term_cache' => false,
					)
				)
			);
		}
		if ( ! $ids ) {
			Output::error( 'Provide post IDs or use --all.' );
			return;
		}
		$previous = get_current_user_id();
		$admin    = self::administrator_id();
		if ( $admin ) {
			wp_set_current_user( $admin );
		}
		$analyzed = 0;
		add_filter( 'wp_doing_cron', '__return_true' );
		try {
			foreach ( $ids as $id ) {
				if ( ! get_post( $id ) ) {
					Output::warning( 'Skipped missing post ' . $id );
					continue;
				}
				if ( ! Worker::queue( $id ) ) {
					Output::warning( 'Skipped post ' . $id );
					continue;
				}
				do_action( Worker::JOB, $id );
				wp_clear_scheduled_hook( Worker::JOB, array( $id ) );
				$report = get_post_meta( $id, Worker::RESULT, true );
				if ( ! is_array( $report ) || empty( $report['time'] ) ) {
					Output::warning( 'Could not analyze post ' . $id );
					continue;
				}
				++$analyzed;
			}
		} finally {
			remove_filter( 'wp_doing_cron', '__return_true' );
			wp_set_current_user( $previous );
		}
		Output::success( sprintf( 'Analyzed %d posts.', $analyzed ) );
	}

	/**
	 * List data that can be imported from other SEO plugins.
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Named arguments.
	 */
	public function scan( array $args, array $assoc_args ): void {
		unset( $args, $assoc_args );
		$sources = Sources::all();
		if ( ! $sources ) {
			Output::line( 'No other plugin data sources are defined.' );
			return;
		}
		foreach ( $sources as $id => $definition ) {
			$active = Sources::is_active( (string) $id );
			$count  = $active ? Sources::count_posts( (string) $id ) : 0;
			Output::line( sprintf( '[%s] %s %s posts=%d', $active ? 'active' : 'absent', (string) $id, (string) ( $definition['label'] ?? $id ), $count ) );
		}
		Output::success( 'Scan complete.' );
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
		$source = isset( $args[0] ) && is_string( $args[0] ) ? sanitize_key( $args[0] ) : '';
		if ( '' === $source || ! Sources::is_active( $source ) ) {
			Output::error( 'Provide an active source ID from wp flagship-seo scan.' );
			return;
		}
		if ( empty( $assoc_args['yes'] ) && ! Output::confirm( 'Import data from ' . $source . '?' ) ) {
			return;
		}
		$previous = get_current_user_id();
		$admin    = self::administrator_id();
		if ( $admin ) {
			wp_set_current_user( $admin );
		}
		add_filter( 'wp_doing_cron', '__return_true' );
		try {
			$token = Importer::start( $source, ! empty( $assoc_args['replace'] ) );
			if ( false === $token ) {
				Output::error( 'Could not start the import. Another import may be running.' );
				return;
			}
			$state = Importer::state();
			$loops = 0;
			do {
				Importer::run( $token );
				$state = Importer::state();
				++$loops;
			} while ( is_array( $state ) && empty( $state['complete'] ) && empty( $state['failed'] ) && $loops < 1000 );
			if ( ! is_array( $state ) || empty( $state['complete'] ) ) {
				Output::error( 'Import did not finish. Check the migration screen for details.' );
				return;
			}
			wp_clear_scheduled_hook( Importer::JOB, array( $token ) );
			$counts = is_array( $state['counts'] ?? null ) ? $state['counts'] : array();
			Output::success( sprintf( 'Import finished: %d values, %d redirects.', (int) ( $counts['values'] ?? 0 ), (int) ( $counts['redirects'] ?? 0 ) ) );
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
