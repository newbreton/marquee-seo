<?php
/**
 * Open Graph and X Card sharing metadata.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\UX\Copy;

use FlagshipSEO\UX\Navigation;

use FlagshipSEO\Head;
use FlagshipSEO\Meta\Fields;
use FlagshipSEO\Meta\Page;
use FlagshipSEO\Module;
use FlagshipSEO\Settings;
use FlagshipSEO\Social\Controls;
use FlagshipSEO\Social\Images;
use FlagshipSEO\Social\Options;
use WP_Post;
use WP_Term;

/** Integrates the social sharing form, background images, and front-end tags. */
final class Social implements Module {
	/** Module setting key. */
	public const ID = 'social';

	/**
	 * Configure the social module.
	 *
	 * @param Settings     $settings    Site settings.
	 * @param SeoConflicts $conflicts   Active SEO plugin detector.
	 * @param string       $plugin_file Main plugin entry point.
	 */
	public function __construct( private Settings $settings, private SeoConflicts $conflicts, private string $plugin_file ) {}

	/** Return the module key. */
	public function id(): string {
		return self::ID;
	}
	/** Return the admin label. */
	public function label(): string {
		return Copy::text( 'social.switch' );
	}
	/** Register the public output and authorized editor hooks. */
	public function boot(): void {
		add_action( 'wp', array( $this, 'register_head' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'mrqseo_editor_social_controls', array( $this, 'editor' ), 10, 2 );
		add_action( 'mrqseo_editor_save', array( $this, 'save' ), 10, 2 );
		add_action( 'mrqseo_content_changed', array( Images::class, 'changed' ), 10, 2 );
		add_action( Images::JOB, array( Images::class, 'refresh' ), 10, 2 );
	}

	/** Load the media picker on the plugin settings and post edit screens. */
	public function assets(): void {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		if ( 'post' !== $screen->base ) {
			if ( 'social' !== Navigation::current() ) {
				return;
			}
		} elseif ( empty( get_post_type_object( $screen->post_type )->public ) || empty( $this->settings->get()['modules']['editor'] ) ) {
			return;
		}
		if ( current_user_can( 'upload_files' ) ) {
			wp_enqueue_media();
		}
		wp_enqueue_script( 'mrqseo-social', plugins_url( 'assets/social.js', $this->plugin_file ), array( 'wp-i18n' ), (string) filemtime( dirname( $this->plugin_file ) . '/assets/social.js' ), true );
		wp_set_script_translations( 'mrqseo-social', 'flagship-seo' );
	}

	/**
	 * Render the controls in the authorized post editor.
	 *
	 * @param WP_Post|WP_Term $subject Edited item.
	 * @param array           $preview Generated SEO placeholders.
	 */
	public function editor( WP_Post|WP_Term $subject, array $preview = array() ): void {
		if ( $subject instanceof WP_Post ) {
			Controls::editor( $subject, $this->settings->get()['social'], $preview );
		}
	}

	/**
	 * Save overrides inside the editor's verified save action.
	 *
	 * @param WP_Post|WP_Term $subject Edited item.
	 * @param array           $values  Unslashed editor values.
	 */
	public function save( WP_Post|WP_Term $subject, array $values ): void {
		if ( $subject instanceof WP_Post && is_array( $values['social'] ?? null ) ) {
			Options::save( $subject->ID, $values['social'] );
		}
	}

	/** Register head inspection for publicly shareable HTML pages. */
	public function register_head(): void {
		if ( is_feed() || is_embed() || is_robots() || is_trackback() || is_search() || is_404() || is_preview() || $this->conflicts->active_plugins() ) {
			return;
		}
		$post = get_queried_object();
		if ( $post instanceof WP_Post && ( ! is_post_publicly_viewable( $post ) || '' !== $post->post_password ) ) {
			return;
		}
		Head::register( array( $this, 'render_head' ) );
	}

	/**
	 * Leave existing social metadata intact.
	 *
	 * @param array $existing Detected head metadata.
	 */
	public function render_head( array $existing ): void {
		if ( isset( $existing['social'] ) ) {
			return;
		}

		$queried = get_queried_object();
		$post    = $queried instanceof WP_Post ? $queried : null;
		$article = $post && is_singular() && ! is_front_page() && ! is_page() && ! is_attachment();
		$social  = $this->settings->get()['social'];
		$manual  = $post ? Options::overrides( $post->ID ) : array();
		$page    = new Page();
		$image   = Images::resolve( $post, $manual['image'] ?? 0, $social['image'] );
		$desc    = $manual['description'] ?? '';
		if ( '' === $desc ) {
			$desc = $page->description();
		}
		$tags = array(
			'og:title'        => '' !== ( $manual['title'] ?? '' ) ? $manual['title'] : Fields::text( wp_get_document_title() ),
			'og:description'  => '' === $desc ? Fields::text( get_bloginfo( 'description' ) ) : $desc,
			'og:image'        => $image['url'] ?? '',
			'og:image:width'  => $image['width'] ?? 0,
			'og:image:height' => $image['height'] ?? 0,
			'og:type'         => $article ? 'article' : 'website',
			'og:url'          => $page->canonical(),
			'og:site_name'    => get_bloginfo( 'name' ),
			'og:locale'       => get_locale(),
		);
		if ( $article ) {
			$tags['article:published_time'] = get_post_time( DATE_W3C, true, $post );
			$tags['article:modified_time']  = get_post_modified_time( DATE_W3C, true, $post );
		}
		foreach ( $tags as $property => $value ) {
			if ( $value ) {
				printf( "<meta property=\"%s\" content=\"%s\" />\n", esc_attr( $property ), esc_attr( (string) $value ) );
			}
		}
		printf( "<meta name=\"twitter:card\" content=\"%s\" />\n", esc_attr( $social['card'] ) );
	}

	/** Register admin navigation even when the feature is paused. */
	public function register_pages(): void {
		Navigation::register_page( 'appearance', 'social', 'social.page', static fn( $s ) => \FlagshipSEO\Social\Controls::settings( $s['social'], $s['modules']['social'] ) );
	}
}
