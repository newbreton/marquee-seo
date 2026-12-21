<?php
/**
 * Flagship SEO admin framework.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

/** Six WordPress screens, with module-owned tabs inside each one. */
final class Navigation {
	public const SCREENS = array( 'dashboard', 'content', 'appearance', 'technical', 'links', 'tools' );
	/**
	 * Registered tabs.
	 *
	 * @var array
	 */
	private static array $pages = array();

	/**
	 * Add a tab with a renderer accepting settings and loaded module objects.
	 *
	 * @param string   $screen Parent screen.
	 * @param string   $id Tab ID.
	 * @param string   $copy Label ID.
	 * @param callable $render Renderer.
	 * @param string   $level Visibility.
	 * @throws \InvalidArgumentException If the definition is incomplete.
	 */
	public static function register_page( string $screen, string $id, string $copy, callable $render, string $level = 'basic' ): void {
		if ( ! in_array( $screen, self::SCREENS, true ) || ! in_array( $level, array( 'basic', 'advanced' ), true ) || ! preg_match( '/^[a-z0-9-]+$/D', $id ) ) {
			throw new \InvalidArgumentException( 'Invalid page registration.' );
		}
		self::$pages[ $screen ][ $id ] = array(
			'copy'   => $copy,
			'render' => $render,
			'level'  => $level,
		);
	}

	/**
	 * Get tabs visible to the current editor.
	 *
	 * @param string $screen Parent screen.
	 */
	public static function tabs( string $screen ): array {
		$pages = self::$pages[ $screen ] ?? array();
		if ( ! current_user_can( 'manage_options' ) ) {
			unset( $pages['access'], $pages['identity'], $pages['wizard'] );
		}
		return array_filter( $pages, static fn( $page ) => 'basic' === $page['level'] || Mode::advanced() );
	}

	/**
	 * Read a navigation parameter without modifying state.
	 *
	 * @param string $key Parameter.
	 */
	public static function param( string $key ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection.
		return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_key( wp_unslash( $_GET[ $key ] ) ) : '';
	}

	/** Current admin screen or empty outside Flagship SEO. */
	public static function screen(): string {
		$page = self::param( 'page' );
		return in_array( $page, array_map( static fn( $name ) => 'flagship-seo-' . $name, self::SCREENS ), true ) ? substr( $page, strlen( 'flagship-seo-' ) ) : '';
	}

	/** Current tab, including the screen's default. */
	public static function current(): string {
		$screen = self::screen();
		$tab    = self::param( 'tab' );
		$tabs   = self::tabs( $screen );
		if ( isset( self::$pages[ $screen ][ $tab ] ) && ! isset( $tabs[ $tab ] ) ) {
			return '';
		}
		return isset( $tabs[ $tab ] ) ? $tab : ( array_key_first( $tabs ) ?? '' );
	}

	/**
	 * Resolve existing links even in cron, where no admin menu is registered.
	 *
	 * @param string $tab Tab ID.
	 * @param string $screen Optional parent for shared pages.
	 */
	public static function url( string $tab = 'health', string $screen = '' ): string {
		if ( '' === $screen ) {
			$screen = match ( $tab ) {
				'overview', 'image-seo', 'bulk', 'stale', 'blocks' => 'content',
				'identity', 'meta', 'appearance', 'social', 'schema-templates' => 'appearance',
				'sitemaps', 'cleanup', 'redirects', 'ai-discovery', 'woocommerce', 'markdown', 'auto-links' => 'technical',
				'reports', 'missing', 'internal-links', 'internal-links-more', 'broken-links' => 'links',
				'modules', 'wizard', 'transfer', 'diagnostics', 'help', 'migration', 'csv', 'access' => 'tools',
				'ai-visits' => 'dashboard',
				'internal-links-card' => 'dashboard',
				'broken-links-card'   => 'dashboard',
				default => 'dashboard',
			};
		}
		return add_query_arg(
			array(
				'page' => 'flagship-seo-' . $screen,
				'tab'  => $tab,
			),
			admin_url( 'admin.php' )
		);
	}

	/** Translate legacy tab names while retaining filters and save confirmations. */
	public static function legacy_url(): string {
		$tab   = '1' === self::param( 'setup' ) ? 'wizard' : self::param( 'tab' );
		$extra = array();
		foreach ( array( 'settings-updated', 'mrqseo_page', 'mrqseo_code', 'mrqseo_search' ) as $key ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preserve read-only filters.
			if ( isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preserve read-only filters.
				$extra[ $key ] = rawurlencode( sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) );
			}
		}
		return add_query_arg( $extra, self::url( $tab ? $tab : 'health' ) );
	}
}
