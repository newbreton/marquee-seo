<?php
/**
 * Independent, opt-in front-end cleanup controls.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\UX\Copy;

use FlagshipSEO\UX\Navigation;

use FlagshipSEO\Cleanup\Links;
use FlagshipSEO\Cleanup\Rules;
use FlagshipSEO\Module;
use FlagshipSEO\Settings;

/** Keep public cleanup separate from editor, REST and analysis requests. */
final class Cleanup implements Module {
	public const ID = 'cleanup';

	/**
	 * Site preferences.
	 *
	 * @var array
	 */
	private array $options;

	/**
	 * Shared settings store.
	 *
	 * @param Settings $settings Site settings.
	 */
	public function __construct( private Settings $settings ) {}

	/** Stable module identifier. */
	public function id(): string {
		return self::ID;
	}

	/** Module label. */
	public function label(): string {
		return Copy::text( 'cleanup.switch' );
	}

	/** Defer conditional tags until the main query is ready. */
	public function boot(): void {
		if ( ! is_admin() && ! wp_doing_ajax() && ! wp_doing_cron() ) {
			add_action( 'wp', array( $this, 'configure' ) );
		}
	}

	/** Register only explicitly enabled behavior on public WordPress requests. */
	public function configure(): void {
		if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_is_json_request() || is_preview() || is_customize_preview() ||
			is_embed() || is_trackback() || is_robots() || is_favicon() || get_query_var( 'sitemap' ) || get_query_var( 'sitemap-stylesheet' ) ) {
			return;
		}
		$this->options = $this->settings->get()['cleanup'];
		$o             = $this->options;
		if ( $o['comment_feeds'] ) {
			add_filter( 'feed_links_show_comments_feed', '__return_false', PHP_INT_MAX );
			add_filter( 'feed_links_extra_show_post_comments_feed', '__return_false', PHP_INT_MAX );
			add_filter( 'post_comments_feed_link_html', '__return_empty_string' );
		}
		if ( $o['replytocom'] || $o['attachments'] || $o['comment_feeds'] || $o['search'] ) {
			add_action( 'template_redirect', array( $this, 'route' ), 2 );
		}
		if ( $o['shortlinks'] ) {
			remove_action( 'wp_head', 'wp_shortlink_wp_head' );
			remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
		}
		if ( $o['generator'] ) {
			remove_action( 'wp_head', 'wp_generator' );
			add_filter( 'the_generator', '__return_empty_string' );
		}
		if ( is_feed() ) {
			if ( $o['rss'] && ! is_comment_feed() ) {
				add_filter( 'the_content_feed', array( $this, 'footer' ), 99 );
				if ( get_option( 'rss_use_excerpt' ) || 'rss' === get_query_var( 'feed' ) ) {
					add_filter( 'the_excerpt_rss', array( $this, 'footer' ), 99 );
				}
			}
			return;
		}
		if ( $o['rsd'] ) {
			remove_action( 'wp_head', 'rsd_link' );
		}
		if ( $o['wlw'] ) {
			remove_action( 'wp_head', 'wlwmanifest_link' );
		}
		if ( $o['emoji'] ) {
			remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
			remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
			remove_action( 'wp_print_styles', 'print_emoji_styles' );
		}
		if ( ! $o['new_tab'] && ! $o['nofollow'] && ! $o['sponsored'] && ! $o['ugc'] ) {
			return;
		}
		$links = new Links( $o, array( wp_parse_url( home_url(), PHP_URL_HOST ), wp_parse_url( site_url(), PHP_URL_HOST ) ) );
		add_filter( 'the_content', array( $links, 'rewrite' ), 99 );
		if ( $o['full_page'] ) {
			add_filter(
				'template_include',
				static function ( $template ) use ( $links ) {
					if ( $template && ! headers_sent() && isset( $_SERVER['REQUEST_METHOD'] ) && 'get' === sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) {
						self::buffer( $links );
					}
					return $template;
				},
				PHP_INT_MAX
			);
		}
	}

	/**
	 * Process a complete HTML document once. Leave streaming and file responses alone.
	 *
	 * @param Links $links Compiled external link rules.
	 */
	public static function buffer( Links $links ): void {
		ob_start(
			static function ( $body, $phase ) use ( $links ) {
				if ( ! ( $phase & PHP_OUTPUT_HANDLER_START ) || ! ( $phase & PHP_OUTPUT_HANDLER_FINAL ) || ( $phase & PHP_OUTPUT_HANDLER_CLEAN ) ) {
					return $body;
				}
				foreach ( headers_list() as $header ) {
					if ( preg_match( '/^(?:Content-Disposition|Content-Encoding|Content-Length):/i', $header ) ||
						( 0 === stripos( $header, 'Content-Type:' ) && ! preg_match( '~^Content-Type:\s*text/html(?:;|$)~i', $header ) ) ) {
						return $body;
					}
				}
				$start = strtolower( ltrim( substr( $body, 0, 512 ) ) );
				if ( ! str_starts_with( $start, '<!doctype html' ) && ! str_starts_with( $start, '<html' ) ) {
					return $body;
				}
				return $links->rewrite( $body );
			}
		);
	}

	/** Handle read requests after manual redirects and before canonical redirects. */
	public function route(): void {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		if ( ! in_array( $method, array( 'get', 'head' ), true ) || headers_sent() ) {
			return;
		}
		$o = $this->options;
		if ( ( $o['comment_feeds'] && is_comment_feed() ) ||
			( $o['search'] && is_search() && Rules::blocked( (string) get_search_query( false ), $o['patterns'] ) ) ) {
			status_header( 410 );
			nocache_headers();
			if ( 'head' === $method ) {
				exit;
			}
			wp_die( esc_html( Copy::text( 'cleanup.unavailable' ) ), esc_html( Copy::text( 'cleanup.gone' ) ), array( 'response' => 410 ) );
			return;
		}
		if ( is_feed() ) {
			return;
		}
		$target = '';
		if ( $o['attachments'] && is_attachment() ) {
			$target = $this->attachment();
		}
		if ( ! $target && $o['replytocom'] && isset( $_SERVER['REQUEST_URI'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validate the relative path without losing encoded query values.
			$target = Rules::reply_target( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		}
		if ( $target && wp_validate_redirect( $target, '' ) && wp_safe_redirect( $target, 301, 'Flagship SEO' ) ) {
			exit;
		}
	}

	/** Choose a public parent or a WordPress-approved media URL. */
	private function attachment(): string {
		$post = get_queried_object();
		if ( ! $post instanceof \WP_Post || 'attachment' !== $post->post_type || '' !== $post->post_password || 'publish' !== get_post_status( $post ) ) {
			return '';
		}
		$parent = $post->post_parent ? get_post( $post->post_parent ) : null;
		if ( $parent && ( '' !== $parent->post_password || ! is_post_publicly_viewable( $parent ) || 'attachment' === $parent->post_type ) ) {
			return '';
		}
		$url = 'parent' === $this->options['attachments'] && $parent ? get_permalink( $parent ) : wp_get_attachment_url( $post->ID );
		if ( ! $url || untrailingslashit( $url ) === untrailingslashit( (string) get_attachment_link( $post->ID ) ) ||
			apply_filters( 'mrqseo_sitemap_is_redirected', false, $url ) ) {
			return '';
		}
		return $url;
	}

	/**
	 * Append a single escaped attribution to each syndicated post.
	 *
	 * @param string $content Feed item body.
	 */
	public function footer( string $content ): string {
		$url = get_permalink();
		if ( ! $url || post_password_required() || str_contains( $content, 'class="mrqseo-attribution"' ) ) {
			return $content;
		}
		$template = $this->options['footer'];
		if ( '' === $template ) {
			/* translators: Keep the %post_link% and %site_name% tokens intact. */
			$template = Copy::text( 'cleanup.credit' );
		}
		$title  = get_the_title();
		$tokens = array(
			'%post_link%' => '<a href="' . esc_url( $url ) . '">' . esc_html( $title ? $title : $url ) . '</a>',
			'%site_name%' => esc_html( get_bloginfo( 'name' ) ),
		);
		return $content . "\n" . '<p class="mrqseo-attribution">' . strtr( esc_html( $template ), $tokens ) . '</p>';
	}

	/** Register admin navigation even when the feature is paused. */
	public function register_pages(): void {
		Navigation::register_page( 'technical', 'cleanup', 'cleanup.page', static fn( $s ) => \FlagshipSEO\Cleanup\Controls::render( $s['cleanup'], $s['modules']['cleanup'] ), 'advanced' );
	}
}
