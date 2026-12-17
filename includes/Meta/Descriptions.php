<?php
/**
 * Save-triggered generation of cached post descriptions.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Meta;

use FlagshipSEO\Content_Source;
use FlagshipSEO\Sitemaps\Directory;
use WP_Post;

/** Resolves descriptions without asking the content service on a page request. */
final class Descriptions {

	/** One-post description refresh job. */
	public const JOB = 'mrqseo_generate_description';

	/**
	 * Invalidate the previous description and enqueue content extraction on save.
	 *
	 * @param int     $post_id Saved post ID.
	 * @param WP_Post $post    Saved post.
	 */
	public static function saved( int $post_id, WP_Post $post ): void {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( ! self::eligible( $post ) ) {
			delete_post_meta( $post_id, Fields::GENERATED );
			return;
		}

		$excerpt = self::excerpt( $post );
		if ( '' !== $excerpt ) {
			self::store( $post, $excerpt );
			return;
		}

		delete_post_meta( $post_id, Fields::GENERATED );
		if ( '' === Fields::get( $post, 'description' ) && ! wp_next_scheduled( self::JOB, array( $post_id ) ) ) {
			wp_schedule_single_event( time(), self::JOB, array( $post_id ) );
		}
	}

	/**
	 * Extract content in a background job and save the result for the current revision.
	 *
	 * @param int  $post_id Post whose description is being generated.
	 * @param bool $retry   Whether this job is a retry after the loopback cache expires.
	 */
	public static function generate( int $post_id, bool $retry = false ): void {
		if ( ! wp_doing_cron() ) {
			return;
		}
		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post || ! self::eligible( $post ) ) {
			return;
		}
		if ( '' !== Fields::get( $post, 'description' ) || '' !== self::excerpt_or_cache( $post ) ) {
			return;
		}

		$result = self::regenerate( $post );
		if ( 'unavailable' === $result && ! $retry ) {
			wp_schedule_single_event( time() + 6 * MINUTE_IN_SECONDS, self::JOB, array( $post_id, true ) );
		}
	}

	/**
	 * Refresh generated metadata while preserving overrides and usable prior results.
	 *
	 * @param WP_Post $post Candidate post.
	 */
	public static function regenerate( WP_Post $post ): string {
		if ( ! wp_doing_cron() || ! self::eligible( $post ) || '' !== Fields::get( $post, 'description' ) ) {
			return 'skipped';
		}
		$text = self::excerpt( $post );
		if ( '' === $text ) {
			$content = Content_Source::get_text( $post->ID );
			if ( null === $content || str_contains( $content, Directory::pending_message() ) ) {
				return 'unavailable';
			}
			$text = self::snippet( $content );
		}
		$current = get_post( $post->ID );
		if ( ! $current || self::version( $current ) !== self::version( $post ) || ! self::eligible( $current ) || '' !== Fields::get( $current, 'description' ) ) {
			return 'skipped';
		}
		self::store( $post, $text );
		$stored = get_post_meta( $post->ID, Fields::GENERATED, true );
		return ( $stored['version'] ?? null ) === self::version( $post ) && ( $stored['text'] ?? null ) === $text ? 'generated' : 'unavailable';
	}

	/**
	 * Read a manual excerpt or a current cached description for a post.
	 *
	 * @param WP_Post $post Queried post.
	 * @return string Current excerpt or generated description.
	 */
	public static function excerpt_or_cache( WP_Post $post ): string {
		$excerpt = self::excerpt( $post );
		if ( '' !== $excerpt ) {
			return $excerpt;
		}
		$cached = get_post_meta( $post->ID, Fields::GENERATED, true );
		return is_array( $cached ) && ( $cached['version'] ?? '' ) === self::version( $post ) && is_string( $cached['text'] ?? null )
			&& ! str_contains( $cached['text'], Directory::pending_message() ) ? $cached['text'] : '';
	}

	/**
	 * Shorten clean text to 155 characters, preserving words when possible.
	 *
	 * @param string $text Extracted plain text.
	 * @return string Description snippet.
	 */
	public static function snippet( string $text ): string {
		if ( mb_strlen( $text, 'UTF-8' ) <= 155 ) {
			return $text;
		}
		$head = mb_substr( $text, 0, 154, 'UTF-8' );
		$cut  = strrpos( $head, ' ' );
		if ( false !== $cut && mb_strlen( substr( $head, 0, $cut ), 'UTF-8' ) >= 130 ) {
			$head = substr( $head, 0, $cut );
		}
		return rtrim( $head ) . '…';
	}

	/**
	 * Read the saved excerpt without invoking WordPress's automatic excerpt generator.
	 *
	 * @param WP_Post $post Post with an optional excerpt.
	 * @return string Saved excerpt.
	 */
	private static function excerpt( WP_Post $post ): string {
		return Fields::text( $post->post_excerpt );
	}

	/**
	 * Check whether the saved post can supply a public description.
	 *
	 * @param WP_Post $post Post to examine.
	 * @return bool Whether it is public and unprotected.
	 */
	private static function eligible( WP_Post $post ): bool {
		return '' === $post->post_password && is_post_publicly_viewable( $post );
	}

	/**
	 * Identify the source revision represented by generated text.
	 *
	 * @param WP_Post $post Source post.
	 * @return string Modified timestamps.
	 */
	private static function version( WP_Post $post ): string {
		return $post->post_modified_gmt . '|' . $post->post_modified;
	}

	/**
	 * Persist a computed description separately from the manual override.
	 *
	 * @param WP_Post $post Source post.
	 * @param string  $text Description to store.
	 */
	private static function store( WP_Post $post, string $text ): void {
		update_post_meta(
			$post->ID,
			Fields::GENERATED,
			wp_slash(
				array(
					'version' => self::version( $post ),
					'text'    => $text,
				)
			)
		);
	}
}
