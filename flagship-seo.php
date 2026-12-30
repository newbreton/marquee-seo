<?php
/**
 * Plugin Name: Flagship SEO
 * Description: A modular SEO toolkit for WordPress.
 * Version: 0.9.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Author: Newbreton
 * Author URI: https://newbreton.com
 * Domain Path: /languages
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: flagship-seo
 * License: GPL-2.0-or-later
 *
 * @package FlagshipSEO
 */

use FlagshipSEO\Admin\SettingsPage;
use FlagshipSEO\Autoloader;
use FlagshipSEO\Content_Source;
use FlagshipSEO\ModuleLoader;
use FlagshipSEO\Modules\AiDiscovery;
use FlagshipSEO\Modules\Analysis;
use FlagshipSEO\Modules\AutoLinks;
use FlagshipSEO\Modules\Blocks;
use FlagshipSEO\Modules\BrokenLinks;
use FlagshipSEO\Modules\Cleanup;
use FlagshipSEO\Modules\Editor;
use FlagshipSEO\Modules\Health;
use FlagshipSEO\Modules\ImageSeo;
use FlagshipSEO\Modules\InternalLinks;
use FlagshipSEO\Modules\Meta;
use FlagshipSEO\Modules\Migration;
use FlagshipSEO\Modules\Markdown;
use FlagshipSEO\Modules\Redirects;
use FlagshipSEO\Modules\SearchAppearance;
use FlagshipSEO\Modules\Schema;
use FlagshipSEO\Modules\SeoConflicts;
use FlagshipSEO\Modules\Social;
use FlagshipSEO\Modules\Sitemaps;
use FlagshipSEO\Modules\WooCommerce;
use FlagshipSEO\Modules\Workspace;
use FlagshipSEO\Settings;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/Autoloader.php';

Autoloader::register();

/** Use the same recommendations on activation and at runtime. */
function mrqseo_settings(): Settings {
	return Settings::site();
}

/** Keep existing installations and manual choices intact. */
function mrqseo_activate(): void {
	FlagshipSEO\UX\Detection::setup();
}
register_activation_hook( __FILE__, 'mrqseo_activate' );

/** Register the settings screen and boot enabled modules. */
function mrqseo_boot(): void {
	Content_Source::register();
	add_action( 'clean_post_cache', array( FlagshipSEO\AutoLinks\Applier::class, 'reset_targets' ) );
	FlagshipSEO\UX\Activity::boot();
	FlagshipSEO\Access\Roles::register();
	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		FlagshipSEO\Cli\Commands::register();
	}
	// Keep undo available after link checking is paused.
	FlagshipSEO\BrokenLinks\Rollback::register();
	add_action( 'mrqseo_diagnostics', array( FlagshipSEO\Background\Manager::class, 'report' ), 5 );

	$conflicts = new SeoConflicts();
	$settings  = mrqseo_settings();
	FlagshipSEO\UX\Changes::boot( $settings );
	$meta    = new Meta( $settings, $conflicts );
	$modules = new ModuleLoader(
		$conflicts,
		$meta,
		new Schema( $conflicts ),
		new FlagshipSEO\Modules\Local( __FILE__ ),
		new Editor( $settings, __FILE__ ),
		new Blocks( __FILE__ ),
		new AiDiscovery( __FILE__ ),
		new InternalLinks( __FILE__ ),
		new BrokenLinks( __FILE__ ),
		new Analysis( $settings, __FILE__ ),
		new Health( $settings, __FILE__ ),
		new SearchAppearance( $settings, $conflicts ),
		new Social( $settings, $conflicts, __FILE__ ),
		new Sitemaps( $settings, __FILE__ ),
		new Redirects( $settings ),
		new Cleanup( $settings ),
		new ImageSeo( $settings, __FILE__ ),
		new Workspace( $settings, __FILE__ ),
		new Migration( __FILE__ ),
		new Markdown(),
		new AutoLinks(),
		...( FlagshipSEO\Woo\Options::active() ? array( new WooCommerce() ) : array() )
	);

	// The first location can be created before public output is enabled.
	FlagshipSEO\Local\Locations::hooks();
	$enabled = $settings->get()['modules'];
	$modules->boot( $enabled );
	if ( empty( $enabled[ Meta::ID ] ) && ( ! empty( $enabled[ SearchAppearance::ID ] ) || ! empty( $enabled[ Sitemaps::ID ] ) ) ) {
		add_action( 'wp', array( $meta, 'indexing_only' ) );
	}

	if ( is_admin() ) {
		FlagshipSEO\UX\Field::defaults();
		FlagshipSEO\UX\Notices::boot();
		FlagshipSEO\UX\Help::boot();
		FlagshipSEO\Health\Wizard::boot();
		FlagshipSEO\UX\Fixes::boot( $settings );
		add_action( 'admin_init', array( FlagshipSEO\UX\Detection::class, 'admin' ), 1 );
		add_action( 'admin_notices', array( FlagshipSEO\UX\Detection::class, 'notice' ) );
		add_action( 'admin_post_mrqseo_disable', array( FlagshipSEO\UX\Detection::class, 'disable' ) );
		add_action( 'admin_post_mrqseo_mode', array( FlagshipSEO\UX\Mode::class, 'save' ) );
		add_action( 'admin_post_mrqseo_transfer', array( new FlagshipSEO\UX\Tools( $settings ), 'transfer' ) );
		add_action(
			'admin_init',
			static function () {
				do_action( 'mrqseo_register_wizard_steps' );
			}
		);
		$header = get_file_data( __FILE__, array( 'version' => 'Version' ) );
		$page   = new SettingsPage( $settings, $modules, $conflicts, $header['version'], __FILE__ );
		add_action( 'admin_init', array( $settings, 'register' ) );
		add_action( 'admin_menu', array( $page, 'register' ) );
	}
}

add_action( 'plugins_loaded', 'mrqseo_boot' );
register_deactivation_hook( __FILE__, 'mrqseo_deactivate' );

/**
 * Stop recurring maintenance on each affected site.
 *
 * @param bool $network_wide Whether the plugin was disabled across the network.
 */
function mrqseo_deactivate( bool $network_wide = false ): void {
	$stop = static function (): void {
		FlagshipSEO\Health\Runner::stop();
		wp_unschedule_hook( FlagshipSEO\Ai\Log::PRUNE_JOB );
		wp_unschedule_hook( 'mrqseo_broken_links_daily' );
		wp_unschedule_hook( 'mrqseo_link_totals' );
	};
	if ( ! $network_wide || ! is_multisite() ) {
		$stop();
		return;
	}
	$offset = 0;
	do {
		$ids = get_sites(
			array(
				'network_id' => get_current_network_id(),
				'fields'     => 'ids',
				'number'     => 100,
				'offset'     => $offset,
				'orderby'    => 'id',
				'order'      => 'ASC',
			)
		);
		foreach ( $ids as $id ) {
			switch_to_blog( (int) $id );
			try {
				$stop();
			} finally {
				restore_current_blog();
			}
		}
		$count   = count( $ids );
		$offset += $count;
	} while ( 100 === $count );
}
