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
use FlagshipSEO\Migration\Csv;

/** Summarize orphan pages, scarce links, repeated text and bad targets. */
final class Reports {

	/** Most inbound links still counted as very few. */
	public const FEW = 2;

	/**
	 * Build all internal link reports from indexed pages.
	 *
	 * @param bool $advanced Include repeated text and destination checks.
	 * @return array Report groups and coverage.
	 */
	public static function data( bool $advanced = true ): array {
		$pages   = array();
		$inbound = array();
		$texts   = array();
		$moved   = array();
		$hidden  = array();
		$total   = 0;
		$sources = 0;
		$partial = 'done' !== get_option( Index::CURSOR );
		$rules   = Settings::site()->get()['redirects'] ?? array();
		$home    = home_url( '/' );
		foreach ( Index::pages() as $page ) {
			$id           = $page->ID;
			$pages[ $id ] = array(
				'id'    => $id,
				'title' => wp_strip_all_tags( get_the_title( $page ) ),
				'url'   => (string) get_permalink( $page ),
				'edit'  => (string) get_edit_post_link( $page, 'raw' ),
			);
			$partial      = $partial || get_post_meta( $id, Index::PENDING, true );
			$links        = get_post_meta( $id, Index::META, true );
			if ( ! is_array( $links ) ) {
				$partial = $partial || 'unavailable' === $links;
				continue;
			}
			$partial = $partial || count( $links ) >= Index::LIMIT;
			++$sources;
			foreach ( $links as $link ) {
				$url = (string) ( $link['url'] ?? '' );
				if ( '' === $url ) {
					continue;
				}
				++$total;
				$target   = (int) ( $link['post'] ?? 0 );
				$key      = self::key( $url );
				$path     = $rules ? Rules::path( $url, $home ) : null;
				$redirect = null !== $path && Rules::match( $rules, $path );
				if ( ! $redirect ) {
					$inbound[ $key ][ $id ] = true;
				}
				if ( ! $advanced ) {
					continue;
				}
				$text = trim( (string) ( $link['text'] ?? '' ) );
				if ( '' !== $text ) {
					$word                              = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
					$texts[ $word ]['text']            = $text;
					$texts[ $word ]['targets'][ $key ] = $url;
				}
				$noindex = $target && '1' === (string) get_post_meta( $target, WorkspaceQuery::NOINDEX, true );
				if ( ! $redirect && ! $noindex ) {
					continue;
				}
				$item = array(
					'source'       => $pages[ $id ]['title'],
					'source_url'   => $pages[ $id ]['url'],
					'source_edit'  => $pages[ $id ]['edit'],
					'text'         => $text,
					'target'       => $url,
					'target_title' => self::title( $target ),
				);
				if ( $redirect ) {
					$moved[] = $item;
				}
				if ( $noindex ) {
					$hidden[] = $item;
				}
			}
		}
		$orphans = array();
		$few     = array();
		foreach ( $pages as $id => $item ) {
			$from = $inbound[ self::key( $item['url'] ) ] ?? array();
			foreach ( array( 'p', 'page_id' ) as $param ) {
				$from += $inbound[ '/?' . $param . '=' . $id ] ?? array();
			}
			unset( $from[ $id ] );
			$item['inbound'] = count( $from );
			if ( ! $from ) {
				$orphans[] = $item;
			} elseif ( count( $from ) <= self::FEW ) {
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
		return array(
			'orphans'  => $orphans,
			'few'      => $few,
			'repeated' => $repeated,
			'moved'    => $moved,
			'hidden'   => $hidden,
			'links'    => $total,
			'sources'  => $sources,
			'partial'  => $partial,
		);
	}

	/**
	 * Match pages across fragments and tracking parameters.
	 *
	 * @param string $url Local URL.
	 */
	public static function key( string $url ): string {
		$parts = wp_parse_url( $url );
		parse_str( $parts['query'] ?? '', $query );
		foreach ( array( 'p', 'page_id' ) as $param ) {
			if ( isset( $query[ $param ] ) && is_numeric( $query[ $param ] ) ) {
				return '/?' . $param . '=' . (int) $query[ $param ];
			}
		}
		return untrailingslashit( $parts['path'] ?? '/' );
	}

	/**
	 * Avoid exposing unpublished or protected destination titles.
	 *
	 * @param int $id Destination.
	 */
	private static function title( int $id ): string {
		$post = $id ? get_post( $id ) : null;
		return $post && is_post_publicly_viewable( $post ) && '' === $post->post_password ? wp_strip_all_tags( get_the_title( $post ) ) : '';
	}

	/** Stream spreadsheet-safe rows without truncating the download. */
	public static function csv_rows(): \Generator {
		foreach ( Index::pages() as $post ) {
			$links = get_post_meta( $post->ID, Index::META, true );
			if ( ! is_array( $links ) ) {
				continue;
			}
			$title = wp_strip_all_tags( get_the_title( $post ) );
			$url   = (string) get_permalink( $post );
			foreach ( $links as $link ) {
				yield array_map(
					array( Csv::class, 'out_cell' ),
					array(
						$title,
						$url,
						(string) ( $link['text'] ?? '' ),
						(string) ( $link['url'] ?? '' ),
						self::title( (int) ( $link['post'] ?? 0 ) ),
					)
				);
			}
		}
	}

	/** Stream the internal link CSV to the browser. */
	public static function export(): void {
		check_admin_referer( 'mrqseo_internal_links_csv' );
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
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
