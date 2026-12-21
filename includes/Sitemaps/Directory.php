<?php
/**
 * Cached HTML directory from the native sitemap providers.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Sitemaps;

use FlagshipSEO\UX\Copy;

use FlagshipSEO\Settings;

/** Build one bounded provider page per background event. */
final class Directory {
	private const CACHE = 'mrqseo_sitemap_html';
	private const JOB   = 'mrqseo_sitemap_build';

	/** Register the shortcode, cache invalidation and worker. */
	public static function register(): void {
		add_shortcode( 'mrqseo_sitemap', array( self::class, 'render' ) );
		add_action( self::JOB, static fn() => \FlagshipSEO\Background\Manager::run( self::JOB, array( self::class, 'build' ) ) );
		add_action( 'add_option_' . Settings::OPTION, array( self::class, 'invalidate' ), 10, 0 );
		add_action(
			'clean_post_cache',
			static function ( $id, $post ) {
				if ( is_post_type_viewable( $post->post_type ) ) {
					self::invalidate();
				}
			},
			10,
			2
		);
		add_action(
			'set_object_terms',
			static function ( $object_id, $terms, $ids, $taxonomy ) {
				if ( is_taxonomy_viewable( $taxonomy ) ) {
					self::invalidate();
				}
			},
			10,
			4
		);
		add_action(
			'update_option_' . Settings::OPTION,
			static function ( $old, $updated ) {
				foreach ( array( 'modules', 'appearance', 'sitemaps', 'redirects', 'woocommerce' ) as $key ) {
					if ( ( $old[ $key ] ?? null ) !== ( $updated[ $key ] ?? null ) ) {
						self::invalidate();
						break;
					}
				}
			},
			10,
			2
		);
		foreach ( array( 'clean_term_cache', 'clean_user_cache', 'update_option_permalink_structure', 'update_option_show_on_front', 'update_option_page_on_front', 'update_option_blog_public', 'mrqseo_sitemap_changed' ) as $hook ) {
			add_action( $hook, array( self::class, 'invalidate' ), 10, 0 );
		}
		foreach ( array( 'post', 'term' ) as $type ) {
			foreach ( array( 'added', 'updated', 'deleted' ) as $event ) {
				add_action(
					$event . '_' . $type . '_meta',
					static function ( $mid, $id, $key ) {
						if ( '_mrqseo_noindex' === $key ) {
							self::invalidate();
						}
					},
					10,
					3
				);
			}
		}
	}

	/** Discard outdated markup and in-flight work. */
	public static function invalidate(): void {
		delete_transient( self::CACHE );
		delete_transient( Index::CACHE );
	}

	/** Serve cached public markup only. */
	public static function render(): string {
		if ( ! wp_sitemaps_get_server()->sitemaps_enabled() ) {
			return '';
		}
		$state = get_transient( self::CACHE );
		if ( $state && ! isset( $state['paged'], $state['chunks'] ) ) {
			$state = false;
		}
		if ( isset( $state['complete'] ) ) {
			$html = self::read_chunks( $state );
			if ( null !== $html ) {
				return '<nav data-mrqseo-directory>' . $html . '</nav>';
			}
			$state = false;
		}
		if ( ! $state ) {
			set_transient(
				self::CACHE,
				array(
					'token'  => wp_generate_uuid4(),
					'chunks' => 0,
					'paged'  => true,
				),
				DAY_IN_SECONDS
			);
		}
		self::schedule();
		return '<nav data-mrqseo-directory>' . esc_html( self::pending_message() ) . '</nav>';
	}

	/**
	 * Read only chunks belonging to this completed generation.
	 *
	 * @param array $state Directory manifest.
	 * @param bool  $pages_only Use the independent Page List cache and pager.
	 */
	public static function read_chunks( array $state, bool $pages_only = false ): ?string {
		$prefix = $pages_only ? 'mrqseo_sitemap_pagelist_' : 'mrqseo_sitemap_chunk_';
		$param  = $pages_only ? 'mrqseo_page_list' : 'mrqseo_directory';
		$html   = '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only page number.
		$requested = isset( $_GET[ $param ] ) ? absint( $_GET[ $param ] ) : 1;
		$total     = (int) ceil( $state['chunks'] / 10 );
		$page      = max( 1, min( $total, $requested ) );
		$start     = ( $page - 1 ) * 10;
		$stop      = min( $start + 10, $state['chunks'] );
		for ( $i = $start; $i < $stop; ++$i ) {
			if ( $start === $i && ! wp_using_ext_object_cache() ) {
				$keys = array();
				$end  = $stop;
				for ( $j = $i; $j < $end; ++$j ) {
					$keys[] = '_transient_' . $prefix . $j;
					$keys[] = '_transient_timeout_' . $prefix . $j;
				}
				wp_prime_option_caches( $keys );
			}
			$chunk = get_transient( $prefix . $i );
			if ( ( $chunk['token'] ?? null ) !== $state['token'] ) {
				return null;
			}
			$html .= $chunk['html'];
		}
		$html = wp_kses(
			$html,
			array(
				'h2' => array(),
				'ul' => array(),
				'li' => array(),
				'a'  => array( 'href' => true ),
			)
		);
		if ( $page > 1 ) {
			$html .= '<a rel="prev" href="' . esc_url( add_query_arg( $param, $page - 1 ) ) . '">' . esc_html( Copy::text( 'sitemaps.previous' ) ) . '</a> ';
		}
		if ( $page < $total ) {
			$html .= '<a rel="next" href="' . esc_url( add_query_arg( $param, $page + 1 ) ) . '">' . esc_html( Copy::text( 'sitemaps.next' ) ) . '</a>';
		}
		return $html;
	}

	/** Temporary UI text, never a post description. */
	public static function pending_message(): string {
		return Copy::text( 'sitemaps.waiting' );
	}

	/** Queue a single continuation. */
	private static function schedule(): void {
		if ( ! wp_next_scheduled( self::JOB ) ) {
			\FlagshipSEO\Background\Manager::schedule( self::JOB );
		}
	}

	/** Limit the native provider during the shortcode job only. */
	public static function limit(): int {
		return 100;
	}

	/** Generate a page and persist the cursor for the next run. */
	public static function build(): void {
		$state = get_transient( self::CACHE );
		if ( ! isset( $state['chunks'] ) || isset( $state['complete'] ) || ! wp_sitemaps_get_server()->sitemaps_enabled() ) {
			return;
		}
		$html = '';
		add_filter( 'wp_sitemaps_max_urls', array( self::class, 'limit' ), PHP_INT_MAX );
		try {
			$providers = wp_get_sitemap_providers();
			if ( ! isset( $state['groups'] ) ) {
				$state['groups'] = array();
				foreach ( array( 'posts', 'taxonomies', 'users' ) as $key ) {
					if ( ! isset( $providers[ $key ] ) ) {
						continue;
					}
					$types = $providers[ $key ]->get_object_subtypes();
					if ( 'users' === $key ) {
						$types = array( '' => null );
					}
					foreach ( $types as $name => $type ) {
						$state['groups'][] = array( $key, $name, $type->labels->name ?? Copy::text( 'sitemaps.writers' ) );
					}
				}
			}
			if ( $state['groups'] ) {
				list( $key, $name, $label ) = $state['groups'][0];
				$provider                   = $providers[ $key ] ?? null;
				$state['pages']           ??= $provider ? $provider->get_max_num_pages( $name ) : 0;
				$state['page']            ??= 1;
				if ( $provider && $state['pages'] ) {
					$items = self::items( $provider, $name, $state['page'] );
					if ( '' !== $items ) {
						if ( empty( $state['open'] ) ) {
							$html         .= '<h2>' . esc_html( $label ) . '</h2><ul>';
							$state['open'] = true;
						}
						$html .= $items;
					}
				}
				if ( '' !== $html && 9 === $state['chunks'] % 10 && ! empty( $state['open'] ) ) {
					$html .= '</ul>';
					unset( $state['open'] );
				}
				if ( ++$state['page'] > $state['pages'] ) {
					if ( ! empty( $state['open'] ) ) {
						$html .= '</ul>';
					}
					array_shift( $state['groups'] );
					unset( $state['page'], $state['pages'], $state['open'] );
				}
			}
		} finally {
			remove_filter( 'wp_sitemaps_max_urls', array( self::class, 'limit' ), PHP_INT_MAX );
		}
		if ( ( \FlagshipSEO\Background\Manager::manifest( self::CACHE )['token'] ?? null ) !== $state['token'] ) {
			return;
		}
		if ( '' !== $html ) {
			set_transient(
				'mrqseo_sitemap_chunk_' . $state['chunks'],
				array(
					'token' => $state['token'],
					'html'  => $html,
				),
				2 * DAY_IN_SECONDS
			);
			++$state['chunks'];
		}
		if ( empty( $state['groups'] ) ) {
			$state['complete'] = true;
		}
		set_transient( self::CACHE, $state, DAY_IN_SECONDS );
		if ( empty( $state['complete'] ) ) {
			self::schedule();
		}
	}

	/**
	 * Collect public labels without doing a second lookup per URL.
	 *
	 * @param \WP_Sitemaps_Provider $provider WordPress provider.
	 * @param string                $name     Subtype.
	 * @param int                   $page     Page number.
	 */
	private static function items( $provider, string $name, int $page ): string {
		$labels  = array( home_url( '/' ) => Copy::text( 'sitemaps.home' ) );
		$capture = static function ( $entry, $subject, $type = '', $term = null ) use ( &$labels ) {
			if ( isset( $entry['loc'] ) ) {
				$labels[ $entry['loc'] ] = $term->name ?? $subject->post_title ?? $subject->display_name ?? '';
			}
			return $entry;
		};
		$hooks   = array( 'wp_sitemaps_posts_entry', 'wp_sitemaps_taxonomies_entry', 'wp_sitemaps_users_entry' );
		foreach ( $hooks as $hook ) {
			add_filter( $hook, $capture, PHP_INT_MAX, 4 );
		}
		try {
			$entries = $provider->get_url_list( $page, $name );
		} finally {
			foreach ( $hooks as $hook ) {
				remove_filter( $hook, $capture, PHP_INT_MAX );
			}
		}
		$html = '';
		foreach ( $entries as $entry ) {
			$url   = $entry['loc'];
			$html .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( ! empty( $labels[ $url ] ) ? $labels[ $url ] : $url ) . '</a></li>';
		}
		return $html;
	}
}
