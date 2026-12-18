<?php
/**
 * Shared rendered content source for analysis.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO;

use WP_Post;

/** Reads WordPress content and caches rendered pages when a loopback is needed. */
final class Content_Source {

	/** The single-post cache refresh job. */
	public const FETCH_HOOK = 'mrqseo_fetch_rendered_content';

	/** Track the current external-cache transient for targeted cleanup. */
	public const CACHE_KEY = '_mrqseo_html_cache_key';

	/**
	 * Observe metadata writes without reading or decoding third-party values.
	 *
	 * @param mixed  $meta_id Metadata identifier or identifiers.
	 * @param int    $post_id Post identifier.
	 * @param string $key     Changed key.
	 */
	public static function metadata_changed( $meta_id, int $post_id, string $key ): void {
		if ( str_starts_with( $key, '_mrqseo_' ) || str_starts_with( $key, 'mrqseo_' ) ||
			str_starts_with( $key, '_oembed_' ) || in_array( $key, array( '_edit_lock', '_edit_last' ), true ) ||
			doing_filter( 'the_content' ) ) {
			return;
		}

		// Anonymous page views can update counters, including during a loopback.
		$reading = ! is_admin() && ! wp_doing_cron() && ! is_user_logged_in()
			&& isset( $_SERVER['REQUEST_METHOD'] ) && in_array( $_SERVER['REQUEST_METHOD'], array( 'GET', 'HEAD' ), true );
		if ( apply_filters( 'mrqseo_content_meta_affects_render', ! $reading, $key, $post_id ) ) {
			self::invalidate( $post_id );
		}
	}

	/**
	 * Notify consumers after a save, including changes with no new timestamp.
	 *
	 * @param int $post_id Changed post.
	 */
	public static function invalidate( int $post_id ): void {
		$post = $post_id > 0 ? get_post( $post_id ) : null;
		if ( ! $post || ! is_post_type_viewable( $post->post_type ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		self::expire( $post );
		do_action( 'mrqseo_content_changed', $post_id, $post );
	}

	/**
	 * Expire the current version for an explicit refresh.
	 *
	 * @param WP_Post $post Edited post.
	 */
	public static function expire( WP_Post $post ): void {
		delete_transient( self::cache_key( $post ) );
	}

	/**
	 * Identify one published revision.
	 *
	 * @param WP_Post $post Source post.
	 */
	private static function cache_key( WP_Post $post ): string {
		return 'mrqseo_html_' . $post->ID . '_' . md5( $post->post_modified_gmt . '|' . $post->post_modified );
	}

	/** Maximum response body size, in bytes. */
	private const MAX_BYTES = 2 * 1024 * 1024;

	/** Register the background job with WordPress. */
	public static function register(): void {
		add_action( self::FETCH_HOOK, array( self::class, 'refresh' ) );
		add_action(
			'set_object_terms',
			static function ( $post_id, $terms, $ids, $taxonomy ) {
				if ( is_taxonomy_viewable( $taxonomy ) ) {
					self::invalidate( $post_id );
				}
			},
			10,
			4
		);
		add_action( 'wp_after_insert_post', array( self::class, 'invalidate' ) );
		add_action( 'mrqseo_invalidate_content', array( self::class, 'invalidate' ) );
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
			add_action( $hook, array( self::class, 'metadata_changed' ), 10, 3 );
		}
		add_action( 'before_delete_post', array( self::class, 'forget' ) );
	}

	/**
	 * Remove a tracked transient without flushing unrelated object cache data.
	 *
	 * @param int $post_id Source post.
	 */
	public static function forget( int $post_id ): void {
		$key = get_post_meta( $post_id, self::CACHE_KEY, true );
		if ( is_string( $key ) && preg_match( '/^mrqseo_html_' . $post_id . '_[a-f0-9]{32}$/D', $key ) ) {
			delete_transient( $key );
		}
	}

	/**
	 * Warm the cache from a scheduled WP-Cron job.
	 *
	 * @param int $post_id Post to refresh.
	 */
	public static function refresh( int $post_id ): void {
		if ( wp_doing_cron() ) {
			self::get_html( $post_id );
		}
	}

	/**
	 * Return rendered HTML, or null while it is unavailable.
	 *
	 * @param int $post_id Post to read.
	 * @param int $editor_id Editor who queued a saved draft. Rechecked in cron without switching users.
	 * @return string|null Filtered post HTML or the rendered permalink response.
	 */
	public static function get_html( int $post_id, int $editor_id = 0 ): ?string {
		$item = $post_id > 0 ? get_post( $post_id ) : null;
		if ( ! $item instanceof WP_Post || post_password_required( $item ) || doing_filter( 'the_content' ) ) {
			return null;
		}

		$public = is_post_publicly_viewable( $item );
		$draft  = ! $public && $editor_id > 0 && wp_doing_cron()
			&& in_array( $item->post_status, array( 'draft', 'pending' ), true )
			&& user_can( $editor_id, 'edit_post', $post_id ) && user_can( $editor_id, 'read_post', $post_id );
		if ( ! $public && ! $draft && ! current_user_can( 'read_post', $post_id ) ) {
			return null;
		}

		$directory = false;
		$filtered  = self::filter_content( $item, $directory );
		$fallback  = Html::has_content( $filtered ) ? $filtered : null;

		// Never fetch private previews or reintroduce a suppressed sitemap.
		if ( $directory || ! $public || '' !== $item->post_password ) {
			return $fallback;
		}

		$key    = self::cache_key( $item );
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached['html'] ?? $fallback;
		}

		if ( ! wp_doing_cron() ) {
			if ( null === $fallback && ! wp_next_scheduled( self::FETCH_HOOK, array( $post_id ) ) ) {
				wp_schedule_single_event( time(), self::FETCH_HOOK, array( $post_id ) );
			}
			return $fallback;
		}

		// A valid fragment can be only part of the published layout.
		if ( null !== $fallback && ! apply_filters( 'mrqseo_verify_rendered_content', true, $post_id, $filtered ) ) {
			return $fallback;
		}
		$html = self::fetch_permalink( $item );
		if ( wp_using_ext_object_cache() ) {
			self::forget( $post_id );
			update_post_meta( $post_id, self::CACHE_KEY, $key );
		}
		set_transient( $key, array( 'html' => $html ), null === $html ? 5 * MINUTE_IN_SECONDS : DAY_IN_SECONDS );
		return $html ?? $fallback;
	}

	/**
	 * Return filtered post content without scheduling or making a loopback request.
	 *
	 * @param WP_Post $post Post to render locally.
	 */
	public static function filtered_html( WP_Post $post ): string {
		if ( post_password_required( $post ) ) {
			return '';
		}
		$directory = false;
		$filtered  = self::filter_content( $post, $directory );
		return $directory || ! Html::has_content( $filtered ) ? '' : $filtered;
	}

	/**
	 * Return plain text from the rendered content, or null if it has no text.
	 *
	 * @param int $post_id Post to read.
	 * @return string|null Extracted plain text.
	 */
	public static function get_text( int $post_id ): ?string {
		$html = self::get_html( $post_id );
		return null === $html ? null : Html::text( $html );
	}

	/**
	 * Run content filters with the requested post available to blocks and shortcodes.
	 *
	 * @param WP_Post $item Post whose content is being rendered.
	 * @param bool    $directory Whether we suppressed the sitemap shortcode.
	 * @return string Filtered content.
	 */
	private static function filter_content( WP_Post $item, bool &$directory ): string {
		$previous = $GLOBALS['post'] ?? null;
		$block    = static fn() => new \WP_Error( 'mrqseo_analysis_http', \FlagshipSEO\UX\Copy::text( 'ui.http-off' ) );
		$skip     = static function ( $output, $tag ) use ( &$directory ) {
			if ( 'mrqseo_sitemap' === $tag ) {
				$directory = true;
				return '';
			}
			return $output;
		};
		// Avoid poisoning WordPress's oEmbed cache with blocked network failures.
		$embeds = array();
		if ( isset( $GLOBALS['wp_embed'] ) ) {
			foreach ( array( 'run_shortcode', 'autoembed' ) as $method ) {
				$callback = array( $GLOBALS['wp_embed'], $method );
				if ( remove_filter( 'the_content', $callback, 8 ) ) {
					$embeds[] = $callback;
				}
			}
		}
		add_filter( 'pre_http_request', $block, PHP_INT_MAX );
		add_filter( 'pre_do_shortcode_tag', $skip, PHP_INT_MAX, 2 );
		// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited -- Restore the caller's post after filtering.
		$GLOBALS['post'] = $item;
		try {
			$html = apply_filters( 'the_content', $item->post_content );
			return is_string( $html ) ? $html : '';
		} finally {
			remove_filter( 'pre_http_request', $block, PHP_INT_MAX );
			remove_filter( 'pre_do_shortcode_tag', $skip, PHP_INT_MAX );
			foreach ( $embeds as $callback ) {
				add_filter( 'the_content', $callback, 8 );
			}
			if ( null === $previous ) {
				unset( $GLOBALS['post'] );
			} else {
				$GLOBALS['post'] = $previous;
			}
		}
		// phpcs:enable WordPress.WP.GlobalVariablesOverride.Prohibited
	}

	/**
	 * Fetch an anonymous HTML response from a same-origin permalink.
	 *
	 * @param WP_Post $item Published post with a public permalink.
	 * @return string|null Rendered page when available.
	 */
	private static function fetch_permalink( WP_Post $item ): ?string {
		$url = get_permalink( $item );
		if ( ! $url || ! self::is_local_url( $url ) ) {
			return null;
		}

		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 5,
				'redirection'         => 0,
				'limit_response_size' => self::MAX_BYTES,
			)
		);
		if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}

		$header = wp_remote_retrieve_header( $response, 'content-type' );
		if ( ! is_string( $header ) ) {
			return null;
		}
		$type = strtolower( trim( explode( ';', $header, 2 )[0] ) );
		if ( ! in_array( $type, array( 'text/html', 'application/xhtml+xml' ), true ) ) {
			return null;
		}

		$html = wp_remote_retrieve_body( $response );
		return strlen( $html ) < self::MAX_BYTES && Html::has_content( $html ) ? $html : null;
	}

	/**
	 * Compare the permalink origin with the current site's public origin.
	 *
	 * @param string $url Permalink returned by WordPress.
	 * @return bool Whether the URL has the same scheme, host, and port.
	 */
	private static function is_local_url( string $url ): bool {
		$target = wp_parse_url( $url );
		$site   = wp_parse_url( home_url( '/' ) );
		$scheme = strtolower( $target['scheme'] ?? '' );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || strtolower( $site['scheme'] ?? '' ) !== $scheme ) {
			return false;
		}

		$port = 'https' === $scheme ? 443 : 80;
		return isset( $target['host'], $site['host'] ) &&
			! isset( $target['user'] ) && ! isset( $target['pass'] ) &&
			0 === strcasecmp( $target['host'], $site['host'] ) &&
			( $target['port'] ?? $port ) === ( $site['port'] ?? $port );
	}
}
