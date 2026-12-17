<?php
/**
 * Plugin Name: Flagship SEO
 * Description: A modular SEO toolkit for WordPress.
 * Version: 0.9.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Text Domain: flagship-seo
 * License: GPL-2.0-or-later
 *
 * @package FlagshipSEO
 */

use FlagshipSEO\Admin\SettingsPage;
use FlagshipSEO\Autoloader;
use FlagshipSEO\Content_Source;
use FlagshipSEO\ModuleLoader;
use FlagshipSEO\Modules\Analysis;
use FlagshipSEO\Modules\Cleanup;
use FlagshipSEO\Modules\Editor;
use FlagshipSEO\Modules\Health;
use FlagshipSEO\Modules\ImageSeo;
use FlagshipSEO\Modules\Meta;
use FlagshipSEO\Modules\Redirects;
use FlagshipSEO\Modules\SearchAppearance;
use FlagshipSEO\Modules\Schema;
use FlagshipSEO\Modules\SeoConflicts;
use FlagshipSEO\Modules\Social;
use FlagshipSEO\Modules\Sitemaps;
use FlagshipSEO\Settings;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/Autoloader.php';

Autoloader::register();

/** Use the same recommendations on activation and at runtime. */
function mrqseo_settings(): Settings {
	return new Settings(
		array(
			( new SeoConflicts() )->id() => true,
			Schema::ID                   => true,
			Meta::ID                     => true,
			Editor::ID                   => true,
			Analysis::ID                 => true,
			Health::ID                   => true,
			SearchAppearance::ID         => true,
			Social::ID                   => true,
			Sitemaps::ID                 => true,
			ImageSeo::ID                 => true,
			Cleanup::ID                  => true,
			Redirects::ID                => true,
		)
	);
}

/** Keep existing installations and manual choices intact. */
function mrqseo_activate(): void {
	if ( false === get_option( Settings::OPTION, false ) ) {
		add_option( Settings::OPTION, mrqseo_settings()->defaults() );
	}
}
register_activation_hook( __FILE__, 'mrqseo_activate' );

/** Register the settings screen and boot enabled modules. */
function mrqseo_boot(): void {
	Content_Source::register();
	FlagshipSEO\UX\Activity::boot();
	add_action( 'mrqseo_diagnostics', array( FlagshipSEO\Background\Manager::class, 'report' ), 5 );

	$conflicts = new SeoConflicts();
	$settings  = mrqseo_settings();
	$modules   = new ModuleLoader(
		$conflicts,
		new Meta( $settings, $conflicts ),
		new Schema( $conflicts ),
		new Editor( $settings, __FILE__ ),
		new Analysis( $settings, __FILE__ ),
		new Health( $settings, __FILE__ ),
		new SearchAppearance( $settings, $conflicts ),
		new Social( $settings, $conflicts, __FILE__ ),
		new Sitemaps( $settings, __FILE__ ),
		new Redirects( $settings ),
		new Cleanup( $settings ),
		new ImageSeo( $settings, __FILE__ )
	);

	$enabled = $settings->get()['modules'];
	$modules->boot( $enabled );
	if ( empty( $enabled[ Meta::ID ] ) && ( ! empty( $enabled[ SearchAppearance::ID ] ) || ! empty( $enabled[ Sitemaps::ID ] ) ) ) {
		add_action( 'wp', array( new Meta( $settings, $conflicts ), 'indexing_only' ) );
	}

	if ( is_admin() ) {
		FlagshipSEO\UX\Field::defaults();
		FlagshipSEO\UX\Notices::boot();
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
register_deactivation_hook( __FILE__, array( FlagshipSEO\Health\Runner::class, 'stop' ) );
