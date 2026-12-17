<?php
/**
 * WordPress sitemap integration.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\UX\Copy;

use FlagshipSEO\UX\Navigation;

use FlagshipSEO\Module;
use FlagshipSEO\Settings;
use FlagshipSEO\Sitemaps\Health;
use FlagshipSEO\Sitemaps\Directory;
use FlagshipSEO\Sitemaps\Policy;
use FlagshipSEO\Sitemaps\Index;

/** Extend the built-in providers without replacing the XML renderer. */
final class Sitemaps implements Module {
	public const ID = 'sitemaps';

	/**
	 * Whether the native provider is currently producing the unfiltered list.
	 *
	 * @var bool
	 */
	private bool $reading = false;

	/**
	 * Verified post IDs for this site's current exclusion list.
	 *
	 * @var array
	 */
	private array $resolved = array();

	/**
	 * Initialize the module.
	 *
	 * @param Settings $settings Plugin settings.
	 * @param string   $file     Plugin entry point.
	 */
	public function __construct( private Settings $settings, private string $file ) {}

	/** Module key. */
	public function id(): string {
		return self::ID;
	}

	/** Module label. */
	public function label(): string {
		return Copy::text( 'sitemaps.switch' );
	}

	/** Register filters before WordPress initializes the sitemap registry. */
	public function boot(): void {
		add_action( 'wp_sitemaps_init', array( $this, 'index' ) );
		add_action( Index::JOB, static fn() => \FlagshipSEO\Background\Manager::run( Index::JOB, array( Index::class, 'resume' ) ) );
		foreach ( array( 'posts', 'taxonomies', 'users' ) as $provider ) {
			add_filter( 'wp_sitemaps_' . $provider . '_query_args', fn( $args ) => $this->query( $args, $provider ) );
		}
		foreach ( array(
			'posts'      => 'post_types',
			'taxonomies' => 'taxonomies',
		) as $group => $hook ) {
			add_filter(
				'wp_sitemaps_' . $hook,
				function ( $types ) use ( $group ) {
					$options = $this->settings->get();
					foreach ( $types as $name => $type ) {
						if ( ! ( $options['sitemaps'][ $group ][ $name ] ?? true ) ||
							( 'taxonomies' === $group && ! empty( $options['modules']['search-appearance'] ) && ! empty( $options['appearance']['indexing']['taxonomies'][ $name ] ) ) ) {
							unset( $types[ $name ] );
						}
					}
					return $types;
				}
			);
			add_filter( 'wp_sitemaps_' . $group . '_pre_url_list', fn( $entries, $name, $page ) => $this->entries( $entries, $group, $name, $page ), PHP_INT_MAX, 3 );
		}
		add_filter( 'wp_sitemaps_users_pre_max_num_pages', fn( $pages ) => $this->authors() ? $pages : 0 );
		add_filter( 'wp_sitemaps_users_pre_url_list', fn( $entries, $page ) => $this->authors() ? $this->entries( $entries, 'users', '', $page ) : array(), PHP_INT_MAX, 2 );
		Directory::register();
		if ( is_admin() ) {
			add_action( 'wp_ajax_mrqseo_sitemap_health', array( Health::class, 'check' ) );
			add_action(
				'admin_enqueue_scripts',
				function () {
					if ( 'sitemaps' === Navigation::current() ) {
						wp_enqueue_script( 'mrqseo-sitemaps', plugins_url( 'assets/sitemaps.js', $this->file ), array(), get_file_data( $this->file, array( 'version' => 'Version' ) )['version'], true );
					}
				}
			);
		}
	}

	/**
	 * Keep core's registry and renderer, checking final index entries for empty pages.
	 *
	 * @param \WP_Sitemaps $server Native server.
	 */
	public function index( $server ): void {
		if ( get_class( $server->index ) === \WP_Sitemaps_Index::class ) {
			$server->index = new Index( $server->registry, $this->settings );
		}
	}

	/**
	 * Apply known object exclusions to both native counts and paginated queries.
	 *
	 * @param array  $args Core query arguments.
	 * @param string $provider Native provider name.
	 */
	private function query( array $args, string $provider ): array {
		$posts = 'posts' === $provider;
		if ( 'users' !== $provider ) {
			$args = Policy::query( $args, $posts );
		}
		$ids = array();
		if ( $posts ) {
			$urls = $this->settings->get()['sitemaps']['exclude'];
			$key  = get_current_blog_id() . ':' . md5( $urls );
			if ( ! isset( $this->resolved[ $key ] ) ) {
				$this->resolved[ $key ] = array();
				// Bound permalink lookups. Remaining URLs still pass through the final list filter.
				foreach ( array_slice( array_filter( explode( "\n", $urls ) ), 0, 25 ) as $url ) {
					$id = self::post_id( $url );
					if ( $id && Policy::key( (string) get_permalink( $id ) ) === Policy::key( $url ) ) {
						$this->resolved[ $key ][] = $id;
					}
				}
			}
			$ids = $this->resolved[ $key ];
		}
		$ids = wp_parse_id_list( apply_filters( 'mrqseo_sitemap_excluded_ids', $ids, $provider, $args ) );
		if ( $ids ) {
			$exclude          = $posts ? 'post__not_in' : 'exclude';
			$include          = $posts ? 'post__in' : 'include';
			$args[ $exclude ] = array_unique( array_merge( wp_parse_id_list( $args[ $exclude ] ?? array() ), $ids ) );
			if ( ! empty( $args[ $include ] ) ) {
				$allowed          = array_diff( wp_parse_id_list( $args[ $include ] ), $ids );
				$args[ $include ] = $allowed ? array_values( $allowed ) : array( 0 );
			}
		}
		return $args;
	}

	/**
	 * Resolve plain custom post type permalinks missed by url_to_postid().
	 *
	 * @param string $url Saved exclusion, checked against the resulting permalink by the caller.
	 */
	public static function post_id( string $url ): int {
		$id    = url_to_postid( $url );
		$query = wp_parse_url( $url, PHP_URL_QUERY );
		if ( $id || ! $query ) {
			return $id;
		}
		parse_str( $query, $values );
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			$slug = $values[ $type->query_var ] ?? null;
			if ( $type->query_var && is_string( $slug ) && '' !== $slug ) {
				$post = get_page_by_path( $slug, OBJECT, array( $type->name ) );
				return $post->ID ?? 0;
			}
		}
		return 0;
	}

	/** Apply the same author policy to direct requests and the index. */
	private function authors(): bool {
		$options = $this->settings->get();
		return $options['sitemaps']['authors'] && ( empty( $options['modules']['search-appearance'] ) ||
			( 'leave' === $options['appearance']['indexing']['author'] && is_multi_author() ) );
	}

	/**
	 * Core appends individual entry filter results even when empty. Read its
	 * list once with a reentry guard so exclusions remove the entire URL node.
	 *
	 * @param array|null $entries  Existing filtered list.
	 * @param string     $group Provider key.
	 * @param string     $name  Object subtype.
	 * @param int        $page  Requested page.
	 */
	private function entries( ?array $entries, string $group, string $name, int $page ): ?array {
		$exclude = $this->settings->get()['sitemaps']['exclude'];
		if ( $this->reading || ( '' === $exclude && ! has_filter( 'mrqseo_sitemap_is_redirected' ) ) ) {
			return $entries;
		}
		if ( null === $entries ) {
			$this->reading = true;
			try {
				$provider = wp_get_sitemap_providers()[ $group ] ?? null;
				if ( ! $provider ) {
					return null;
				}
				$entries = $provider->get_url_list( $page, $name );
			} finally {
				$this->reading = false;
			}
		}
		return Policy::filter( $entries, $exclude );
	}

	/** Register admin navigation even when the feature is paused. */
	public function register_pages(): void {
		Navigation::register_page( 'technical', 'sitemaps', 'sitemaps.page', static fn( $s ) => \FlagshipSEO\Sitemaps\Controls::render( $s['sitemaps'], $s['modules']['sitemaps'] ) );
	}
}
