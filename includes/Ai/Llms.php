<?php
/**
 * Virtual llms.txt output.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Ai;

use FlagshipSEO\Background\Manager;
use FlagshipSEO\Sitemaps\Policy;
use FlagshipSEO\Editor\Focus;
use FlagshipSEO\Settings;
use FlagshipSEO\Workspace\Query as WorkspaceQuery;

/** Serve a plain guide built from priority pages when switched on. */
final class Llms {

	public const JOB    = 'mrqseo_llms_build';
	private const CACHE = 'mrqseo_llms_guide';
	private const CHUNK = 'mrqseo_sitemap_llms_';
	private const SIZE  = 100;

	/** Build only when enabled and invalidate on changes to public content. */
	public static function register(): void {
		add_action( 'template_redirect', array( self::class, 'serve' ), 0 );
		add_action( self::JOB, array( self::class, 'build' ) );
		foreach ( array( 'clean_post_cache', 'update_option_' . Settings::OPTION, 'update_option_permalink_structure', 'update_option_home', 'update_option_blog_public' ) as $hook ) {
			add_action( $hook, array( self::class, 'invalidate' ) );
		}
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
			add_action( $hook, array( self::class, 'metadata' ), 10, 3 );
		}
	}

	/**
	 * Only relevant meta edits change the guide.
	 *
	 * @param mixed  $ids Metadata identifiers.
	 * @param int    $post_id Edited post.
	 * @param string $key Metadata key.
	 */
	public static function metadata( mixed $ids, int $post_id, string $key ): void {
		if ( in_array( $key, array( Focus::PRIORITY, WorkspaceQuery::DESCRIPTION, '_mrqseo_noindex' ), true ) ) {
			self::invalidate();
		}
	}

	/** Check both the module and site visibility. */
	private static function enabled(): bool {
		$settings = get_option( Settings::OPTION );
		return get_option( 'blog_public' ) && ! empty( $settings['modules']['ai-discovery'] ) && ! empty( $settings['ai-discovery']['llms'] );
	}

	/** Discard stale results before queuing a replacement. */
	public static function invalidate(): void {
		if ( false !== get_transient( self::CACHE ) ) {
			delete_transient( self::CACHE );
		}
		if ( self::enabled() ) {
			Manager::schedule( self::JOB );
		}
	}

	/** Whether the current request asks for the guide file. */
	public static function requested(): bool {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only path check compared to a literal.
		$uri  = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		return 'llms.txt' === basename( $path ) && wp_parse_url( home_url( '/llms.txt' ), PHP_URL_PATH ) === $path;
	}

	/** Serve llms.txt when the option is on; otherwise leave the request alone. */
	public static function serve(): void {
		if ( ! self::requested() ) {
			return;
		}
		if ( ! self::enabled() ) {
			return;
		}
		nocache_headers();
		$guide = self::content();
		if ( null === $guide ) {
			status_header( 503 );
			header( 'Retry-After: 60' );
			exit;
		}
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text file with plain-text fields.
		echo $guide;
		exit;
	}

	/** Build the plain-text guide from pages marked as priority. */
	public static function content(): ?string {
		$state = get_transient( self::CACHE );
		if ( empty( $state['ready'] ) ) {
			Manager::schedule( self::JOB );
			return null;
		}
		$title   = trim( wp_strip_all_tags( (string) get_option( 'blogname' ) ) );
		$tagline = trim( wp_strip_all_tags( (string) get_option( 'blogdescription' ) ) );
		$out     = '# ' . $title . "\n\n" . ( '' !== $tagline ? '> ' . $tagline . "\n\n" : '' );
		for ( $i = 1; $i <= $state['pages']; ++$i ) {
			$chunk = get_transient( self::CHUNK . $i );
			if ( ( $chunk['token'] ?? null ) !== $state['token'] ) {
				self::invalidate();
				return null;
			}
			$out .= $chunk['text'];
		}
		return rtrim( $out, "\n" ) . "\n";
	}

	/** Generate one ordered batch per scheduled invocation. */
	public static function build(): void {
		Manager::run( self::JOB, static fn() => self::batch() );
	}

	/** Publish a batch only while its generation is current. */
	private static function batch(): void {
		$state = Manager::manifest( self::CACHE );
		if ( ! self::enabled() || ! empty( $state['ready'] ) ) {
			return;
		}
		if ( ! $state ) {
			$state = array(
				'token' => wp_generate_uuid4(),
				'pages' => 0,
				'ready' => false,
			);
			set_transient( self::CACHE, $state, DAY_IN_SECONDS );
		}
		$page    = $state['pages'] + 1;
		$out     = '';
		$exclude = Settings::site()->get()['sitemaps']['exclude'];
		$types   = array_values( array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) ) );
		$query   = new \WP_Query(
			Policy::query(
				array(
					'post_type'           => $types,
					'post_status'         => 'publish',
					'posts_per_page'      => self::SIZE,
					'paged'               => $page,
					'orderby'             => 'title ID',
					'order'               => 'ASC',
					'ignore_sticky_posts' => true,
					'no_found_rows'       => true,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Bounded guide query runs in a background job.
					'meta_query'          => array(
						array(
							'key'   => Focus::PRIORITY,
							'value' => '1',
						),
					),
				),
				true
			)
		);

		foreach ( $query->posts as $post ) {
			if ( function_exists( 'is_post_publicly_viewable' ) && ! is_post_publicly_viewable( $post ) ) {
				continue;
			}
			$name = trim( (string) preg_replace( '/[\s\p{Z}]+/u', ' ', wp_strip_all_tags( get_the_title( $post ) ) ) );
			$url  = (string) get_permalink( $post );
			if ( '' === $name || ! Policy::filter( array( array( 'loc' => $url ) ), $exclude ) ) {
				continue;
			}
			$name        = str_replace( array( '[', ']' ), array( '(', ')' ), $name );
			$description = trim( (string) preg_replace( '/[\s\p{Z}]+/u', ' ', wp_strip_all_tags( (string) get_post_meta( $post->ID, WorkspaceQuery::DESCRIPTION, true ) ) ) );
			$out        .= '- [' . $name . '](' . $url . ')' . ( '' !== $description ? ': ' . $description : '' ) . "\n";
		}

		if ( Manager::manifest( self::CACHE ) !== $state ) {
			return;
		}
		$chunk = array(
			'token' => $state['token'],
			'text'  => $out,
		);
		set_transient( self::CHUNK . $page, $chunk, 2 * DAY_IN_SECONDS );
		$state['pages'] = $page;
		$state['ready'] = count( $query->posts ) < self::SIZE;
		set_transient( self::CACHE, $state, DAY_IN_SECONDS );
		if ( ! $state['ready'] ) {
			Manager::schedule( self::JOB );
		}
	}
}
