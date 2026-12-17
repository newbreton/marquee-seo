<?php
/**
 * Content analysis module.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\UX\Copy;

use FlagshipSEO\UX\Navigation;

use FlagshipSEO\Analysis\Index;
use FlagshipSEO\Analysis\Panel;
use FlagshipSEO\Analysis\Worker;
use FlagshipSEO\Module;
use FlagshipSEO\Settings;

/** Wire the saved post, the queue and the existing SEO editor together. */
final class Analysis implements Module {
	public const ID = 'analysis';

	/**
	 * Connect site settings and assets.
	 *
	 * @param Settings $settings Site configuration.
	 * @param string   $file Plugin file.
	 */
	public function __construct( private Settings $settings, private string $file ) {}

	/** Module key. */
	public function id(): string {
		return self::ID;
	}

	/** Module name. */
	public function label(): string {
		return Copy::text( 'analysis.switch' );
	}

	/** Register shared invalidation and authenticated editor hooks. */
	public function boot(): void {
		add_action( 'init', array( Index::class, 'register' ), 99 );
		add_action( 'admin_init', array( Index::class, 'schedule' ) );
		add_action( Index::JOB, fn() => Index::batch( $this->settings ) );
		add_action(
			'mrqseo_content_changed',
			static function ( $id ): void {
				Worker::queue( $id );
			},
			30
		);
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
			add_action( $hook, array( Worker::class, 'changed' ), 10, 3 );
		}
		add_action( Worker::JOB, fn( $id ) => Worker::run( $id, $this->settings ) );
		add_action( 'mrqseo_editor_analysis', array( Panel::class, 'render' ) );
		add_action( 'wp_ajax_mrqseo_analysis', array( Panel::class, 'request' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ), 20 );
	}

	/** Load plain JavaScript alongside the SEO metabox. */
	public function assets(): void {
		if ( wp_script_is( 'mrqseo-editor', 'enqueued' ) && 'post' === get_current_screen()?->base ) {
			wp_enqueue_script( 'mrqseo-analysis', plugins_url( 'assets/analysis.js', $this->file ), array(), (string) filemtime( dirname( $this->file ) . '/assets/analysis.js' ), true );
		}
	}

	/** Register admin navigation even when the feature is paused. */
	public function register_pages(): void {
		Navigation::register_page( 'links', 'reports', 'ui.reports', array( \FlagshipSEO\UX\Tools::class, 'reports' ) );
	}
}
