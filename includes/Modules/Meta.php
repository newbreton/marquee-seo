<?php
/**
 * Front-end SEO metadata module.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\UX\Copy;

use FlagshipSEO\Head;
use FlagshipSEO\Meta\Descriptions;
use FlagshipSEO\Meta\Regeneration;
use FlagshipSEO\Meta\Fields;
use FlagshipSEO\Meta\Page;
use FlagshipSEO\Meta\TitleTemplate;
use FlagshipSEO\Module;
use FlagshipSEO\Settings;
use WP_Admin_Bar;

/** Connects metadata registration, background generation, and front-end output. */
final class Meta implements Module {

	/** Module setting key. */
	public const ID = 'meta';

	/**
	 * Main query metadata context.
	 *
	 * @var Page
	 */
	private Page $page;

	/**
	 * Values emitted in the page head.
	 *
	 * @var array<string, string>
	 */
	private array $emitted = array();

	/**
	 * Connect the module to settings and conflict detection.
	 *
	 * @param Settings     $settings  Site settings.
	 * @param SeoConflicts $conflicts Active SEO plugin detector.
	 */
	public function __construct( private Settings $settings, private SeoConflicts $conflicts ) {}

	/** Return the stable settings key. */
	public function id(): string {
		return self::ID;
	}

	/** Return the module's settings label. */
	public function label(): string {
		return Copy::text( 'meta.switch' );
	}

	/** Register the metadata feature with WordPress. */
	public function boot(): void {
		Regeneration::register();
		add_action( 'init', array( Fields::class, 'register' ) );
		add_action( 'mrqseo_content_changed', array( Descriptions::class, 'saved' ), 10, 2 );
		add_action( Descriptions::JOB, array( Descriptions::class, 'generate' ), 10, 2 );
		add_action( 'wp', array( $this, 'register_output' ) );
	}

	/** Share stored indexing choices with consumers when title output is disabled. */
	public function indexing_only(): void {
		$this->page = new Page();
		add_filter( 'wp_robots', array( $this, 'robots' ), PHP_INT_MAX );
	}

	/** Register output hooks after WordPress has resolved the main query. */
	public function register_output(): void {
		if ( is_feed() || is_embed() || is_robots() || is_trackback() ) {
			return;
		}

		$this->page = new Page();
		if ( $this->conflicts->active_plugins() ) {
			if ( $this->page->is_private() ) {
				add_filter( 'wp_robots', 'wp_robots_no_robots', PHP_INT_MAX );
			}
			return;
		}
		remove_action( 'wp_head', 'rel_canonical' );
		add_filter( 'pre_get_document_title', array( $this, 'manual_title' ), PHP_INT_MAX );
		add_filter( 'document_title_parts', array( $this, 'title_parts' ) );
		add_filter( 'wp_robots', array( $this, 'robots' ), PHP_INT_MAX );
		Head::register( array( $this, 'render_head' ) );
		add_action( 'admin_bar_menu', array( $this, 'render_admin_bar' ), 100 );
	}

	/**
	 * Give the manual title precedence over generated titles.
	 *
	 * @param string $title Pre-filtered WordPress document title.
	 * @return string Title or the original value for normal title generation.
	 */
	public function manual_title( string $title ): string {
		$manual = Fields::text( Fields::get( $this->page->subject(), 'title' ) );
		return '' === $manual ? $title : esc_html( $manual );
	}

	/**
	 * Replace the WordPress title parts with the selected rendered template.
	 *
	 * @param array $parts WordPress title parts.
	 * @return array Original parts if the template has no text, or a rendered title part.
	 */
	public function title_parts( array $parts ): array {
		$template = $this->page->template( $this->settings->get()['title_templates'] );
		$title    = TitleTemplate::render( $template, fn ( string $key ): string => $this->page->variable( $key, $parts ) );
		return '' === $title ? $parts : array( 'title' => esc_html( $title ) );
	}

	/**
	 * Combine SEO overrides and privacy rules with core's robots directives.
	 *
	 * @param array $robots Current robots directives.
	 * @return array Directives to be emitted by WordPress core.
	 */
	public function robots( array $robots ): array {
		$subject = $this->page->subject();
		$hidden  = ! get_option( 'blog_public' );
		if ( $hidden || $this->page->is_private() || is_preview() || rest_sanitize_boolean( Fields::get( $subject, 'noindex' ) ) ) {
			$robots['noindex'] = true;
		}
		if ( $hidden || rest_sanitize_boolean( Fields::get( $subject, 'nofollow' ) ) ) {
			$robots['nofollow'] = true;
		}
		if ( ! empty( $robots['noindex'] ) ) {
			unset( $robots['index'], $robots['all'] );
		}
		if ( ! empty( $robots['nofollow'] ) ) {
			unset( $robots['follow'], $robots['all'] );
		}

		return $robots;
	}

	/**
	 * Render missing SEO tags.
	 *
	 * @param array $existing Detected head metadata.
	 */
	public function render_head( array $existing ): void {
		$this->emitted = array();
		foreach ( array( 'title', 'robots', 'description', 'canonical' ) as $tag ) {
			if ( isset( $existing[ $tag ] ) ) {
				$this->emitted[ $tag ] = is_string( $existing[ $tag ] ) ? $existing[ $tag ] : Copy::text( 'meta.empty' );
			}
		}
		$description = $this->page->description();
		if ( ! isset( $existing['description'] ) && '' !== $description ) {
			$this->emitted['description'] = $description;
			printf( "<meta name=\"description\" content=\"%s\" />\n", esc_attr( $description ) );
		}
		$canonical = esc_url( $this->page->canonical() );
		if ( ! isset( $existing['canonical'] ) && '' !== $canonical ) {
			$this->emitted['canonical'] = html_entity_decode( $canonical, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			printf( "<link rel=\"canonical\" href=\"%s\" />\n", esc_url( $canonical ) );
		}
	}

	/**
	 * Show administrators the values captured from this page's output.
	 *
	 * @param WP_Admin_Bar $bar Current WordPress toolbar.
	 */
	public function render_admin_bar( WP_Admin_Bar $bar ): void {
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) || ! did_action( 'wp_head' ) ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'mrqseo-output',
				'title' => esc_html( Copy::text( 'meta.bar' ) ),
			)
		);
		$labels = array(
			'title'       => Copy::text( 'meta.title' ),
			'description' => Copy::text( 'meta.description' ),
			'canonical'   => Copy::text( 'meta.canonical' ),
			'robots'      => Copy::text( 'meta.robots' ),
		);
		foreach ( $labels as $name => $label ) {
			$value = $this->emitted[ $name ] ?? '';
			if ( '' === $value ) {
				$value = 'description' === $name && is_singular() && ! $this->page->is_private() && ! is_preview()
					? Copy::text( 'meta.unavailable' ) : Copy::text( 'meta.absent' );
			}
			/* translators: 1: Metadata label, 2: Value or availability status. */
			$line = sprintf( Copy::text( 'meta.line' ), $label, $value );
			$bar->add_node(
				array(
					'id'     => 'mrqseo-output-' . $name,
					'parent' => 'mrqseo-output',
					'title'  => esc_html( $line ),
					'meta'   => array( 'title' => $line ),
				)
			);
		}
	}
}
