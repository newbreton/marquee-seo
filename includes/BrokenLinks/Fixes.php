<?php
/**
 * Broken link previews and fixes.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\BrokenLinks;

use FlagshipSEO\InternalLinks\Index;
use FlagshipSEO\Redirects\Rules;
use FlagshipSEO\Settings;
use FlagshipSEO\UX\Activity;
use FlagshipSEO\UX\Copy;
use WP_Post;

/** Preview and apply forwarding rules and exact post content replacements. */
final class Fixes {

	/**
	 * Preview the pages affected by one broken URL.
	 *
	 * @param string $url       Broken address.
	 * @param int    $source_id Optional single page.
	 * @return list<array> Preview rows.
	 */
	public static function preview( string $url, int $source_id = 0 ): array {
		$entries = Checker::entries_for( $url );
		$map     = array();
		foreach ( $entries as $entry ) {
			$post_id = (int) ( $entry['source_id'] ?? 0 );
			if ( $source_id > 0 && $post_id !== $source_id ) {
				continue;
			}
			$post = get_post( $post_id );
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			$count           = '' !== $url ? substr_count( (string) $post->post_content, $url ) : 0;
			$map[ $post_id ] = array(
				'post_id'     => $post_id,
				'title'       => wp_strip_all_tags( get_the_title( $post ) ),
				'edit'        => (string) get_edit_post_link( $post, 'raw' ),
				'url'         => (string) $entry['source_url'],
				'occurrences' => $count,
				'editable'    => $count > 0 && current_user_can( 'edit_post', $post_id ),
				'external'    => ! empty( $entry['external'] ),
			);
		}
		return array_values( $map );
	}

	/**
	 * Whether a local address can become a forwarding rule source.
	 *
	 * @param string $url Address.
	 */
	public static function redirect_allowed( string $url ): bool {
		$path = Rules::path( $url, home_url( '/' ) );
		return null !== $path && '/' !== $path;
	}

	/**
	 * Add or replace a forwarding rule for a broken address.
	 *
	 * @param string $original    Broken address.
	 * @param string $replacement New address.
	 */
	public static function redirect( string $original, string $replacement ): bool {
		$source = Rules::path( $original, home_url( '/' ) );
		$target = Rules::path( $replacement, home_url( '/' ) );
		if ( null === $source || null === $target || '/' === $source || $source === $target ) {
			return false;
		}
		$raw = get_option( Settings::OPTION );
		if ( ! is_array( $raw ) ) {
			return false;
		}
		$source_key           = Rules::key( $source );
		$before               = Rules::normalize( $raw['redirects'] ?? array() );
		$rules                = $before;
		$rules[ $source_key ] = array(
			'source'  => $source,
			'target'  => $target,
			'code'    => 301,
			'enabled' => true,
		);
		$rules                = Rules::normalize( array_values( $rules ) );
		if ( empty( $rules[ $source_key ] ) || true !== $rules[ $source_key ]['enabled'] || $target !== $rules[ $source_key ]['target'] ) {
			return false;
		}
		$raw['redirects'] = $rules;
		update_option( Settings::OPTION, $raw );
		$check  = get_option( Settings::OPTION );
		$stored = Rules::normalize( is_array( $check ) ? ( $check['redirects'] ?? array() ) : array() );
		if ( ! isset( $stored[ $source_key ] ) || $stored[ $source_key ] !== $rules[ $source_key ] ) {
			return false;
		}
		Activity::log(
			'broken-links',
			Copy::text( 'broken-links.redirected' ),
			'broken_redirect',
			array(
				'source' => $source_key,
				'before' => $before[ $source_key ] ?? null,
				'after'  => $stored[ $source_key ],
			)
		);
		Checker::invalidate();
		return true;
	}

	/**
	 * Replace a broken address in editable post content.
	 *
	 * @param string $original    Broken address.
	 * @param string $replacement New address.
	 * @param array  $post_ids    Optional page IDs; empty means every matching editable page.
	 * @return list<array> Applied change records.
	 */
	public static function replace( string $original, string $replacement, array $post_ids = array() ): array {
		if ( '' === $original || '' === $replacement || $original === $replacement ) {
			return array();
		}
		if ( ! $post_ids ) {
			foreach ( Checker::entries_for( $original ) as $entry ) {
				$post_ids[] = (int) ( $entry['source_id'] ?? 0 );
			}
		}
		$post_ids = array_values( array_unique( array_filter( array_map( 'intval', $post_ids ) ) ) );
		$changes  = array();
		foreach ( $post_ids as $id ) {
			$post = get_post( $id );
			if ( ! $post instanceof WP_Post || ! current_user_can( 'edit_post', $post->ID ) ) {
				continue;
			}
			if ( false === strpos( (string) $post->post_content, $original ) ) {
				continue;
			}
			$changes[] = array(
				'post_id'     => $post->ID,
				'original'    => $original,
				'replacement' => $replacement,
			);
		}
		$records = Rollback::apply( $changes );
		if ( $records ) {
			Checker::invalidate();
		}
		return $records;
	}

	/**
	 * Pages where the broken address is stored outside normal post content.
	 *
	 * @param string $original Broken address.
	 * @return list<array{post_id: int, title: string, edit: string}> Report-only pages.
	 */
	public static function report_only( string $original ): array {
		$seen = array();
		$list = array();
		foreach ( Checker::entries_for( $original ) as $entry ) {
			$post_id = (int) ( $entry['source_id'] ?? 0 );
			if ( isset( $seen[ $post_id ] ) ) {
				continue;
			}
			$seen[ $post_id ] = true;
			$post             = get_post( $post_id );
			if ( ! $post instanceof WP_Post || false !== strpos( (string) $post->post_content, $original ) ) {
				continue;
			}
			$list[] = array(
				'post_id' => $post_id,
				'title'   => wp_strip_all_tags( get_the_title( $post ) ),
				'edit'    => (string) get_edit_post_link( $post, 'raw' ),
			);
		}
		return $list;
	}
}
