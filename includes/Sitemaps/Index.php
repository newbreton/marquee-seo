<?php
/**
 * Omit native index entries whose provider page has no remaining URLs.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Sitemaps;

use FlagshipSEO\Settings;
use WP_Sitemaps_Index;
use WP_Sitemaps_Registry;

/** Core owns pagination and XML. Only URL-level rules need a final availability check. */
final class Index extends WP_Sitemaps_Index {
	public const JOB   = 'mrqseo_check_sitemap_pages';
	public const CACHE = 'mrqseo_sitemap_pages';

	/**
	 * Use WordPress's registered providers, including third-party providers.
	 *
	 * @param WP_Sitemaps_Registry $registry Native provider registry.
	 * @param Settings             $settings Plugin settings.
	 */
	public function __construct( WP_Sitemaps_Registry $registry, private Settings $settings ) {
		parent::__construct( $registry );
	}

	/** Retain the core list, order, URLs and metadata for populated pages. */
	public function get_sitemap_list() {
		$exclude   = $this->settings->get()['sitemaps']['exclude'];
		$redirects = has_filter( 'mrqseo_sitemap_is_redirected' );
		if ( '' === $exclude && ! $redirects ) {
			return parent::get_sitemap_list();
		}
		$groups  = array(
			'post' => 'posts',
			'term' => 'taxonomies',
			'user' => 'users',
		);
		$pages   = array();
		$last    = array();
		$total   = substr_count( $exclude, "\n" ) + 1;
		$capture = function ( $entry, $type, $name, $page ) use ( &$pages, &$last, $groups, $redirects, $total ) {
			if ( isset( $groups[ $type ], $entry['loc'] ) ) {
				$provider = $this->registry->get_provider( $groups[ $type ] );
				if ( ! $provider || $entry['loc'] !== $provider->get_sitemap_url( $name, $page ) ) {
					return $entry;
				}
				$size = wp_sitemaps_get_max_urls( $type );
				// Fewer excluded URLs than rows cannot empty a full page.
				if ( ! $redirects && $total < $size && isset( $last[ $type ][ $name ] ) ) {
					unset( $pages[ $last[ $type ][ $name ] ] );
				}
				$last[ $type ][ $name ] = $entry['loc'];
				$pages[ $entry['loc'] ] = array( $groups[ $type ], $name, $page, $size );
			}
			return $entry;
		};
		add_filter( 'wp_sitemaps_index_entry', $capture, PHP_INT_MAX, 4 );
		try {
			$entries = parent::get_sitemap_list();
		} finally {
			remove_filter( 'wp_sitemaps_index_entry', $capture, PHP_INT_MAX );
		}
		// Small indexes can be verified inline. Larger checks continue in bounded jobs.
		$signature = md5( wp_json_encode( array( $exclude, $redirects, $pages ) ) );
		$state     = get_transient( self::CACHE );
		if ( ! isset( $state['generation'] ) || $state['signature'] !== $signature ) {
			$state = array(
				'generation' => wp_generate_uuid4(),
				'signature'  => $signature,
				'pending'    => $pages,
				'visible'    => array(),
			);
			set_transient( self::CACHE, $state, DAY_IN_SECONDS );
			$state = $this->advance( $state );
		} elseif ( $state['pending'] && ! wp_next_scheduled( self::JOB ) ) {
			\FlagshipSEO\Background\Manager::schedule( self::JOB );
		}
		return array_values(
			array_filter(
				$entries,
				static fn( $entry ) => ! isset( $pages[ $entry['loc'] ] ) || isset( $state['pending'][ $entry['loc'] ] ) || isset( $state['visible'][ $entry['loc'] ] )
			)
		);
	}

	/** Continue a large check without holding up the index request. */
	public static function resume(): void {
		$state = get_transient( self::CACHE );
		$index = wp_sitemaps_get_server()->index;
		if ( $index instanceof self && isset( $state['generation'] ) && ! empty( $state['pending'] ) ) {
			$index->advance( $state );
		}
	}

	/**
	 * Probe a bounded slice of each native page, stopping at the first visible URL.
	 * A divisor of the native size preserves the exact original page boundaries.
	 *
	 * @param array $state Remaining page coordinates and verified locations.
	 */
	private function advance( array $state ): array {
		$original = $state;
		$budget   = 100;
		while ( $budget > 0 && $state['pending'] ) {
			$url                                = array_key_first( $state['pending'] );
			$coordinates                        = $state['pending'][ $url ];
			list( $group, $name, $page, $size ) = $coordinates;
			$offset                             = $coordinates[4] ?? 0;
			$provider                           = $this->registry->get_provider( $group );
			unset( $state['pending'][ $url ] );
			if ( ! $provider || $size < 1 ) {
				continue;
			}
			$batch = min( 10, $size );
			while ( 0 !== $size % $batch ) {
				--$batch;
			}
			$budget -= $batch;
			$limit   = static fn() => $batch;
			$seen    = 0;
			$count   = static function ( $entry ) use ( &$seen ) {
				++$seen;
				return $entry;
			};
			$hook    = 'wp_sitemaps_' . $group . '_entry';
			add_filter( 'wp_sitemaps_max_urls', $limit, PHP_INT_MAX );
			add_filter( $hook, $count );
			try {
				$part  = 1 + intdiv( ( $page - 1 ) * $size + $offset, $batch );
				$items = $provider->get_url_list( $part, $name );
			} finally {
				remove_filter( $hook, $count );
				remove_filter( 'wp_sitemaps_max_urls', $limit, PHP_INT_MAX );
			}
			if ( $items ) {
				$state['visible'][ $url ] = true;
			} elseif ( $seen >= $batch && $offset + $batch < $size ) {
				$state['pending'][ $url ] = array( $group, $name, $page, $size, $offset + $batch );
			}
		}
		if ( \FlagshipSEO\Background\Manager::manifest( self::CACHE ) !== $original ) {
			return $original;
		}
		set_transient( self::CACHE, $state, DAY_IN_SECONDS );
		if ( $state['pending'] && ! wp_next_scheduled( self::JOB ) ) {
			\FlagshipSEO\Background\Manager::schedule( self::JOB );
		}
		return $state;
	}
}
