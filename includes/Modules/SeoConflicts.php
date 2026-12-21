<?php
/**
 * SEO plugin conflict warnings.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\Module;

/** Detects active plugins with overlapping SEO features. */
final class SeoConflicts implements Module {

	/** Return the settings key for this module. */
	public function id(): string {
		return 'seo-conflicts';
	}

	/** Return the module's settings label. */
	public function label(): string {
		return \FlagshipSEO\UX\Copy::text( 'seo-conflicts.switch' );
	}

	/** Hook the warning into the site dashboard. */
	public function boot(): void {
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
	}

	/**
	 * Check site-activated and network-activated SEO plugins.
	 *
	 * @return list<string> Active SEO product names, once per product.
	 */
	public function active_plugins(): array {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		return self::detect( 'is_plugin_active' );
	}

	/**
	 * Match free and premium variants once per product.
	 *
	 * @param callable $active_file Plugin activation check.
	 */
	public static function detect( callable $active_file ): array {
		$products = require dirname( __DIR__, 2 ) . '/data/seo-plugins.php';

		$active = array();
		foreach ( $products as list( $name, $files ) ) {
			foreach ( $files as $file ) {
				if ( $active_file( $file ) ) {
					$active[] = $name;
					break;
				}
			}
		}

		return $active;
	}

	/** Render a warning for administrators when a conflict is detected. */
	public function render_notice(): void {
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			return;
		}

		$active = $this->active_plugins();
		if ( empty( $active ) ) {
			return;
		}
		\FlagshipSEO\UX\Notices::add( 'conflicts-' . md5( implode( '|', $active ) ), \FlagshipSEO\UX\Copy::text( 'ui.conflict' ) . ' ' . implode( ', ', $active ), 'warning', \FlagshipSEO\UX\Navigation::url( 'diagnostics' ) );
	}
}
