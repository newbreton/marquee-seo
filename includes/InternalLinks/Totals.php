<?php
/**
 * Resumable internal link counts for the dashboard.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\InternalLinks;

use FlagshipSEO\Background\Manager;
use FlagshipSEO\Redirects\Rules;
use FlagshipSEO\Settings;

/** Collect distinct sources first, then count destinations in bounded batches. */
final class Totals {
	public const JOB       = 'mrqseo_link_totals';
	private const REVISION = 'mrqseo_link_revision';
	private const WORK     = 'mrqseo_link_work';
	private const PREFIX   = 'mrqseo_link_edge_';

	/** Mark existing work obsolete without racing the worker's checkpoint. */
	public static function invalidate(): void {
		update_option( self::REVISION, wp_generate_uuid4(), false );
		Manager::schedule( self::JOB );
	}

	/** Return only a completed snapshot for the current index. */
	public static function read(): ?array {
		$work = get_option( self::WORK );
		if ( 'done' === get_option( Index::CURSOR ) && 'done' === ( $work['phase'] ?? '' ) && get_option( self::REVISION, '' ) === $work['revision'] ) {
			return $work['partial'] ? null : $work;
		}
		Manager::schedule( self::JOB );
		return null;
	}

	/** Continue after a timeout from the previous committed cursor. */
	public static function batch(): void {
		if ( ! wp_doing_cron() || 'done' !== get_option( Index::CURSOR ) ) {
			return;
		}
		Manager::run( self::JOB, self::advance( ... ) );
	}

	/** Process a single page of source or destination posts under the job lock. */
	private static function advance(): void {
		$revision = get_option( self::REVISION, '' );
		$work     = get_option( self::WORK );
		if ( ( $work['revision'] ?? null ) !== $revision ) {
			$work = array(
				'revision' => $revision,
				'phase'    => 'clear',
				'cursor'   => 0,
				'partial'  => false,
				'orphans'  => 0,
				'few'      => 0,
			);
		}
		if ( 'done' === $work['phase'] ) {
			self::clear_batch();
			return;
		}
		Manager::schedule( self::JOB );
		if ( 'clear' === $work['phase'] ) {
			if ( ! self::clear_batch() ) {
				return;
			}
			$work['phase'] = 'sources';
		}
		$ids = Index::next_ids( $work['cursor'] );
		if ( null === $ids ) {
			return;
		}
		$rules    = Settings::site()->get()['redirects'] ?? array();
		$deadline = microtime( true ) + 5;
		foreach ( $ids as $id ) {
			$work['cursor'] = (int) $id;
			$post           = get_post( $id );
			if ( $post && is_post_publicly_viewable( $post ) ) {
				if ( 'sources' === $work['phase'] ) {
					$complete = self::collect( $post->ID, $rules );
					if ( null === $complete ) {
						return;
					}
					if ( ! $complete ) {
						$work['partial'] = true;
						$work['phase']   = 'done';
						break;
					}
				} else {
					$count = self::inbound( $post );
					if ( 0 === $count ) {
						++$work['orphans'];
					} elseif ( $count <= Reports::FEW ) {
						++$work['few'];
					}
				}
			}
			if ( microtime( true ) >= $deadline ) {
				update_option( self::WORK, $work, false );
				return;
			}
		}
		if ( count( $ids ) < Index::BATCH ) {
			$work['phase']  = 'sources' === $work['phase'] ? 'targets' : 'done';
			$work['cursor'] = 0;
		}
		update_option( self::WORK, $work, false );
	}

	/**
	 * Keep at most four sources per address so removing a self-link is safe.
	 *
	 * @param int   $id Source post.
	 * @param array $rules Redirect settings.
	 * @return bool|null False for incomplete coverage, null to retry the batch.
	 */
	private static function collect( int $id, array $rules ): ?bool {
		if ( get_post_meta( $id, Index::PENDING, true ) ) {
			return false;
		}
		$links = get_post_meta( $id, Index::META, true );
		if ( ! is_array( $links ) ) {
			return 'unavailable' !== $links;
		}
		if ( count( $links ) >= Index::LIMIT ) {
			return false;
		}
		$home = home_url( '/' );
		foreach ( $links as $link ) {
			$url  = (string) ( $link['url'] ?? '' );
			$path = $rules ? Rules::path( $url, $home ) : null;
			if ( '' === $url || ( null !== $path && Rules::match( $rules, $path ) ) ) {
				continue;
			}
			$key  = self::PREFIX . md5( Reports::key( $url ) );
			$from = get_option( $key, array() );
			if ( ! isset( $from[ $id ] ) && count( $from ) < Reports::FEW + 2 ) {
				$from[ $id ] = true;
				if ( ! update_option( $key, $from, false ) ) {
					return null;
				}
			}
		}
		return true;
	}

	/**
	 * Count unique sources across canonical and plain permalink forms.
	 *
	 * @param \WP_Post $post Destination.
	 */
	private static function inbound( \WP_Post $post ): int {
		$from = array();
		foreach ( array( Reports::key( (string) get_permalink( $post ) ), '/?p=' . $post->ID, '/?page_id=' . $post->ID ) as $key ) {
			$from += get_option( self::PREFIX . md5( $key ), array() );
		}
		unset( $from[ $post->ID ] );
		return count( $from );
	}

	/** Remove temporary counts in bounded groups, including persistent cache entries. */
	private static function clear_batch(): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Enumerate only this job's temporary options.
		$keys = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s LIMIT 200", $wpdb->esc_like( self::PREFIX ) . '%' ) );
		if ( $wpdb->last_error ) {
			return false;
		}
		foreach ( $keys as $key ) {
			if ( ! delete_option( $key ) ) {
				Manager::schedule( self::JOB );
				return false;
			}
		}
		if ( count( $keys ) === 200 ) {
			Manager::schedule( self::JOB );
			return false;
		}
		return true;
	}
}
