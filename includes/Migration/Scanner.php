<?php
/**
 * Migration scanner for summarizing and paginating source data.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Migration;

use FlagshipSEO\UX\Copy;
use WP_Post;

/** Builds preview counts and paged dry-run rows without changing data. */
final class Scanner {

	/**
	 * Get a paginated list of posts with their migration plan items.
	 *
	 * @param string $source_id Source identifier.
	 * @param int    $page      Page number (1-based).
	 * @param int    $per_page  Items per page (1-50).
	 * @return array{total: int, page: int, pages: int, rows: list<array>}
	 */
	public static function posts( string $source_id, int $page, int $per_page = 20 ): array {
		$per_page = max( 1, min( 50, $per_page ) );
		$total    = Sources::count_posts( $source_id );
		$pages    = max( 1, (int) ceil( $total / $per_page ) );
		$page     = max( 1, min( $pages, $page ) );

		$ids = Sources::post_ids_page( $source_id, ( $page - 1 ) * $per_page, $per_page );
		_prime_post_caches( $ids, false );
		$row_map = Sources::rows( $source_id, $ids );
		$rows    = array();

		foreach ( $ids as $id ) {
			$post = get_post( $id );

			if ( ! $post instanceof WP_Post || ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}

			$plan = Planner::plan(
				$source_id,
				$id,
				false,
				isset( $row_map[ $id ] ) ? $row_map[ $id ] : null
			);

			if ( empty( $plan['items'] ) ) {
				continue;
			}

			$title = trim( (string) get_the_title( $post ) );

			if ( '' === $title ) {
				$title = sprintf( Copy::text( 'migration.untitled' ), $id );
			}

			$rows[] = array(
				'post_id' => $id,
				'title'   => $title,
				'items'   => $plan['items'],
			);
		}

		return array(
			'total' => $total,
			'page'  => $page,
			'pages' => $pages,
			'rows'  => $rows,
		);
	}
}
