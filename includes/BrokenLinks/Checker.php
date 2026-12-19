<?php
/**
 * Background broken link checks.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\BrokenLinks;

use FlagshipSEO\Background\Manager;
use FlagshipSEO\Content_Source;
use FlagshipSEO\InternalLinks\Index as LinkIndex;
use FlagshipSEO\Redirects\Rules;
use FlagshipSEO\Settings;
use WP_Post;

/** Scan indexed pages in batches and cache a report of links that lead nowhere. */
final class Checker {

	/** Background job hook. */
	public const JOB = 'mrqseo_broken_links_check';

	/** Cached report option. */
	public const REPORT = 'mrqseo_broken_links_report';

	/** In-progress work option. */
	public const WORK = 'mrqseo_broken_links_work';

	/** Pages checked per event. */
	public const BATCH = 20;

	/** External requests allowed per batch. */
	public const EXTERNAL_BUDGET = 5;

	/** External result cache prefix. */
	public const EXT_CACHE = 'mrqseo_broken_ext_';

	/** Register hooks. */
	public static function register(): void {
		add_action( self::JOB, array( self::class, 'batch' ) );
		add_action( 'update_option_' . Settings::OPTION, array( self::class, 'settings_changed' ), 10, 2 );
		add_action( 'mrqseo_content_changed', array( self::class, 'invalidate' ) );
		add_action( 'deleted_post', array( self::class, 'invalidate' ) );
		add_action( 'admin_init', array( self::class, 'schedule' ) );
		add_action( 'mrqseo_broken_links_daily', array( self::class, 'schedule' ) );
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
			add_action( $hook, array( self::class, 'meta' ), 10, 3 );
		}
	}

	/**
	 * Restart the check after index or visibility changes.
	 *
	 * @param mixed  $id      Meta ID.
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 */
	public static function meta( mixed $id, int $post_id, string $key ): void {
		if ( LinkIndex::META === $key || '_mrqseo_noindex' === $key ) {
			self::invalidate();
		}
	}

	/**
	 * Discard work that no longer matches the configured scope.
	 *
	 * @param mixed $old Previous settings.
	 * @param mixed $saved New settings.
	 */
	public static function settings_changed( mixed $old, mixed $saved ): void {
		if ( ! empty( $old['modules']['broken-links'] ) && empty( $saved['modules']['broken-links'] ) ) {
			wp_unschedule_hook( 'mrqseo_broken_links_daily' );
			wp_unschedule_hook( self::JOB );
			delete_option( self::WORK );
			delete_option( self::REPORT );
			return;
		}
		if ( ( $old['broken-links'] ?? null ) !== ( $saved['broken-links'] ?? null ) ||
			( $old['redirects'] ?? null ) !== ( $saved['redirects'] ?? null ) ||
			( $old['modules'] ?? null ) !== ( $saved['modules'] ?? null ) ) {
			self::invalidate();
		}
	}

	/** Schedule the check when no report exists or work is unfinished. */
	public static function schedule(): void {
		if ( ! wp_next_scheduled( 'mrqseo_broken_links_daily' ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', 'mrqseo_broken_links_daily' );
		}
		if ( ! wp_next_scheduled( self::JOB ) && ( empty( self::report()['done'] ) || time() - (int) ( self::report()['time'] ?? 0 ) >= DAY_IN_SECONDS || false !== get_option( self::WORK ) ) ) {
			Manager::schedule( self::JOB );
		}
	}

	/** Discard in-progress work and schedule a fresh report. */
	public static function invalidate(): void {
		delete_option( self::WORK );
		$report = get_option( self::REPORT );
		if ( ! empty( $report['done'] ) ) {
			$report['done'] = false;
			update_option( self::REPORT, $report, false );
		}
		Manager::schedule( self::JOB );
	}

	/**
	 * Return the stored report with defaults.
	 *
	 * @return array{entries: list, time: int, external: bool, done: bool} Report.
	 */
	public static function report(): array {
		$report = get_option( self::REPORT );
		if ( ! is_array( $report ) ) {
			return array(
				'entries'  => array(),
				'time'     => 0,
				'external' => false,
				'done'     => false,
			);
		}
		return array_merge(
			array(
				'entries'  => array(),
				'time'     => 0,
				'external' => false,
				'done'     => true,
			),
			$report
		);
	}

	/**
	 * Build one report entry.
	 *
	 * @param WP_Post $post     Source page.
	 * @param array   $link     Link details.
	 * @param bool    $external Whether the link leaves the site.
	 * @return array Report entry.
	 */
	public static function entry_for( WP_Post $post, array $link, bool $external ): array {
		return array(
			'source_id'    => (int) $post->ID,
			'source_title' => wp_strip_all_tags( get_the_title( $post ) ),
			'source_url'   => (string) get_permalink( $post ),
			'source_edit'  => (string) get_edit_post_link( $post, 'raw' ),
			'url'          => (string) ( $link['url'] ?? '' ),
			'text'         => (string) ( $link['text'] ?? '' ),
			'external'     => $external,
			'post'         => (int) ( $link['post'] ?? 0 ),
		);
	}

	/**
	 * Resolve an internal link from the database first.
	 *
	 * @param array $link  Indexed link.
	 * @param array $rules Enabled redirect rules.
	 * @return string Empty when the link works, otherwise a reason key.
	 */
	public static function broken_internal( array $link, array $rules ): string {
		$url  = (string) ( $link['url'] ?? '' );
		$path = Rules::path( $url, home_url( '/' ) );
		$rule = null !== $path ? Rules::match( $rules, $path ) : null;
		if ( $rule ) {
			return 410 === (int) $rule['code'] ? 'missing' : '';
		}
		// The saved target ID may still point to a post whose permalink changed.
		$id = LinkIndex::target( $url );
		if ( $id > 0 ) {
			$post = get_post( $id );
			if ( ! $post instanceof WP_Post ) {
				return 'missing';
			}
			if ( 'publish' !== $post->post_status ) {
				return 'status';
			}
			if ( ! is_post_publicly_viewable( $post ) ) {
				return 'private';
			}
			if ( '' !== $post->post_password ) {
				return 'password';
			}
			return '';
		}
		// Non-post routes such as archives and media can be valid without a post ID.
		if ( untrailingslashit( $url ) === untrailingslashit( home_url( '/' ) ) || attachment_url_to_postid( $url ) ) {
			return '';
		}
		return 'missing';
	}

	/**
	 * Extract external anchors from rendered HTML.
	 *
	 * @param string $html Rendered content.
	 * @return list<array{url: string, text: string}> External links.
	 */
	public static function externals( string $html ): array {
		$home_host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
		$results   = array();
		$seen      = array();
		$processor = \FlagshipSEO\Html::cursor( $html );
		$open      = false;
		$url       = '';
		$text      = '';
		$region    = 0;
		foreach ( \FlagshipSEO\Html::content_tokens( $processor ) as $level => $name ) {
			if ( $level > $region ) {
				$results = array();
				$seen    = array();
				$open    = false;
				$region  = $level;
			}
			$closer = $processor->is_tag_closer();
			if ( ! $open ) {
				if ( 'A' !== $name || $closer ) {
					continue;
				}
				$href = trim( (string) $processor->get_attribute( 'href' ) );
				if ( '' === $href || '#' === $href[0] || preg_match( '/\A(?:mailto|tel|javascript|data):/i', $href ) ) {
					continue;
				}
				$href = explode( '#', $href, 2 )[0];
				if ( str_starts_with( $href, '//' ) ) {
					$href = wp_parse_url( home_url(), PHP_URL_SCHEME ) . ':' . $href;
				}
				$parts = wp_parse_url( $href );
				if ( strlen( $href ) > 2048 || ! is_array( $parts ) || isset( $parts['user'] ) || ! isset( $parts['scheme'], $parts['host'] ) ) {
					continue;
				}
				if ( ! in_array( strtolower( (string) $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
					continue;
				}
				if ( strtolower( (string) $parts['host'] ) === $home_host ) {
					continue;
				}
				$clean = esc_url_raw( $href, array( 'http', 'https' ) );
				if ( '' === $clean || isset( $seen[ $clean ] ) ) {
					continue;
				}
				$url  = $clean;
				$text = '';
				$open = true;
				continue;
			}
			if ( 'A' === $name && $closer ) {
				$label        = trim( (string) preg_replace( '/[\s\p{Z}]+/u', ' ', $text ) );
				$label        = function_exists( 'mb_substr' ) ? mb_substr( $label, 0, 300, 'UTF-8' ) : substr( $label, 0, 300 );
				$seen[ $url ] = true;
				$results[]    = array(
					'url'  => $url,
					'text' => $label,
				);
				$open         = false;
				if ( count( $results ) >= 50 ) {
					break;
				}
			} elseif ( 'IMG' === $name && ! $closer ) {
				$text .= (string) $processor->get_attribute( 'alt' );
			} elseif ( '#text' === $name ) {
				$text .= $processor->get_modifiable_text();
			}
		}
		return $results;
	}

	/**
	 * Check one external address with a cached result and per-batch budget.
	 *
	 * @param string $url    Address.
	 * @param int    $budget Remaining checks.
	 */
	public static function external_broken( string $url, int &$budget ): bool {
		if ( ! wp_doing_cron() || empty( Settings::site()->get()['broken-links']['external'] ) ) {
			return false;
		}
		$key    = self::EXT_CACHE . md5( $url );
		$cached = get_transient( $key );
		if ( '1' === $cached || '0' === $cached ) {
			return '1' === $cached;
		}
		if ( $budget <= 0 ) {
			return false;
		}
		--$budget;
		$response = wp_safe_remote_head(
			$url,
			array(
				'timeout'             => 3,
				'redirection'         => 0,
				'limit_response_size' => 1024,
			)
		);
		$code     = (int) wp_remote_retrieve_response_code( $response );
		// Network errors, throttling and unsupported HEAD requests do not establish a missing page.
		$broken = in_array( $code, array( 404, 410 ), true );
		set_transient( $key, $broken ? '1' : '0', 12 * HOUR_IN_SECONDS );
		return $broken;
	}

	/** Process one bounded batch of indexed pages. */
	public static function batch(): void {
		if ( ! wp_doing_cron() ) {
			return;
		}
		Manager::run(
			self::JOB,
			static function (): void {
				global $wpdb;
				$work     = get_option( self::WORK );
				$settings = Settings::site()->get();
				$config   = Options::settings( $settings['broken-links'] ?? array() );
				if ( ! is_array( $work ) || ( $work['external'] ?? false ) !== $config['external'] ) {
					$work = array(
						'cursor'   => 0,
						'entries'  => array(),
						'external' => (bool) $config['external'],
					);
				}
				$offers = Slug::offers();
				$types  = LinkIndex::types();
				if ( ! $types ) {
					update_option(
						self::REPORT,
						array(
							'entries'  => array(),
							'time'     => time(),
							'external' => ! empty( $work['external'] ),
							'done'     => true,
						),
						false
					);
					delete_option( self::WORK );
					return;
				}
				$placeholders = implode( ',', array_fill( 0, count( $types ), '%s' ) );
				// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
				$sql = "SELECT ID FROM {$wpdb->posts} WHERE ID > %d AND post_status='publish' AND post_password='' AND post_type IN ({$placeholders}) ORDER BY ID LIMIT %d";
				$ids = $wpdb->get_col( $wpdb->prepare( $sql, array_merge( array( (int) $work['cursor'] ), $types, array( self::BATCH ) ) ) );
				// phpcs:enable
				if ( ! is_array( $ids ) || $wpdb->last_error ) {
					Manager::schedule( self::JOB );
					return;
				}
				$rules_raw = ! empty( $settings['modules']['redirects'] ) ? $settings['redirects'] : array();
				$rules     = is_array( $rules_raw ) ? $rules_raw : array();
				$budget    = self::EXTERNAL_BUDGET;
				$deadline  = microtime( true ) + 10;
				$more      = self::BATCH === count( $ids );
				foreach ( $ids as $id ) {
					if ( microtime( true ) >= $deadline ) {
						$more = true;
						break;
					}
					$post = get_post( (int) $id );
					if ( ! $post instanceof WP_Post || ! is_post_publicly_viewable( $post ) ) {
						$work['cursor'] = (int) $id;
						continue;
					}
					$html = null;
					if ( empty( $settings['modules']['internal-links'] ) ) {
						$html  = Content_Source::get_html( $post->ID );
						$links = LinkIndex::extract( (string) $html, (string) get_permalink( $post ) );
					} else {
						$links = get_post_meta( $post->ID, LinkIndex::META, true );
					}
					if ( ! isset( $work['offset'] ) && is_array( $links ) ) {
						foreach ( $links as $link ) {
							if ( ! is_array( $link ) || ! isset( $link['url'], $link['text'] ) ) {
								continue;
							}
							foreach ( $offers as $key => $offer ) {
								if ( $offer['old'] === $link['url'] && $post->ID !== $offer['post'] && Rollback::plan( $post, $link['url'] ) ) {
									$work['sources'][ $key ][ $post->ID ] = true;
								}
							}
							if ( '' !== self::broken_internal( $link, $rules ) ) {
								$work['entries'][] = self::entry_for( $post, $link, false );
							}
						}
					}
					if ( ! empty( $work['external'] ) ) {
						$html ??= Content_Source::get_html( $post->ID );
						if ( is_string( $html ) && '' !== $html ) {
							foreach ( self::externals( $html ) as $offset => $link ) {
								if ( $offset < ( $work['offset'] ?? 0 ) ) {
									continue;
								}
								if ( $budget <= 0 || microtime( true ) >= $deadline ) {
									$work['offset'] = $offset;
									$more           = true;
									break 2;
								}
								if ( self::external_broken( $link['url'], $budget ) ) {
									$link['post']      = 0;
									$work['entries'][] = self::entry_for( $post, $link, true );
								}
							}
						}
					}
					unset( $work['offset'] );
					$work['cursor'] = (int) $id;
				}
				if ( $more ) {
					update_option( self::WORK, $work, false );
					Manager::schedule( self::JOB );
					return;
				}
				if ( $offers ) {
					foreach ( $offers as $key => $offer ) {
						$offers[ $key ]['sources'] = array_keys( $work['sources'][ $key ] ?? array() );
					}
					update_option( Slug::OFFERS, $offers, false );
				}
				update_option(
					self::REPORT,
					array(
						'entries'  => array_values( $work['entries'] ),
						'time'     => time(),
						'external' => ! empty( $work['external'] ),
						'done'     => true,
					),
					false
				);
				delete_option( self::WORK );
			}
		);
	}

	/**
	 * Report entries matching one URL.
	 *
	 * @param string $url Broken address.
	 * @return list<array> Matching entries.
	 */
	public static function entries_for( string $url ): array {
		$target = $url;
		return array_values(
			array_filter(
				self::report()['entries'],
				static fn( $entry ) => is_array( $entry ) && isset( $entry['url'] ) && is_string( $entry['url'] ) && $entry['url'] === $target
			)
		);
	}
}
