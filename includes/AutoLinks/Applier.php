<?php
/**
 * Render-time automatic links filter, cache and preview.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\AutoLinks;

use FlagshipSEO\Content_Source;
use WP_Post;

/** Apply saved rules to the_content only and keep per-post results by modified time. */
final class Applier {

	/** One cached filtered copy per post. */
	private const CACHE = 'mrqseo_auto_links_';

	/**
	 * Avoid recursion while the preview reads its own content.
	 *
	 * @var bool
	 */
	private static bool $previewing = false;

	/** Register the render filter and cache cleanup. */
	public static function register(): void {
		add_filter( 'the_content', array( self::class, 'filter' ), 20 );
		add_action( 'mrqseo_content_changed', array( self::class, 'invalidate' ), 10, 2 );
	}

	/**
	 * Insert links into rendered post content without saving any change.
	 *
	 * @param mixed $content Rendered content.
	 * @return mixed Content.
	 */
	public static function filter( mixed $content ): mixed {
		if ( ! is_string( $content ) || '' === $content || self::$previewing || is_admin() || is_feed() || is_embed() || wp_doing_cron() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return $content;
		}
		$post = get_post();
		if ( ! $post instanceof WP_Post || '' !== $post->post_password || ! is_post_publicly_viewable( $post ) || ! Options::enabled() ) {
			return $content;
		}
		$settings = Options::current();
		if ( empty( $settings['rules'] ) ) {
			return $content;
		}
		$self_url = (string) get_permalink( $post );
		$stamp    = self::stamp( $post, $settings, $self_url );
		$hash     = md5( $content );
		$key      = self::CACHE . $post->ID;
		$cached   = get_transient( $key );
		if ( is_array( $cached ) && ( $cached['version'] ?? '' ) === $stamp && ( $cached['hash'] ?? '' ) === $hash && is_string( $cached['html'] ?? null ) ) {
			return $cached['html'];
		}
		$result = Matcher::apply( $content, $settings, $self_url );
		set_transient(
			$key,
			array(
				'version' => $stamp,
				'hash'    => $hash,
				'html'    => $result['html'],
			),
			DAY_IN_SECONDS
		);
		return $result['html'];
	}

	/**
	 * Version stamp from the post's modified time and current rule settings.
	 *
	 * @param WP_Post $post     Post.
	 * @param array   $settings Normalized settings.
	 * @param string  $self_url Current permalink.
	 */
	private static function stamp( WP_Post $post, array $settings, string $self_url ): string {
		$settings['source'] = $self_url;
		$settings['home']   = home_url( '/' );
		foreach ( $settings['rules'] as $rule ) {
			if ( ctype_digit( $rule['target'] ) ) {
				// Slot zero holds the generation shared by all numeric destinations.
				$generation = get_transient( self::CACHE . '0' );
				if ( false === $generation ) {
					$generation = wp_generate_uuid4();
					set_transient( self::CACHE . '0', $generation, DAY_IN_SECONDS );
				}
				$settings['generation'] = $generation;
				break;
			}
		}
		return $post->post_modified_gmt . '|' . $post->post_modified . '|' . md5( (string) wp_json_encode( $settings ) );
	}

	/** Refresh numeric links after post changes, including changes to parent paths. */
	public static function reset_targets(): void {
		delete_transient( self::CACHE . '0' );
	}

	/**
	 * Remove the cached copy after a content change.
	 *
	 * @param int   $post_id Changed post.
	 * @param mixed $post    Optional post object.
	 */
	public static function invalidate( int $post_id, mixed $post = null ): void {
		unset( $post );
		delete_transient( self::CACHE . $post_id );
	}

	/**
	 * Show where saved rules would add links on one page.
	 *
	 * @param int   $post_id  Page to inspect.
	 * @param array $settings Normalized settings.
	 * @return list<array>|null Matches, or null while content is unavailable.
	 */
	public static function preview( int $post_id, array $settings ): ?array {
		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post || ! is_post_publicly_viewable( $post ) || '' !== $post->post_password ) {
			return null;
		}
		if ( empty( $settings['rules'] ) ) {
			return array();
		}
		self::$previewing = true;
		try {
			$html = Content_Source::get_html( $post_id, 0, true );
		} finally {
			self::$previewing = false;
		}
		if ( null === $html ) {
			return null;
		}
		return Matcher::apply( $html, $settings, (string) get_permalink( $post ) )['matches'];
	}
}
