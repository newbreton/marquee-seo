<?php
/**
 * Social image resolution and background extraction.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Social;

use FlagshipSEO\Content_Source;
use FlagshipSEO\Html;
use FlagshipSEO\Meta\Fields;
use WP_Http;
use WP_Post;

/** Resolves the first usable image in priority order. */
final class Images {
	/** Cache of the first image from rendered content. */
	public const CACHE = '_mrqseo_social_content_image';

	/** Single-post refresh hook. */
	public const JOB = 'mrqseo_refresh_social_image';

	/**
	 * Resolve the first usable candidate in the supplied priority order.
	 *
	 * @param callable ...$candidates Lazy image sources.
	 * @return array|null Image URL and known dimensions.
	 */
	public static function first( callable ...$candidates ): ?array {
		foreach ( $candidates as $candidate ) {
			$image = $candidate();
			if ( ! empty( $image['url'] ) ) {
				return $image;
			}
		}
		return null;
	}

	/**
	 * Read a WordPress image attachment and its dimensions.
	 *
	 * @param int $id Attachment ID.
	 * @return array|null Attachment image descriptor.
	 */
	public static function attachment( int $id ): ?array {
		$info = $id && wp_attachment_is_image( $id ) ? wp_get_attachment_image_src( $id, 'full' ) : false;
		$url  = $info ? Fields::url( $info[0] ) : '';
		return '' === $url ? null : array(
			'url'    => $url,
			'width'  => (int) $info[1],
			'height' => (int) $info[2],
		);
	}

	/**
	 * Read image candidates in their published priority order.
	 *
	 * @param WP_Post|null $post     Queried post, if applicable.
	 * @param int          $override Social attachment override.
	 * @param int          $default_id Site default attachment.
	 * @return array|null Selected image descriptor.
	 */
	public static function resolve( ?WP_Post $post, int $override, int $default_id ): ?array {
		return self::first(
			static fn () => self::attachment( $override ),
			static fn () => $post ? self::attachment( (int) get_post_thumbnail_id( $post ) ) : null,
			static fn () => $post ? self::content( $post ) : null,
			static fn () => self::attachment( $default_id )
		);
	}

	/**
	 * Read the cached content image or queue background extraction.
	 *
	 * @param WP_Post $post Source post.
	 * @return array|null Cached image.
	 */
	private static function content( WP_Post $post ): ?array {
		$cached = get_post_meta( $post->ID, self::CACHE, true );
		if ( is_array( $cached ) && self::version( $post ) === ( $cached['version'] ?? '' ) ) {
			if ( isset( $cached['image'] ) || ! empty( $cached['checked'] ) || ( $cached['retry_after'] ?? 0 ) > time() ) {
				return $cached['image'] ?? null;
			}
			// Older empty results cannot distinguish a failed read from an image-free post.
		}
		self::schedule( $post->ID, $post );
		return null;
	}

	/**
	 * Clear only the derived image, preserving manual and featured images.
	 *
	 * @param int     $id   Changed post ID.
	 * @param WP_Post $post Changed post.
	 */
	public static function changed( int $id, WP_Post $post ): void {
		delete_post_meta( $id, self::CACHE );
		self::schedule( $id, $post );
	}

	/**
	 * Queue refresh for a publicly viewable unprotected post.
	 *
	 * @param int     $id   Post ID.
	 * @param WP_Post $post Saved post.
	 */
	public static function schedule( int $id, WP_Post $post ): void {
		if ( '' === $post->post_password && is_post_publicly_viewable( $post ) && ! wp_next_scheduled( self::JOB, array( $id ) ) && ! wp_next_scheduled( self::JOB, array( $id, true ) ) ) {
			wp_schedule_single_event( time(), self::JOB, array( $id ) );
		}
	}

	/**
	 * Extract and cache the first content image in WP-Cron.
	 *
	 * @param int  $id    Post ID.
	 * @param bool $retry Whether the job is a retry after the loopback miss cache expires.
	 */
	public static function refresh( int $id, bool $retry = false ): void {
		if ( ! wp_doing_cron() ) {
			return;
		}
		$post = get_post( $id );
		if ( ! $post instanceof WP_Post || '' !== $post->post_password || ! is_post_publicly_viewable( $post ) ) {
			return;
		}
		$html  = Content_Source::get_html( $id );
		$image = null === $html ? null : Html::first_image( $html );
		if ( null === $html ) {
			$next = time() + ( $retry ? HOUR_IN_SECONDS : 6 * MINUTE_IN_SECONDS );
			update_post_meta(
				$id,
				self::CACHE,
				array(
					'version'     => self::version( $post ),
					'retry_after' => $next,
				)
			);
			if ( ! $retry ) {
				wp_schedule_single_event( $next, self::JOB, array( $id, true ) );
			}
			return;
		}
		if ( $image ) {
			$image['url'] = Fields::url( WP_Http::make_absolute_url( $image['url'], (string) get_permalink( $post ) ) );
			$image        = '' === $image['url'] ? null : $image;
		}
		if ( $image && ( ! $image['width'] || ! $image['height'] ) ) {
			$attachment = self::attachment( attachment_url_to_postid( $image['url'] ) );
			if ( $attachment && $image['url'] === $attachment['url'] ) {
				$image = $attachment;
			}
		}
		update_post_meta(
			$id,
			self::CACHE,
			wp_slash(
				array(
					'version' => self::version( $post ),
					'checked' => true,
					'image'   => $image,
				)
			)
		);
	}

	/**
	 * Identify the cached source revision.
	 *
	 * @param WP_Post $post Source post.
	 * @return string Modified timestamps.
	 */
	private static function version( WP_Post $post ): string {
		return $post->post_modified_gmt . '|' . $post->post_modified;
	}
}
