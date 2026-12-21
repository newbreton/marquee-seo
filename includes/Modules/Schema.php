<?php
/**
 * Describe the site using its existing public WordPress identity.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\Head;
use FlagshipSEO\Module;
use FlagshipSEO\Schema\Builder;
use FlagshipSEO\Schema\Controls;
use FlagshipSEO\Schema\Editor;
use FlagshipSEO\Schema\Entities;
use FlagshipSEO\Schema\Wizard;
use FlagshipSEO\Settings;
use FlagshipSEO\UX\Activity;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Navigation;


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
		add_action( 'init', array( Entities::class, 'register' ) );
		add_action( 'mrqseo_register_wizard_steps', array( Wizard::class, 'register' ) );
		add_action( 'mrqseo_editor_schema', array( Editor::class, 'render' ) );
		add_action( 'mrqseo_editor_save', array( Editor::class, 'save' ), 10, 2 );
	}

	/** Register homepage and singular page schema output when visible. */
	public function register_head(): void {
		if ( is_feed() || is_embed() || is_preview() || ! get_option( 'blog_public' ) || $this->conflicts->active_plugins() ) {
			return;
		}
		$page = get_queried_object();
		$ok   = ! is_singular() || ( $page instanceof \WP_Post && is_post_publicly_viewable( $page ) && '' === $page->post_password );
		if ( is_front_page() && ! is_paged() && $ok ) {
			Head::register( array( self::class, 'output' ) );
		}
		if ( is_singular() && $ok ) {
			Head::register( array( self::class, 'post_output' ) );
		}
	}

	/**
	 * Output template or custom schema for a singular page.
	 *
	 * @param array $existing Inspected head.
	 */
	public static function post_output( array $existing ): void {
		if ( isset( $existing['schema'] ) ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post instanceof \WP_Post || ! is_post_publicly_viewable( $post ) || '' !== $post->post_password ) {
			return;
		}
		$settings = Settings::site()->get();
		if ( empty( $settings['modules'][ self::ID ] ) ) {
			return;
		}
		foreach ( Builder::objects( $post, $settings ) as $object ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Builder::encode encodes JSON safely for a script element.
			echo Builder::encode( $object );
		}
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
		$icon         = get_site_icon_url();
		if ( $icon ) {
			$data['image'] = esc_url_raw( $icon );
		}
		$profile = get_option( 'mrqseo_profile', array() );
		if ( ! empty( $profile['owner'] ) || ! empty( $profile['logo'] ) || ! empty( $profile['links'] ) ) {
			$publisher = array(
				'@type' => match ( $profile['owner'] ?? '' ) {
					'person' => 'Person',
					'organization' => 'Organization',
					default => 'Thing',
				},
				'name'  => $data['name'],
			);
			if ( ! empty( $profile['logo'] ) ) {
				$url = wp_get_attachment_image_url( $profile['logo'], 'full' );
				if ( $url ) {
					$publisher['logo'] = esc_url_raw( $url );
				}
			}
			if ( ! empty( $profile['links'] ) ) {
				$publisher['sameAs'] = $profile['links'];
			}
			if ( 'Thing' === $publisher['@type'] ) {
				unset( $publisher['@type'], $publisher['name'] );
				$data += $publisher;
			} else {
				$data['publisher'] = $publisher;
			}
		}
		if ( '' !== $values['tagline'] ) {
			$data['description'] = wp_specialchars_decode( $values['tagline'], ENT_QUOTES );
		}
		/** Allow enabled modules to extend the site description before encoding. */
		$data = apply_filters( 'mrqseo_site_schema', $data );
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>';
	}

	/** Native defaults for both forms. */
	public static function values(): array {
		return array(
			'site_title' => trim( wp_strip_all_tags( (string) get_option( 'blogname' ) ) ),
			'tagline'    => trim( wp_strip_all_tags( (string) get_option( 'blogdescription' ) ) ),
		);
	}

	/** Use the same identity controls in setup and settings. */
	public static function fields(): void {
		$icon = get_site_icon_url( 64 );
		if ( $icon ) {
			echo '<p><img width="64" height="64" src="' . esc_url( $icon ) . '" alt="' . esc_attr( Copy::text( 'schema.icon' ) ) . '"></p>';
		}
		echo '<p>' . esc_html( Copy::text( is_multi_author() ? 'schema.many' : 'schema.single' ) ) . '</p>';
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
		Navigation::register_page(
			'appearance',
			'schema-templates',
			'schema.templates-page',
			static function ( array $settings ): void {
				Controls::render( $settings );
			},
			'advanced'
		);
	}

	/** Update native identity after a signed form submission. */
	public static function save(): void {
		check_admin_referer( 'mrqseo_identity' );
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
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
