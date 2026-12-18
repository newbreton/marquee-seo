<?php
/**
 * Save-triggered analysis of one rendered page.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Analysis;

use FlagshipSEO\Background\Manager;
use FlagshipSEO\Content_Source;
use FlagshipSEO\Editor\Focus;
use FlagshipSEO\Settings;
use FlagshipSEO\Sitemaps\Directory;
use WP_Post;

/** All expensive work, including Content_Source reads, runs inside WP-Cron. */
final class Worker {
	public const JOB     = 'mrqseo_analyze_post';
	public const RESULT  = '_mrqseo_analysis_result';
	public const PENDING = '_mrqseo_analysis_pending';
	public const IGNORED = '_mrqseo_analysis_ignored';

	/**
	 * Coalesce saves and invalidate any worker already reading an older revision.
	 *
	 * @param int $id Post ID.
	 */
	public static function queue( int $id ): bool {
		$post = get_post( $id );
		if ( ! $post || ! is_post_type_viewable( $post->post_type ) || in_array( $post->post_status, array( 'trash', 'auto-draft', 'inherit' ), true ) || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) ) {
			return false;
		}
		$token = array(
			'revision' => wp_generate_uuid4(),
			'editor'   => get_current_user_id(),
		);
		update_post_meta( $id, self::PENDING, $token );
		if ( ! Manager::schedule( self::JOB, array( $id ) ) ) {
			delete_post_meta( $id, self::PENDING, $token );
			return false;
		}
		return true;
	}

	/**
	 * Include REST and editor updates made after the original save hook.
	 *
	 * @param mixed  $meta_id Metadata identifier.
	 * @param int    $id Post ID.
	 * @param string $key Metadata name.
	 */
	public static function changed( $meta_id, int $id, string $key ): void {
		if ( in_array( $key, array( Focus::KEYPHRASES, '_mrqseo_title', '_mrqseo_description' ), true ) ) {
			self::queue( $id );
		}
	}

	/**
	 * Store no warnings when the shared content source cannot provide content.
	 *
	 * @param int      $id Post ID.
	 * @param Settings $settings Site configuration.
	 */
	public static function run( int $id, Settings $settings ): void {
		if ( ! wp_doing_cron() ) {
			return;
		}
		$token = get_post_meta( $id, self::PENDING, true );
		$post  = get_post( $id );
		if ( ! $post || ! $token ) {
			return;
		}
		$pictures = array();
		$rows     = array();
		$values   = array();
		try {
			$eligible = is_post_publicly_viewable( $post ) || in_array( $post->post_status, array( 'draft', 'pending' ), true );
			$html     = $eligible && '' === $post->post_password ? Content_Source::get_html( $id, (int) $token['editor'] ) : null;
			if ( null !== $html && ! str_contains( $html, Directory::pending_message() ) ) {
				$doc = Document::read( $html, (string) get_permalink( $post ) );
				foreach ( array_unique( $doc['picture_urls'] ) as $src ) {
					$attachment = attachment_url_to_postid( $src );
					if ( $attachment && wp_get_attachment_url( $attachment ) === $src && ! metadata_exists( 'post', $attachment, \FlagshipSEO\Images\Templates::ALT ) ) {
						$pictures[] = $attachment;
					}
				}
				$values    = Index::values( $post, $settings, $doc['head'] );
				$thumbnail = get_post_thumbnail_id( $id );
				$image     = $thumbnail ? wp_get_attachment_metadata( $thumbnail ) : array();
				$rows      = Report::build(
					$doc,
					$values + array(
						'phrase'                => Focus::get( $post )['primary'],
						'slug'                  => $post->post_name,
						'width'                 => absint( $image['width'] ?? 0 ),
						'locale'                => get_locale(),
						'duplicate_title'       => Index::duplicate( $id, 'title', $values['title'] ),
						'duplicate_description' => Index::duplicate( $id, 'description', $values['description'] ),
					)
				);
			}
		} catch ( \Throwable $failure ) {
			// A rendering filter can fail. Never turn that failure into content warnings.
			$rows = array();
		}
		wp_cache_delete( $id, 'post_meta' );
		if ( get_post_meta( $id, self::PENDING, true ) !== $token ) {
			// A same-second save can invalidate a loopback while it is in flight.
			Content_Source::expire( $post );
			return;
		}
		Index::sync( $post, $values );
		$report = array(
			'time'     => time(),
			'checks'   => $rows,
			'pictures' => $rows ? $pictures : array(),
			'modified' => $post->post_modified_gmt,
		);
		update_post_meta( $id, self::RESULT, wp_slash( $report ) );
		delete_post_meta( $id, self::PENDING, $token );
	}
}
