<?php
/**
 * Offers to update links after a page address changes.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\BrokenLinks;

use FlagshipSEO\InternalLinks\Index;
use WP_Post;

/** Store one confirmation offer per old and new page address. */
final class Slug {

	/** Option holding pending offers. */
	public const OFFERS = 'mrqseo_broken_links_slug_offers';

	/** Register the slug change watcher. */
	public static function register(): void {
		add_action( 'post_updated', array( self::class, 'changed' ), 10, 3 );
	}

	/**
	 * Record an offer when a published page changes its address.
	 *
	 * @param int   $post_id Post ID.
	 * @param mixed $after   Saved post.
	 * @param mixed $before  Previous post.
	 */
	public static function changed( int $post_id, mixed $after, mixed $before ): void {
		if ( ! $after instanceof WP_Post || ! $before instanceof WP_Post || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( ! in_array( $after->post_type, Index::types(), true ) || 'publish' !== $after->post_status || 'publish' !== $before->post_status || $after->post_name === $before->post_name ) {
			return;
		}
		$old = get_permalink( $before );
		$new = get_permalink( $after );
		if ( ! is_string( $old ) || ! is_string( $new ) || '' === $old || '' === $new || untrailingslashit( $old ) === untrailingslashit( $new ) ) {
			return;
		}
		$sources = array();
		foreach ( Index::pages() as $page ) {
			if ( (int) $page->ID === $post_id ) {
				continue;
			}
			$links = get_post_meta( $page->ID, Index::META, true );
			if ( ! is_array( $links ) ) {
				continue;
			}
			foreach ( $links as $link ) {
				if ( is_array( $link ) && isset( $link['url'] ) && is_string( $link['url'] ) && untrailingslashit( $link['url'] ) === untrailingslashit( $old ) ) {
					$sources[ (int) $page->ID ] = true;
					break;
				}
			}
		}
		if ( ! $sources ) {
			return;
		}
		$offers         = self::offers();
		$key            = md5( untrailingslashit( $old ) . '|' . untrailingslashit( $new ) );
		$offers[ $key ] = array(
			'post'    => $post_id,
			'title'   => wp_strip_all_tags( get_the_title( $after ) ),
			'old'     => $old,
			'new'     => $new,
			'sources' => array_keys( $sources ),
			'time'    => time(),
		);
		$offers         = array_slice( $offers, -10, null, true );
		update_option( self::OFFERS, $offers, false );
	}

	/**
	 * Valid pending offers.
	 *
	 * @return array<string, array> Offers.
	 */
	public static function offers(): array {
		$stored = get_option( self::OFFERS, array() );
		if ( ! is_array( $stored ) ) {
			return array();
		}
		return array_filter(
			$stored,
			static fn( mixed $entry ): bool => is_array( $entry ) && isset( $entry['old'], $entry['new'], $entry['sources'] ) && is_string( $entry['old'] ) && is_string( $entry['new'] ) && is_array( $entry['sources'] )
		);
	}

	/**
	 * Apply one confirmed offer.
	 *
	 * @param string $key Offer key.
	 * @return list<array> Applied change records.
	 */
	public static function apply( string $key ): array {
		$offers = self::offers();
		if ( ! isset( $offers[ $key ] ) ) {
			return array();
		}
		$offer   = $offers[ $key ];
		$changes = array();
		foreach ( $offer['sources'] as $id ) {
			$post = get_post( (int) $id );
			if ( ! $post instanceof WP_Post || false === strpos( (string) $post->post_content, (string) $offer['old'] ) ) {
				continue;
			}
			$changes[] = array(
				'post_id'     => $post->ID,
				'original'    => (string) $offer['old'],
				'replacement' => (string) $offer['new'],
			);
		}
		$records = Rollback::apply( $changes );
		unset( $offers[ $key ] );
		update_option( self::OFFERS, $offers, false );
		if ( $records ) {
			Checker::invalidate();
		}
		return $records;
	}

	/**
	 * Remove one offer without changing pages.
	 *
	 * @param string $key Offer key.
	 */
	public static function dismiss( string $key ): bool {
		$offers = self::offers();
		if ( ! isset( $offers[ $key ] ) ) {
			return false;
		}
		unset( $offers[ $key ] );
		update_option( self::OFFERS, $offers, false );
		return true;
	}
}
