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
use FlagshipSEO\Html;

/** Read internal links from rendered content and keep one meta list per page. */
final class Index {

	/** Post meta key for outgoing internal links. */
	public const META = '_mrqseo_internal_links';

	/** Page awaiting a refreshed index. */
	public const PENDING = '_mrqseo_links_pending';

	/**
	 * Fetch one bounded page for indexing or dashboard totals.
	 *
	 * @param int $cursor Last processed ID.
	 */
	public static function next_ids( int $cursor ): ?array {
		global $wpdb;
		$types = self::types();
		if ( ! $types ) {
			return array();
		}
		$placeholders = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
		$sql = "SELECT ID FROM {$wpdb->posts} WHERE ID > %d AND post_status='publish' AND post_password='' AND post_type IN ({$placeholders}) ORDER BY ID LIMIT %d";
		$ids = $wpdb->get_col( $wpdb->prepare( $sql, array_merge( array( (int) $cursor ), $types, array( self::BATCH ) ) ) );
		// phpcs:enable
		return ! is_array( $ids ) || $wpdb->last_error ? null : $ids;
	}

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

	/**
	 * Ensure pages changed during a pause are indexed when the module resumes.
	 *
	 * @param mixed $old Previous settings.
	 * @param mixed $saved Saved settings.
	 */
	public static function pause( mixed $old, mixed $saved ): void {
		if ( ! empty( $old['modules']['internal-links'] ) && empty( $saved['modules']['internal-links'] ) ) {
			delete_option( self::CURSOR );
			wp_unschedule_hook( self::JOB );
			wp_unschedule_hook( self::SYNC_JOB );
			wp_unschedule_hook( Totals::JOB );
		} elseif ( ( $old['redirects'] ?? array() ) !== ( $saved['redirects'] ?? array() ) ) {
			Totals::invalidate();
		}
	}

	/** Register content hooks and the background job. */
	public static function register(): void {
		add_action( Totals::JOB, array( Totals::class, 'batch' ) );
		add_action(
			'deleted_post',
			static function ( $id, $post ) {
				if ( $post instanceof WP_Post && in_array( $post->post_type, self::types(), true ) ) {
					Totals::invalidate();
				}
			},
			10,
			2
		);
		add_action( 'update_option_permalink_structure', array( Totals::class, 'invalidate' ) );
		add_action( 'mrqseo_content_changed', array( self::class, 'changed' ), 20, 2 );
		add_action( 'update_option_' . \FlagshipSEO\Settings::OPTION, array( self::class, 'pause' ), 10, 2 );
		add_action( self::JOB, array( self::class, 'batch' ) );
		add_action( self::SYNC_JOB, array( self::class, 'refresh' ), 10, 1 );
	}

	/** Schedule a one-time backfill for existing pages. */
	public static function schedule(): void {
		if ( current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) && 'done' !== get_option( self::CURSOR ) ) {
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
		Totals::invalidate();
		if ( ! is_post_publicly_viewable( $post ) || '' !== $post->post_password ) {
			delete_post_meta( $post->ID, self::META );
			return;
		}
		update_post_meta( $post->ID, self::PENDING, '1' );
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
			self::sync( $post );
		}
	}

	/**
	 * Replace stored outgoing links for one page.
	 *
	 * @param WP_Post $post  Public post.
	 */
	public static function sync( WP_Post $post ): void {
		self::store( $post );
		delete_post_meta( $post->ID, self::PENDING );
		Totals::invalidate();
	}

	/**
	 * Persist the index before publishing its revision.
	 *
	 * @param WP_Post $post Source page.
	 */
	private static function store( WP_Post $post ): void {
		if ( 'attachment' === $post->post_type || ! is_post_publicly_viewable( $post ) || '' !== $post->post_password ) {
			delete_post_meta( $post->ID, self::META );
			return;
		}
		$html = Content_Source::get_html( $post->ID );
		if ( null === $html ) {
			update_post_meta( $post->ID, self::META, 'unavailable' );
			return;
		}
		$links = self::extract( $html, (string) get_permalink( $post ), $post->ID );
		if ( $links ) {
			update_post_meta( $post->ID, self::META, wp_slash( $links ) );
		} else {
			delete_post_meta( $post->ID, self::META );
		}
	}

	/**
	 * Extract internal anchors from rendered HTML.
	 *
	 * @param string $html Rendered content.
	 * @param string $base Source permalink for relative addresses.
	 * @param int    $source Source ID to exclude before applying the limit.
	 * @return list<array{url: string, text: string, post: int}> Links.
	 */
	public static function extract( string $html, string $base = '', int $source = 0 ): array {
		$home      = home_url( '/' );
		$host      = strtolower( (string) wp_parse_url( $home, PHP_URL_HOST ) );
		$root      = trailingslashit( (string) wp_parse_url( $home, PHP_URL_PATH ) );
		$links     = array();
		$processor = Html::cursor( $html );
		$region    = 0;
		$open      = false;
		$url       = '';
		$text      = '';

		foreach ( Html::content_tokens( $processor ) as $level => $name ) {
			if ( $level > $region ) {
				$region = $level;
				$links  = array();
				$open   = false;
			}
			$closer = $processor->is_tag_closer();
			if ( ! $open || ( 'A' === $name && ! $closer ) ) {
				$open = false;
				if ( 'A' !== $name || $closer ) {
					continue;
				}
				$raw = trim( (string) $processor->get_attribute( 'href' ) );
				if ( '' === $raw || '#' === $raw[0] || preg_match( '/\A(?:mailto|tel|javascript|data):/i', $raw ) ) {
					continue;
				}
				$raw       = preg_replace( '~^(?:\./)+~', '', $raw );
				$candidate = \WP_Http::make_absolute_url( $raw, $base ? $base : $home );
				$parts     = wp_parse_url( $candidate );
				if ( ! is_array( $parts ) || isset( $parts['user'] ) ||
					! in_array( strtolower( $parts['scheme'] ?? '' ), array( 'http', 'https' ), true ) ||
					strtolower( $parts['host'] ?? '' ) !== $host ||
					( $parts['port'] ?? null ) !== wp_parse_url( $home, PHP_URL_PORT ) ||
					! str_starts_with( trailingslashit( $parts['path'] ?? '/' ), $root ) ) {
					continue;
				}
				$candidate = explode( '#', $candidate, 2 )[0];
				$clean     = esc_url_raw( $candidate, array( 'http', 'https' ) );
				if ( '' === $clean || strlen( $clean ) > 2048 ) {
					continue;
				}
				$url  = $clean;
				$text = '';
				$open = true;
				continue;
			}
			if ( 'A' === $name && $closer ) {
				$target = self::target( $url );
				if ( $source && $source === $target ) {
					$open = false;
					continue;
				}
				$clean   = trim( (string) preg_replace( '/[\s\p{Z}]+/u', ' ', $text ) );
				$clean   = function_exists( 'mb_substr' ) ? mb_substr( $clean, 0, 300, 'UTF-8' ) : substr( $clean, 0, 300 );
				$links[] = array(
					'url'  => $url,
					'text' => $clean,
					'post' => $target,
				);
				$open    = false;
				$url     = '';
				$text    = '';
				if ( count( $links ) >= self::LIMIT ) {
					break;
				}
			} elseif ( 'IMG' === $name ) {
				$text .= (string) $processor->get_attribute( 'alt' );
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
				$cursor = get_option( self::CURSOR, 0 );
				if ( 'done' === $cursor ) {
					return;
				}
				$ids = self::next_ids( (int) $cursor );
				if ( null === $ids ) {
					Manager::schedule( self::JOB );
					return;
				}
				$deadline = microtime( true ) + 10;
				$more     = self::BATCH === count( $ids );
				foreach ( $ids as $id ) {
					if ( microtime( true ) >= $deadline ) {
						$more = true;
						break;
					}
					$cursor = (int) $id;
					$post   = get_post( $cursor );
					if ( $post instanceof WP_Post && is_post_publicly_viewable( $post ) ) {
						self::store( $post );
						delete_post_meta( $post->ID, self::PENDING );
					}
				}
				update_option( self::CURSOR, $more ? $cursor : 'done', false );
				if ( $more ) {
					Manager::schedule( self::JOB );
				} else {
					Totals::invalidate();
				}
			}
		);
	}

	/**
	 * Read public posts in stable batches, priming post and metadata caches together.
	 *
	 * @return \Generator Public posts.
	 */
	public static function pages(): \Generator {
		$types = self::types();
		if ( ! $types ) {
			return;
		}
		$page = 1;
		do {
			$posts = get_posts(
				array(
					'post_type'              => $types,
					'post_status'            => 'publish',
					'has_password'           => false,
					'posts_per_page'         => 100,
					'paged'                  => $page++,
					'orderby'                => 'title ID',
					'order'                  => 'ASC',
					'update_post_term_cache' => false,
				)
			);
			foreach ( $posts as $post ) {
				if ( is_post_publicly_viewable( $post ) ) {
					yield $post;
				}
			}
			$more = 100 === count( $posts );
		} while ( $more );
	}
}
