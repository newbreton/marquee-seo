<?php
/**
 * Image SEO module.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\UX\Copy;

use FlagshipSEO\UX\Navigation;

use FlagshipSEO\Images\Library;
use FlagshipSEO\Images\Render;
use FlagshipSEO\Images\Replace;
use FlagshipSEO\Module;
use FlagshipSEO\Settings;

/** Separate public rendering from explicit Media Library writes. */
final class ImageSeo implements Module {
	public const ID = 'image-seo';

	/**
	 * Connect the module.
	 *
	 * @param Settings $settings Settings store.
	 * @param string   $file Plugin file.
	 */
	public function __construct( private Settings $settings, private string $file ) {}

	/** Stable module ID. */
	public function id(): string {
		return self::ID;
	}

	/** Human-readable module label. */
	public function label(): string {
		return Copy::text( 'image-seo.switch' );
	}

	/** Connect media tools and front-end rendering. */
	public function boot(): void {
		add_action( Replace::JOB, array( Replace::class, 'run' ) );
		if ( is_admin() ) {
			( new Library( $this->settings, $this->file ) )->register();
		} elseif ( ! wp_doing_cron() ) {
			add_action( 'wp', array( $this, 'configure' ) );
		}
	}

	/** Avoid altering feeds, editor previews, APIs and backend image calls. */
	public function configure(): void {
		if ( is_feed() || is_preview() || is_embed() || wp_is_json_request() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		$options = $this->settings->get()[ self::ID ];
		if ( $options['alt'] || $options['title'] || $options['caption'] ) {
			( new Render( $options ) )->register();
		}
	}

	/** Register admin navigation even when the feature is paused. */
	public function register_pages(): void {
		Navigation::register_page( 'content', 'image-seo', 'image-seo.page', static fn( $s ) => \FlagshipSEO\Images\Library::settings( $s['image-seo'], $s['modules']['image-seo'] ) );
	}
}
