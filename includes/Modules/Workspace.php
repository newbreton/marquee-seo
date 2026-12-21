<?php
/**
 * Content workspace module.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\Module;
use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Navigation;
use FlagshipSEO\Workspace\Bulk;
use FlagshipSEO\Workspace\Inspector;
use FlagshipSEO\Workspace\ListTable;
use FlagshipSEO\Workspace\Query;
use FlagshipSEO\Workspace\Stale;

/** Connect bulk editing, list status, old page reports and the front-end inspector. */
final class Workspace implements Module {
	public const ID = 'workspace';

	/**
	 * Use the shared settings and plugin asset root.
	 *
	 * @param Settings $settings Site settings.
	 * @param string   $file     Main plugin file.
	 */
	public function __construct( private Settings $settings, private string $file ) {}

	/** Module key. */
	public function id(): string {
		return self::ID;
	}

	/** Module label. */
	public function label(): string {
		return Copy::text( 'workspace.switch' );
	}

	/** Register admin tools and the front-end inspector. */
	public function boot(): void {
		add_action( 'admin_bar_menu', array( Inspector::class, 'bar' ), 100 );
		if ( ! is_admin() ) {
			return;
		}
		( new ListTable() )->register();
		Stale::register();
		add_action( 'wp_ajax_mrqseo_workspace_save', array( Bulk::class, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	/**
	 * Load workspace styles and scripts on its screens and post lists.
	 *
	 * @param string $hook Admin hook suffix.
	 */
	public function assets( string $hook ): void {
		$tab    = Navigation::current();
		$plugin = current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) && in_array( $tab, array( 'bulk', 'stale' ), true );
		$screen = get_current_screen();
		$list   = $screen && 'edit' === $screen->base && in_array( (string) $screen->post_type, Query::TYPES, true );
		if ( ! $plugin && ! $list ) {
			return;
		}
		$version = get_file_data( $this->file, array( 'version' => 'Version' ) )['version'];
		wp_enqueue_style( 'mrqseo-workspace', plugins_url( 'assets/workspace.css', $this->file ), array(), $version );
		if ( 'stale' !== $tab ) {
			$deps = $list && wp_script_is( 'inline-edit-post', 'registered' ) ? array( 'inline-edit-post' ) : array();
			wp_enqueue_script( 'mrqseo-workspace', plugins_url( 'assets/workspace.js', $this->file ), $deps, $version, true );
		}
	}

	/** Register Content screen pages even when the module is paused. */
	public function register_pages(): void {
		Navigation::register_page(
			'content',
			'bulk',
			'workspace.page',
			static function ( array $options ): void {
				Bulk::render( $options );
			}
		);
		Navigation::register_page(
			'content',
			'stale',
			'workspace.stale',
			static function ( array $options ): void {
				Stale::render( $options );
			},
			'advanced'
		);
	}
}
