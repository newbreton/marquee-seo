<?php
/**
 * Serve Markdown at the page address plus .md or by Accept header.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Markdown;

use FlagshipSEO\Content_Source;
use FlagshipSEO\Meta\Fields;
use FlagshipSEO\UX\Copy;
use WP_Post;

/** Resolve Markdown requests, cache by modified time and send correct headers. */
final class Delivery {

	/** Public query flag used for plain permalinks and resolved .md paths. */
	public const QUERY = 'mrqseo_markdown';

	/** One cache entry per post, checked against the modified stamp. */
	private const CACHE = 'mrqseo_markdown_';

	/** Register routing, content negotiation and cache invalidation. */
	public static function register(): void {
		add_filter(
			'query_vars',
			static function ( array $vars ): array {
				$vars[] = self::QUERY;
				return $vars;
			}
		);
		add_action( 'parse_request', array( self::class, 'parse_request' ) );
		add_action( 'send_headers', array( self::class, 'vary' ) );
		add_action( 'template_redirect', array( self::class, 'maybe_serve' ), 0 );
		add_action( 'mrqseo_rendered_html_cached', array( self::class, 'invalidate' ) );
		add_action( 'mrqseo_content_changed', array( self::class, 'invalidate' ), 10, 2 );
	}

	/** Whether the Markdown module is enabled. */
	public static function enabled(): bool {
		return Options::enabled();
	}

	/**
	 * Resolve a request path ending in .md to a post.
	 *
	 * @param string $request Path relative to the site home.
	 */
	public static function resolve( string $request ): ?WP_Post {
		$request = trim( $request, '/' );
		if ( ! str_ends_with( $request, '.md' ) ) {
			return null;
		}
		$base = trim( substr( $request, 0, -3 ), '/' );
		if ( '' === $base ) {
			$front = 'page' === get_option( 'show_on_front' ) ? absint( get_option( 'page_on_front' ) ) : 0;
			$post  = $front ? get_post( $front ) : null;
			return $post instanceof WP_Post ? $post : null;
		}
		$id = url_to_postid( home_url( '/' . $base ) );
		if ( ! $id ) {
			$found = get_page_by_path( $base, OBJECT, array_values( get_post_types( array( 'public' => true ) ) ) );
			$id    = $found instanceof WP_Post ? $found->ID : 0;
		}
		$post = $id ? get_post( $id ) : null;
		return $post instanceof WP_Post ? $post : null;
	}

	/**
	 * Serve only public, indexed, unprotected posts.
	 *
	 * @param WP_Post $post Candidate post.
	 */
	public static function eligible( WP_Post $post ): bool {
		if ( ! get_option( 'blog_public' ) || 'publish' !== $post->post_status || '' !== $post->post_password || ! is_post_publicly_viewable( $post ) ) {
			return false;
		}
		// Customer pages can contain session-specific details even when published.
		if ( 'page' === $post->post_type && \FlagshipSEO\Woo\Options::active() && in_array( $post->ID, \FlagshipSEO\Woo\Pages::ids(), true ) ) {
			return false;
		}
		return ! rest_sanitize_boolean( Fields::get( $post, 'noindex' ) );
	}

	/**
	 * Rewrite a .md request path into a singular query before WordPress queries.
	 *
	 * @param mixed $wp Current WordPress environment.
	 */
	public static function parse_request( mixed $wp ): void {
		if ( ! self::enabled() || ! is_object( $wp ) || ! isset( $wp->request ) || ! is_string( $wp->request ) || ! in_array( self::method(), array( 'get', 'head' ), true ) ) {
			return;
		}
		$path = trim( $wp->request, '/' );
		// A custom query variable prevents core from selecting the static front page.
		if ( '' === $path && array( self::QUERY => '1' ) === $wp->query_vars ) {
			$path = '.md';
		}
		if ( ! str_ends_with( $path, '.md' ) ) {
			return;
		}
		$post = self::resolve( $path );
		if ( ! $post ) {
			return;
		}
		if ( ! self::eligible( $post ) ) {
			$wp->query_vars = array(
				'error'     => '404',
				self::QUERY => '1',
			);
			return;
		}
		$vars = 'page' === $post->post_type ? array( 'page_id' => $post->ID ) : array( 'p' => $post->ID );
		if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
			$vars['post_type'] = $post->post_type;
		}
		$vars[ self::QUERY ] = '1';
		$wp->query_vars      = $vars;
	}

	/** Tell caches about content negotiation only while Accept support is on. */
	public static function vary(): void {
		if ( self::enabled() && Options::current()['accept'] ) {
			header( 'Vary: Accept', false );
		}
	}

	/**
	 * Check whether the request header asks for Markdown.
	 *
	 * @param string $header Accept header value.
	 */
	public static function accepts( string $header ): bool {
		$quality = array();
		foreach ( explode( ',', strtolower( $header ) ) as $part ) {
			$bits = array_map( 'trim', explode( ';', $part ) );
			$type = array_shift( $bits );
			if ( ! in_array( $type, array( 'text/markdown', 'text/html', 'text/*', '*/*' ), true ) ) {
				continue;
			}
			$weight = null;
			foreach ( $bits as $parameter ) {
				if ( ! preg_match( '/^q\s*(?:=|$)/', $parameter ) ) {
					continue;
				}
				if ( null !== $weight || ! preg_match( '/^q\s*=\s*(0(?:\.\d{0,3})?|1(?:\.0{0,3})?)$/D', $parameter, $match ) ) {
					continue 2;
				}
				$weight = (float) $match[1];
			}
			$quality[ $type ] = max( $quality[ $type ] ?? 0, $weight ?? 1 );
		}
		$markdown = $quality['text/markdown'] ?? 0;
		$html     = $quality['text/html'] ?? $quality['text/*'] ?? $quality['*/*'] ?? 0;
		return $markdown > 0 && $markdown >= $html;
	}

	/**
	 * Version stamp that changes with content, title, address and description.
	 *
	 * @param WP_Post $post Public post.
	 */
	private static function stamp( WP_Post $post ): string {
		// Version the public cache separately from copies created before session isolation.
		return md5( 'public-v2|' . $post->post_modified . '|' . $post->post_modified_gmt . '|' . Document::front_matter( $post ) );
	}

	/** Only share ordinary anonymous page requests across visitors. */
	private static function shareable(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Inspect only query keys for cache eligibility.
		$extra = array_diff_key( $_GET, array_flip( array( 'p', 'page_id', 'post_type', self::QUERY ) ) );
		return ! $extra && ! is_user_logged_in() && empty( $_COOKIE ) && empty( $_SERVER['HTTP_AUTHORIZATION'] ) && empty( $_SERVER['PHP_AUTH_USER'] ) && ! ( defined( 'DONOTCACHEPAGE' ) && DONOTCACHEPAGE );
	}

	/**
	 * Cached Markdown for a public post, or null while content is unavailable.
	 *
	 * @param WP_Post $post Public post.
	 */
	public static function markdown( WP_Post $post ): ?string {
		if ( ! self::eligible( $post ) ) {
			return null;
		}
		$share  = self::shareable();
		$stamp  = $share ? self::stamp( $post ) : '';
		$key    = self::CACHE . $post->ID;
		$cached = $share ? get_transient( $key ) : false;
		if ( is_array( $cached ) && ( $cached['version'] ?? '' ) === $stamp && is_string( $cached['markdown'] ?? null ) ) {
			return $cached['markdown'];
		}
		$html = Content_Source::get_html( $post->ID );
		if ( null === $html ) {
			return null;
		}
		$markdown = Document::render( $post, $html );
		if ( ! $share || ! self::shareable() ) {
			return $markdown;
		}
		set_transient(
			$key,
			array(
				'version'  => $stamp,
				'markdown' => $markdown,
			),
			WEEK_IN_SECONDS
		);
		return $markdown;
	}

	/**
	 * Remove the cached copy after a content or metadata change.
	 *
	 * @param int   $post_id Changed post.
	 * @param mixed $post    Optional post object.
	 */
	public static function invalidate( int $post_id, mixed $post = null ): void {
		unset( $post );
		delete_transient( self::CACHE . $post_id );
	}

	/**
	 * Build the public .md address for a post.
	 *
	 * @param WP_Post $post Public post.
	 */
	public static function markdown_url( WP_Post $post ): string {
		$permalink = (string) get_permalink( $post );
		if ( '' === $permalink ) {
			return '';
		}
		if ( '' === (string) get_option( 'permalink_structure' ) || str_contains( $permalink, '?' ) ) {
			return (string) add_query_arg( self::QUERY, '1', $permalink );
		}
		$parts = wp_parse_url( $permalink );
		if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return (string) add_query_arg( self::QUERY, '1', $permalink );
		}
		if ( 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === $post->ID ) {
			return trailingslashit( $permalink ) . '.md';
		}
		$base = rtrim( $parts['path'] ?? '/', '/' );
		$path = ( '' === $base ? '' : $base ) . '.md';
		if ( '' === $path || '/' !== $path[0] ) {
			$path = '/' . $path;
		}
		$origin = $parts['scheme'] . '://' . $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
		return $origin . $path;
	}

	/**
	 * Response headers for Markdown output, including Vary only when negotiated.
	 *
	 * @param bool $vary Whether Accept-header support is on.
	 * @return list<string> Header lines.
	 */
	public static function headers( bool $vary ): array {
		$headers = array(
			'Content-Type: text/markdown; charset=utf-8',
			'X-Content-Type-Options: nosniff',
		);
		if ( $vary ) {
			$headers[] = 'Vary: Accept';
		}
		return $headers;
	}

	/**
	 * Whether the current request explicitly asks for the Markdown representation.
	 */
	private static function explicit_request(): bool {
		return '1' === get_query_var( self::QUERY );
	}

	/**
	 * Whether Accept-header negotiation asks for Markdown on this request.
	 */
	private static function negotiated_request(): bool {
		if ( ! Options::current()['accept'] ) {
			return false;
		}
		$header = isset( $_SERVER['HTTP_ACCEPT'] ) && is_string( $_SERVER['HTTP_ACCEPT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT'] ) ) : '';
		return self::accepts( $header );
	}

	/** Limit content negotiation to safe page reads. */
	private static function method(): string {
		return isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : 'get';
	}

	/** Serve the requested representation before canonical redirects and templates. */
	public static function maybe_serve(): void {
		if ( ! self::enabled() ) {
			return;
		}
		$method = self::method();
		if ( ! in_array( $method, array( 'get', 'head' ), true ) || is_feed() || is_embed() || is_preview() || is_trackback() ) {
			return;
		}
		$explicit = self::explicit_request();
		if ( ! $explicit && ! self::negotiated_request() ) {
			return;
		}
		$post = get_queried_object();
		if ( ! is_singular() || ! $post instanceof WP_Post || ! self::eligible( $post ) ) {
			if ( $explicit ) {
				global $wp_query;
				$wp_query->set_404();
				remove_action( 'template_redirect', 'redirect_canonical' );
				status_header( 404 );
				nocache_headers();
			}
			return;
		}
		$markdown = self::markdown( $post );
		if ( null === $markdown ) {
			if ( $explicit ) {
				status_header( 503 );
				nocache_headers();
				header( 'Retry-After: 60' );
				header( 'Content-Type: text/plain; charset=utf-8' );
				if ( 'head' !== $method ) {
					echo esc_html( Copy::text( 'markdown.unavailable' ) );
				}
				exit;
			}
			return;
		}
		status_header( 200 );
		if ( ! self::shareable() ) {
			nocache_headers();
		}
		foreach ( self::headers( false ) as $line ) {
			header( $line );
		}
		if ( 'head' === $method ) {
			exit;
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markdown with escaped front matter fields.
		echo $markdown;
		exit;
	}
}
