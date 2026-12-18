<?php
/**
 * Internal links module.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\InternalLinks\Controls;
use FlagshipSEO\InternalLinks\Index;
use FlagshipSEO\InternalLinks\Reports;
use FlagshipSEO\InternalLinks\Suggestions;
use FlagshipSEO\Module;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Navigation;

/** Wire automatic link indexing, reports, suggestions and the dashboard card. */
final class InternalLinks implements Module {

	/** Module setting key. */
	public const ID = 'internal-links';

	/**
	 * Use the main plugin file for asset URLs.
	 *
	 * @param string $file Main plugin file.
	 */
	public function __construct( private string $file ) {}

	/** Return the stable setting key. */
	public function id(): string {
		return self::ID;
	}

	/** Return the module label for the settings screen. */
	public function label(): string {
		return Copy::text( 'internal-links.switch' );
	}

	/** Register indexing, suggestions, export and assets. */
	public function boot(): void {
		Index::register();
		add_action( 'admin_init', array( Index::class, 'schedule' ) );
		add_action( 'mrqseo_editor_analysis', array( Suggestions::class, 'render' ), 20 );
		add_action( 'admin_post_mrqseo_internal_links_csv', array( Reports::class, 'export' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	/** Load the copy-link script in the editor and styles on plugin screens. */
	public function assets(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( wp_script_is( 'mrqseo-editor', 'enqueued' ) && $screen && 'post' === $screen->base ) {
			wp_enqueue_script( 'mrqseo-internal-links', plugins_url( 'assets/internal-links.js', $this->file ), array(), (string) filemtime( dirname( $this->file ) . '/assets/internal-links.js' ), true );
		}
		if ( wp_script_is( 'mrqseo-internal-links', 'enqueued' ) || in_array( Navigation::current(), array( 'internal-links', 'internal-links-more', 'internal-links-card' ), true ) ) {
			$version = (string) ( get_file_data( $this->file, array( 'version' => 'Version' ) )['version'] ?? '0.9.0' );
			wp_enqueue_style( 'mrqseo-internal-links', plugins_url( 'assets/internal-links.css', $this->file ), array(), $version );
		}
	}

	/** Register the dashboard card and the Links screen reports. */
	public function register_pages(): void {
		Navigation::register_page(
			'links',
			'internal-links',
			'internal-links.page',
			static function ( array $options ): void {
				Controls::page( $options );
			}
		);
		Navigation::register_page(
			'links',
			'internal-links-more',
			'internal-links.advanced',
			static function ( array $options ): void {
				Controls::advanced( $options );
			},
			'advanced'
		);
		Navigation::register_page(
			'dashboard',
			'internal-links-card',
			'internal-links.card',
			static function ( array $options ): void {
				Controls::dashboard( $options );
			}
		);
	}
}
