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
	public const EXTERNAL_BUDGET = 30;

	/** External result cache prefix. */
	public const EXT_CACHE = 'mrqseo_broken_ext_';

	/** Register hooks. */
	public static function register(): void {
		add_action( self::JOB, array( self::class, 'batch' ) );
		add_action( 'admin_init', array( self::class, 'schedule' ) );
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

	/** Schedule the check when no report exists or work is unfinished. */
	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::JOB ) && ( false === get_option( self::REPORT ) || false !== get_option( self::WORK ) ) ) {
			Manager::schedule( self::JOB );
		}
	}

	/** Discard in-progress work and schedule a fresh report. */
	public static function invalidate(): void {
		delete_option( self::WORK );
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
		$id  = (int) ( $link['post'] ?? 0 );
		$url = (string) ( $link['url'] ?? '' );
		if ( ! $id && '' !== $url && function_exists( 'url_to_postid' ) ) {
			$id = (int) url_to_postid( $url );
		}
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
			if ( post_password_required( $post ) ) {
				return 'password';
			}
			return '';
		}
		$path = '' !== $url ? Rules::path( $url, home_url( '/' ) ) : null;
		if ( null !== $path && $rules && Rules::match( $rules, $path ) ) {
			return '';
		}
		if ( untrailingslashit( $url ) === untrailingslashit( home_url( '/' ) ) ) {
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
		$processor = new \WP_HTML_Tag_Processor( $html );
		$open      = false;
		$url       = '';
		$text      = '';
		while ( $processor->next_token() ) {
			$name   = (string) $processor->get_token_name();
			$closer = $processor->is_tag_closer();
			if ( ! $open ) {
				if ( 'A' !== $name || $closer ) {
					continue;
				}
				$href = trim( (string) $processor->get_attribute( 'href' ) );
				if ( '' === $href || '#' === $href[0] || preg_match( '/\A(?:mailto|tel|javascript|data):/i', $href ) ) {
					continue;
				}
				$parts = wp_parse_url( $href );
				if ( ! is_array( $parts ) || ! isset( $parts['scheme'], $parts['host'] ) ) {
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
		$key    = self::EXT_CACHE . md5( $url );
		$cached = get_transient( $key );
		if ( '1' === $cached || '0' === $cached ) {
			return '1' === $cached;
		}
		if ( $budget <= 0 ) {
			return false;
		}
		--$budget;
		$response = wp_remote_head(
			$url,
			array(
				'timeout'             => 5,
				'redirection'         => 3,
				'limit_response_size' => 1024,
			)
		);
		if ( is_wp_error( $response ) ) {
			$broken = true;
		} else {
			$code   = (int) wp_remote_retrieve_response_code( $response );
			$broken = 0 === $code || $code >= 400;
		}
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
				$work = get_option( self::WORK );
				if ( ! is_array( $work ) ) {
					$config = Options::settings( Settings::site()->get()['broken-links'] ?? array() );
					$work   = array(
						'cursor'   => 0,
						'entries'  => array(),
						'external' => (bool) $config['external'],
					);
				}
				$types = LinkIndex::types();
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
				$rules_raw = Settings::site()->get()['redirects'] ?? array();
				$rules     = is_array( $rules_raw ) ? $rules_raw : array();
				$budget    = self::EXTERNAL_BUDGET;
				foreach ( $ids as $id ) {
					$work['cursor'] = (int) $id;
					$post           = get_post( (int) $id );
					if ( ! $post instanceof WP_Post || ! is_post_publicly_viewable( $post ) ) {
						continue;
					}
					$links = get_post_meta( $post->ID, LinkIndex::META, true );
					if ( is_array( $links ) ) {
						foreach ( $links as $link ) {
							if ( ! is_array( $link ) || ! isset( $link['url'], $link['text'] ) ) {
								continue;
							}
							if ( '' !== self::broken_internal( $link, $rules ) ) {
								$work['entries'][] = self::entry_for( $post, $link, false );
							}
						}
					}
					if ( ! empty( $work['external'] ) ) {
						$html = Content_Source::get_html( $post->ID );
						if ( is_string( $html ) && '' !== $html ) {
							foreach ( self::externals( $html ) as $link ) {
								if ( self::external_broken( $link['url'], $budget ) ) {
									$link['post']      = 0;
									$work['entries'][] = self::entry_for( $post, $link, true );
								}
							}
						}
					}
				}
				if ( self::BATCH === count( $ids ) ) {
					update_option( self::WORK, $work, false );
					Manager::schedule( self::JOB );
					return;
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
		$target = untrailingslashit( $url );
		return array_values(
			array_filter(
				self::report()['entries'],
				static fn( $entry ) => is_array( $entry ) && isset( $entry['url'] ) && is_string( $entry['url'] ) && untrailingslashit( $entry['url'] ) === $target
			)
		);
	}
}
