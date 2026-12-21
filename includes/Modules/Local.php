<?php
/**
 * Local business locations.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\Local\Display;
use FlagshipSEO\Module;
use FlagshipSEO\UX\Copy;

/** Server-rendered visitor and search details. */
final class Local implements Module {
	public const ID = 'local';

	/**
	 * Resolve editor assets from the plugin entry point.
	 *
	 * @param string $file Main plugin file.
	 */
	public function __construct( private string $file ) {}

	/** Stable settings key. */
	public function id(): string {
		return self::ID;
	}

	/** Display name. */
	public function label(): string {
		return Copy::text( 'local.switch' );
	}

	/** Attach public output when enabled. */
	public function boot(): void {
		add_action( 'init', array( $this, 'register' ) );
		add_filter( 'mrqseo_site_schema', array( Display::class, 'graph' ) );
	}

	/** Register the dynamic block and shortcode. */
	public function register(): void {
		$handle = 'mrqseo-locations';
		wp_register_script( $handle, plugins_url( 'assets/locations.js', $this->file ), array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-server-side-render' ), (string) filemtime( dirname( $this->file ) . '/assets/locations.js' ), true );
		wp_localize_script(
			$handle,
			'mrqseoLocations',
			array(
				'title' => Copy::text( 'local.title' ),
				'empty' => Copy::text( 'local.empty' ),
			)
		);
		register_block_type(
			'flagship-seo/locations',
			array(
				'api_version'     => 3,
				'title'           => Copy::text( 'local.title' ),
				'category'        => 'widgets',
				'editor_script'   => $handle,
				'render_callback' => array( Display::class, 'render' ),
			)
		);
		add_shortcode( 'mrqseo_locations', array( Display::class, 'render' ) );
	}
}
