<?php
/**
 * Internal link extraction, storage and background indexing.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\InternalLinks;

use FlagshipSEO\Background\Manager;
use FlagshipSEO\Content_Source;
use WP_Post;

/** Read internal links from rendered content and keep one meta list per page. */
final class Index {

	/** Post meta key for outgoing internal links. */
	public const META = '_mrqseo_internal_links';

	/** Background backfill hook. */
	public const JOB = 'mrqseo_internal_links_index';

	/** One-post background sync hook for rendered content. */
	public const SYNC_JOB = 'mrqseo_internal_links_sync';

	/** Option holding the backfill cursor. */
	public const CURSOR = 'mrqseo_internal_links_cursor';

	/** Maximum links stored per page. */
	public const LIMIT = 200;

	/** Pages processed per background batch. */
	public const BATCH = 20;

	/** Register content hooks and the background job. */
	public static function register(): void {
		add_action( 'mrqseo_content_changed', array( self::class, 'changed' ), 20, 2 );
		add_action( self::JOB, array( self::class, 'batch' ) );
		add_action( self::SYNC_JOB, array( self::class, 'refresh' ), 10, 1 );
	}

	/** Schedule a one-time backfill for existing pages. */
	public static function schedule(): void {
		if ( current_user_can( 'manage_options' ) && 'done' !== get_option( self::CURSOR ) ) {
			Manager::schedule( self::JOB );
		}
	}

	/**
	 * Sync one changed post when its type is public.
	 *
	 * @param int   $post_id Post ID.
	 * @param mixed $post    Post object.
	 */
	public static function changed( int $post_id, mixed $post ): void {
		if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, self::types(), true ) ) {
			return;
		}
		if ( ! is_post_publicly_viewable( $post ) || '' !== $post->post_password ) {
			delete_post_meta( $post->ID, self::META );
			return;
		}
		Manager::schedule( self::SYNC_JOB, array( (int) $post->ID ) );
	}

	/**
	 * Public post types that can hold internal links.
	 *
	 * @return list<string> Post type names.
	 */
	public static function types(): array {
		return array_values( array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) ) );
	}

	/**
	 * Refresh one post from rendered content during a background job.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function refresh( int $post_id ): void {
		$post = get_post( $post_id );
		if ( $post instanceof WP_Post && wp_doing_cron() ) {
			self::sync( $post, true );
		}
	}

	/**
	 * Replace stored outgoing links for one page.
	 *
	 * @param WP_Post $post  Public post.
	 * @param bool    $fetch Whether a bounded rendered fetch is allowed.
	 */
	public static function sync( WP_Post $post, bool $fetch = false ): void {
		if ( 'attachment' === $post->post_type || ! is_post_publicly_viewable( $post ) || '' !== $post->post_password ) {
			delete_post_meta( $post->ID, self::META );
			return;
		}
		if ( $fetch || doing_action( self::JOB ) ) {
			$html = Content_Source::get_html( $post->ID );
			if ( null === $html ) {
				return;
			}
		} else {
			$html = Content_Source::filtered_html( $post );
		}
		if ( '' === trim( $html ) ) {
			delete_post_meta( $post->ID, self::META );
			return;
		}
		$links = array_values(
			array_filter(
				self::extract( $html ),
				static fn( array $link ): bool => (int) $link['post'] !== $post->ID
			)
		);
		if ( $links ) {
			update_post_meta( $post->ID, self::META, $links );
		} else {
			delete_post_meta( $post->ID, self::META );
		}
	}

	/**
	 * Extract internal anchors from rendered HTML.
	 *
	 * @param string $html Rendered content.
	 * @return list<array{url: string, text: string, post: int}> Links.
	 */
	public static function extract( string $html ): array {
		$home       = home_url( '/' );
		$host       = strtolower( (string) wp_parse_url( $home, PHP_URL_HOST ) );
		$scheme_raw = wp_parse_url( $home, PHP_URL_SCHEME );
		$scheme     = is_string( $scheme_raw ) && '' !== $scheme_raw ? $scheme_raw : 'https';
		$links      = array();
		$processor  = new \WP_HTML_Tag_Processor( $html );
		$open       = false;
		$url        = '';
		$text       = '';

		while ( $processor->next_token() ) {
			$name   = (string) $processor->get_token_name();
			$closer = $processor->is_tag_closer();
			if ( ! $open ) {
				if ( 'A' !== $name || $closer ) {
					continue;
				}
				$raw = trim( (string) $processor->get_attribute( 'href' ) );
				if ( '' === $raw || '#' === $raw[0] || preg_match( '/\A(?:mailto|tel|javascript|data):/i', $raw ) ) {
					continue;
				}
				if ( str_starts_with( $raw, '//' ) ) {
					$parts = wp_parse_url( $scheme . ':' . $raw );
					if ( ! is_array( $parts ) || ( '' !== $host && strtolower( (string) ( $parts['host'] ?? '' ) ) !== $host ) ) {
						continue;
					}
					$candidate = $scheme . ':' . $raw;
				} else {
					$parts = wp_parse_url( $raw );
					if ( ! is_array( $parts ) ) {
						continue;
					}
					if ( isset( $parts['scheme'] ) && ! in_array( strtolower( (string) $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
						continue;
					}
					if ( isset( $parts['host'] ) ) {
						if ( '' !== $host && strtolower( (string) $parts['host'] ) !== $host ) {
							continue;
						}
						$candidate = $raw;
					} elseif ( str_starts_with( $raw, '/' ) ) {
						$candidate = home_url( '/' . ltrim( $raw, '/' ) );
					} else {
						continue;
					}
				}
				$clean = esc_url_raw( $candidate, array( 'http', 'https' ) );
				if ( '' === $clean || strlen( $clean ) > 2048 ) {
					continue;
				}
				$url  = $clean;
				$text = '';
				$open = true;
				continue;
			}
			if ( 'A' === $name && $closer ) {
				$clean   = trim( (string) preg_replace( '/[\s\p{Z}]+/u', ' ', $text ) );
				$clean   = function_exists( 'mb_substr' ) ? mb_substr( $clean, 0, 300, 'UTF-8' ) : substr( $clean, 0, 300 );
				$links[] = array(
					'url'  => $url,
					'text' => $clean,
					'post' => self::target( $url ),
				);
				$open    = false;
				$url     = '';
				$text    = '';
				if ( count( $links ) >= self::LIMIT ) {
					break;
				}
			} elseif ( '#text' === $name ) {
				$text .= $processor->get_modifiable_text();
			}
		}

		return $links;
	}

	/**
	 * Resolve a URL to a local post ID when possible.
	 *
	 * @param string $url Link address.
	 */
	public static function target( string $url ): int {
		return function_exists( 'url_to_postid' ) ? (int) url_to_postid( $url ) : 0;
	}

	/** Process one bounded batch of existing published posts. */
	public static function batch(): void {
		if ( ! wp_doing_cron() ) {
			return;
		}
		Manager::run(
			self::JOB,
			static function (): void {
				global $wpdb;
				$cursor = get_option( self::CURSOR, 0 );
				if ( 'done' === $cursor ) {
					return;
				}
				$types = self::types();
				if ( ! $types ) {
					update_option( self::CURSOR, 'done', false );
					return;
				}
				$placeholders = implode( ',', array_fill( 0, count( $types ), '%s' ) );
				// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
				$sql = "SELECT ID FROM {$wpdb->posts} WHERE ID > %d AND post_status='publish' AND post_password='' AND post_type IN ({$placeholders}) ORDER BY ID LIMIT 20";
				$ids = $wpdb->get_col( $wpdb->prepare( $sql, array_merge( array( (int) $cursor ), $types ) ) );
				// phpcs:enable
				$ids = is_array( $ids ) ? $ids : array();
				foreach ( $ids as $id ) {
					$cursor = (int) $id;
					$post   = get_post( $cursor );
					if ( $post instanceof WP_Post && is_post_publicly_viewable( $post ) ) {
						self::sync( $post );
					}
				}
				$more = self::BATCH === count( $ids );
				update_option( self::CURSOR, $more ? $cursor : 'done', false );
				if ( $more ) {
					Manager::schedule( self::JOB );
				}
			}
		);
	}

	/**
	 * Load indexed link lists for report readers.
	 *
	 * @return list<array{id: int, title: string, url: string, edit: string, links: array}> Rows.
	 */
	public static function rows(): array {
		global $wpdb;
		$types = self::types();
		if ( ! $types ) {
			return array();
		}
		$placeholders = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
		$sql  = "SELECT p.ID, pm.meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID=pm.post_id WHERE pm.meta_key=%s AND p.post_status='publish' AND p.post_password='' AND p.post_type IN ({$placeholders}) ORDER BY p.ID ASC LIMIT 2000";
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( array( self::META ), $types ) ) );
		// phpcs:enable
		$result = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$post = get_post( (int) $row->ID );
			if ( ! $post instanceof WP_Post || ! is_post_publicly_viewable( $post ) ) {
				continue;
			}
			$links = maybe_unserialize( $row->meta_value );
			if ( ! is_array( $links ) ) {
				continue;
			}
			$result[] = array(
				'id'    => (int) $post->ID,
				'title' => wp_strip_all_tags( get_the_title( $post ) ),
				'url'   => (string) get_permalink( $post ),
				'edit'  => (string) get_edit_post_link( $post, 'raw' ),
				'links' => array_values(
					array_filter(
						$links,
						static fn( $link ): bool => is_array( $link ) && isset( $link['url'], $link['text'] )
					)
				),
			);
		}
		return $result;
	}
}
