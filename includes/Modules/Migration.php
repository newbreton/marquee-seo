<?php
/**
 * Migration module.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\Migration\Controls;
use FlagshipSEO\Migration\Importer;
use FlagshipSEO\Migration\Wizard;
use FlagshipSEO\Module;
use FlagshipSEO\UX\Activity;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Navigation;

/** Connects the migration screens, background job and wizard step. */
final class Migration implements Module {

	/** Module setting key. */
	public const ID = 'migration';

	/**
	 * Use the shared settings and plugin asset root.
	 *
	 * @param string $file     Main plugin file.
	 */
	public function __construct( private string $file ) {}

	/** Return the module ID. */
	public function id(): string {
		return self::ID;
	}

	/** Return the module label. */
	public function label(): string {
		return Copy::text( 'migration.switch' );
	}

	/** Register the importer, wizard step, endpoints and assets. */
	public function boot(): void {
		if ( ! is_admin() && ! wp_doing_cron() && ! defined( 'WP_CLI' ) ) {
			return;
		}
		Importer::register();
		Activity::register_handler( 'migration_import', array( Importer::class, 'undo' ) );
		add_action( 'mrqseo_register_wizard_steps', array( Wizard::class, 'register' ) );
		add_action( 'admin_post_mrqseo_migration', array( Controls::class, 'submit' ) );
		add_action( 'admin_post_mrqseo_migration_csv', array( Controls::class, 'csv_submit' ) );
		add_action( 'wp_ajax_mrqseo_migration_progress', array( Controls::class, 'progress' ) );
		add_action( 'admin_notices', array( Controls::class, 'notice' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	/**
	 * Load the progress script on the migration tab only.
	 *
	 * @param string $hook Admin hook suffix.
	 */
	public function assets( string $hook ): void {
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) || 'migration' !== Navigation::current() ) {
			return;
		}

		$version = get_file_data( $this->file, array( 'version' => 'Version' ) )['version'];

		wp_enqueue_script( 'mrqseo-migration', plugins_url( 'assets/migration.js', $this->file ), array(), $version, true );
	}

	/** Register Tools pages even when the module is paused. */
	public function register_pages(): void {
		Navigation::register_page(
			'tools',
			'migration',
			'migration.page',
			static function ( array $options ): void {
				Controls::render( $options );
			}
		);
		Navigation::register_page(
			'tools',
			'csv',
			'migration.csv-page',
			static function ( array $options ): void {
				Controls::render_csv( $options );
			},
			'advanced'
		);
	}
}
