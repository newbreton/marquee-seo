<?php
/**
 * Internal link reports and CSV export.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\InternalLinks;

use FlagshipSEO\Redirects\Rules;
use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\Workspace\Query as WorkspaceQuery;
use WP_Post;

/** Summarize orphan pages, scarce links, repeated text and bad targets. */
final class Reports {

	/** Most inbound links still counted as very few. */
	public const FEW = 2;

	/**
	 * Build all internal link reports from indexed pages.
	 *
	 * @return array{orphans: list, few: list, repeated: list, moved: list, hidden: list, links: int, sources: int} Reports.
	 */
	public static function data(): array {
		$rows  = Index::rows();
		$pages = get_posts(
			array(
				'post_type'      => Index::types(),
				'post_status'    => 'publish',
				'posts_per_page' => 500, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- Bounded admin report.
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
				'has_password'   => false,
			)
		);
		$pages = array_values( array_filter( $pages, static fn( $page ): bool => $page instanceof WP_Post && is_post_publicly_viewable( $page ) ) );

		$by_id  = array();
		$by_url = array();
		foreach ( $pages as $page ) {
			$by_id[ (int) $page->ID ] = $page;
			$key                      = untrailingslashit( (string) get_permalink( $page ) );
			if ( '' !== $key ) {
				$by_url[ $key ] = (int) $page->ID;
			}
		}

		$inbound = array();
		$texts   = array();
		foreach ( $rows as $row ) {
			$source = (int) $row['id'];
			foreach ( $row['links'] as $link ) {
				$url    = (string) ( $link['url'] ?? '' );
				$target = (int) ( $link['post'] ?? 0 );
				if ( ! $target && '' !== $url ) {
					$target = $by_url[ untrailingslashit( $url ) ] ?? 0;
				}
				if ( $target && $target !== $source && isset( $by_id[ $target ] ) ) {
					$inbound[ $target ][ $source ] = true;
				}
				$text = trim( (string) ( $link['text'] ?? '' ) );
				$size = function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
				if ( '' === $text || $size < 2 || '' === $url ) {
					continue;
				}
				$key           = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
				$texts[ $key ] = $texts[ $key ] ?? array(
					'text'    => $text,
					'targets' => array(),
				);
				$texts[ $key ]['targets'][ untrailingslashit( $url ) ] = $url;
			}
		}

		$orphans = array();
		$few     = array();
		foreach ( $pages as $page ) {
			$count = isset( $inbound[ $page->ID ] ) ? count( $inbound[ $page->ID ] ) : 0;
			$item  = array(
				'id'      => (int) $page->ID,
				'title'   => wp_strip_all_tags( get_the_title( $page ) ),
				'url'     => (string) get_permalink( $page ),
				'edit'    => (string) get_edit_post_link( $page, 'raw' ),
				'inbound' => $count,
			);
			if ( 0 === $count ) {
				$orphans[] = $item;
			} elseif ( $count <= self::FEW ) {
				$few[] = $item;
			}
		}

		$repeated = array();
		foreach ( $texts as $entry ) {
			if ( count( $entry['targets'] ) > 1 ) {
				$repeated[] = array(
					'text'    => $entry['text'],
					'targets' => array_values( $entry['targets'] ),
				);
			}
		}
		usort( $repeated, static fn( array $a, array $b ): int => strcasecmp( $a['text'], $b['text'] ) );
		$repeated = array_slice( $repeated, 0, 200 );

		$rules  = Settings::site()->get()['redirects'] ?? array();
		$moved  = array();
		$hidden = array();
		$total  = 0;
		foreach ( $rows as $row ) {
			foreach ( $row['links'] as $link ) {
				++$total;
				$url = (string) ( $link['url'] ?? '' );
				if ( '' === $url ) {
					continue;
				}
				$target_id = (int) ( $link['post'] ?? 0 );
				if ( ! $target_id ) {
					$target_id = $by_url[ untrailingslashit( $url ) ] ?? 0;
				}
				$base = array(
					'source'       => $row['title'],
					'source_url'   => $row['url'],
					'source_edit'  => $row['edit'],
					'text'         => (string) ( $link['text'] ?? '' ),
					'target'       => $url,
					'target_title' => $target_id > 0 ? wp_strip_all_tags( get_the_title( $target_id ) ) : '',
				);
				$path = Rules::path( $url, home_url( '/' ) );
				if ( count( $moved ) < 200 && null !== $path && is_array( $rules ) && Rules::match( $rules, $path ) ) {
					$moved[] = $base;
				}
				if ( count( $hidden ) < 200 && $target_id > 0 && '1' === (string) get_post_meta( $target_id, WorkspaceQuery::NOINDEX, true ) ) {
					$hidden[] = $base;
				}
			}
		}

		return array(
			'orphans'  => $orphans,
			'few'      => $few,
			'repeated' => $repeated,
			'moved'    => $moved,
			'hidden'   => $hidden,
			'links'    => $total,
			'sources'  => count( $rows ),
		);
	}

	/**
	 * Flat rows for the CSV download.
	 *
	 * @return list<array<int, string>> Rows.
	 */
	public static function csv_rows(): array {
		$out = array();
		foreach ( Index::rows() as $row ) {
			foreach ( $row['links'] as $link ) {
				$target_id = (int) ( $link['post'] ?? 0 );
				$out[]     = array(
					(string) $row['title'],
					(string) $row['url'],
					(string) ( $link['text'] ?? '' ),
					(string) ( $link['url'] ?? '' ),
					$target_id > 0 ? wp_strip_all_tags( get_the_title( $target_id ) ) : '',
				);
				if ( count( $out ) >= 5000 ) {
					return $out;
				}
			}
		}
		return $out;
	}

	/** Stream the internal link CSV to the browser. */
	public static function export(): void {
		check_admin_referer( 'mrqseo_internal_links_csv' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html( Copy::text( 'ui.denied' ) ) );
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="flagship-seo-internal-links-' . gmdate( 'Ymd' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		if ( false === $out ) {
			return;
		}
		fputcsv( $out, array( Copy::text( 'internal-links.col-source' ), Copy::text( 'internal-links.col-source-url' ), Copy::text( 'internal-links.col-text' ), Copy::text( 'internal-links.col-target' ), Copy::text( 'internal-links.col-target-title' ) ), ',', '"', '' );
		foreach ( self::csv_rows() as $line ) {
			fputcsv( $out, $line, ',', '"', '' );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Streams the finished CSV download.
		fclose( $out );
		exit;
	}
}
