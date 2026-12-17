<?php
/**
 * Describe the site using its existing public WordPress identity.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\Head;
use FlagshipSEO\Module;
use FlagshipSEO\UX\Activity;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Navigation;
use FlagshipSEO\UX\Wizard;

/** Homepage WebSite data, with no assumed business or personal details. */
final class Schema implements Module {
	public const ID = 'schema';

	/**
	 * Respect other SEO providers.
	 *
	 * @param SeoConflicts $conflicts Conflict detector.
	 */
	public function __construct( private SeoConflicts $conflicts ) {}

	/** Stable feature key. */
	public function id(): string {
		return self::ID;
	}

	/** Feature name. */
	public function label(): string {
		return Copy::text( 'schema.switch' );
	}

	/** Register the output and optional identity review. */
	public function boot(): void {
		add_action( 'wp', array( $this, 'register_head' ) );
		add_action( 'admin_post_mrqseo_identity', array( self::class, 'save' ) );
		add_action( 'mrqseo_register_wizard_steps', array( self::class, 'step' ) );
	}

	/** Only advertise a public homepage. */
	public function register_head(): void {
		if ( ! is_front_page() || is_paged() || is_feed() || is_embed() || is_preview() || ! get_option( 'blog_public' ) || $this->conflicts->active_plugins() ) {
			return;
		}
		$page = get_queried_object();
		if ( is_singular() && ( ! $page instanceof \WP_Post || ! is_post_publicly_viewable( $page ) || '' !== $page->post_password ) ) {
			return;
		}
		Head::register( array( self::class, 'output' ) );
	}

	/**
	 * Skip existing providers and encode user text safely for a script element.
	 *
	 * @param array $existing Inspected head.
	 */
	public static function output( array $existing ): void {
		$values = self::values();
		if ( isset( $existing['schema'] ) || '' === $values['site_title'] ) {
			return;
		}
		$data         = require dirname( __DIR__, 2 ) . '/data/site-schema.php';
		$data['name'] = wp_specialchars_decode( $values['site_title'], ENT_QUOTES );
		$data['url']  = home_url( '/' );
		if ( '' !== $values['tagline'] ) {
			$data['description'] = wp_specialchars_decode( $values['tagline'], ENT_QUOTES );
		}
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>';
	}

	/** Native defaults for both forms. */
	public static function values(): array {
		return array(
			'site_title' => trim( wp_strip_all_tags( (string) get_option( 'blogname' ) ) ),
			'tagline'    => trim( wp_strip_all_tags( (string) get_option( 'blogdescription' ) ) ),
		);
	}

	/** Optional wizard integration. */
	public static function step(): void {
		Wizard::register_step( 'identity', 10, Copy::text( 'schema.page' ), Copy::text( 'schema.intro' ), Copy::text( 'schema.action' ), array( self::class, 'fields' ), array( self::class, 'save' ), array( self::class, 'values' ), array( self::class, 'values' ), true );
	}

	/** Use the same identity controls in setup and settings. */
	public static function fields(): void {
		foreach ( self::values() as $key => $value ) {
			Field::render(
				'site_title' === $key ? 'schema.title' : 'schema.tagline',
				'text',
				array(
					'name'     => $key,
					'value'    => $value,
					'required' => 'site_title' === $key,
				)
			);
		}
	}

	/** Keep the original Appearance address. */
	public function register_pages(): void {
		Navigation::register_page(
			'appearance',
			'identity',
			'schema.page',
			static function ( $settings ) {
				$enabled = $settings['modules'][ self::ID ];
				Field::intro( 'schema', $enabled );
				if ( $enabled ) {
					echo '<form class="mrqseo-options" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
					wp_nonce_field( 'mrqseo_identity' );
					echo '<input type="hidden" name="action" value="mrqseo_identity">';
					self::fields();
					submit_button( Copy::text( 'ui.save' ) );
					echo '</form>';
				}
			}
		);
	}

	/** Update native identity after a signed form submission. */
	public static function save(): void {
		check_admin_referer( 'mrqseo_identity' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html( Copy::text( 'ui.denied' ) ) );
		}
		$title = isset( $_POST['site_title'] ) && is_string( $_POST['site_title'] ) ? sanitize_text_field( wp_unslash( $_POST['site_title'] ) ) : '';
		if ( '' === $title || ! isset( $_POST['tagline'] ) || ! is_string( $_POST['tagline'] ) ) {
			wp_die( esc_html( Copy::text( 'schema.invalid' ) ) );
		}
		$changed = update_option( 'blogname', $title );
		if ( update_option( 'blogdescription', sanitize_text_field( wp_unslash( $_POST['tagline'] ) ) ) || $changed ) {
			Activity::log( self::ID, Copy::text( 'schema.saved' ) );
		}
		wp_safe_redirect( Navigation::url( 'identity' ) );
		exit;
	}
}
