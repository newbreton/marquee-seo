<?php
/**
 * Site-local redirects and removed pages.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\UX\Copy;

use FlagshipSEO\UX\Navigation;

use FlagshipSEO\Module;
use FlagshipSEO\Redirects\Rules;
use FlagshipSEO\Settings;

/** Apply administrator-defined routes before WordPress canonical redirects. */
final class Redirects implements Module {
	/**
	 * Stop core from closing a loop through an alias or a guessed URL.
	 *
	 * @param string|false $destination Core destination.
	 * @param string       $requested   Incoming URL.
	 */
	public function canonical( $destination, string $requested ) {
		$rule = $destination ? $this->lookup( $destination ) : null;
		$path = Rules::path( $requested, home_url( '/' ) );
		if ( $rule && $rule['target'] && $path && Rules::key( $rule['target'] ) === Rules::key( $path ) ) {
			return false;
		}
		return $destination;
	}

	public const ID = 'redirects';

	/**
	 * Verified post exclusions for this request.
	 *
	 * @var array
	 */
	private array $ids = array();

	/**
	 * Reuse the source index for every URL on the same sitemap request.
	 *
	 * @var array
	 */
	private array $indexes = array();

	/** Retrieve this site's indexed rules. */
	private function rules(): array {
		return $this->indexes[ get_current_blog_id() ] ??= $this->settings->get()['redirects'];
	}

	/**
	 * Initialize the module.
	 *
	 * @param Settings $settings Site settings.
	 */
	public function __construct( private Settings $settings ) {}

	/** Stable settings key. */
	public function id(): string {
		return self::ID;
	}

	/** Module label. */
	public function label(): string {
		return Copy::text( 'redirects.switch' );
	}

	/** Avoid triggering sitemap page probes when no rule is active. */
	public function boot(): void {
		$enabled = false;
		foreach ( $this->rules() as $row ) {
			if ( ! empty( $row['enabled'] ) ) {
				$enabled = true;
				break;
			}
		}
		if ( ! $enabled ) {
			return;
		}
		add_filter( 'redirect_canonical', array( $this, 'canonical' ), 99, 2 );
		add_action( 'template_redirect', array( $this, 'route' ), 1 );
		add_filter( 'mrqseo_sitemap_is_redirected', array( $this, 'excluded' ), 10, 2 );
		add_filter( 'mrqseo_sitemap_excluded_ids', array( $this, 'exclude_posts' ), 10, 2 );
		add_action( 'mrqseo_sitemap_changed', array( $this, 'invalidate' ) );
		foreach ( array( 'update_option_', 'add_option_', 'delete_option_' ) as $hook ) {
			add_action( $hook . Settings::OPTION, array( $this, 'invalidate' ) );
		}
	}

	/** Discard lookups made before a rule change in the same request. */
	public function invalidate(): void {
		$this->ids     = array();
		$this->indexes = array();
	}

	/**
	 * Map a local absolute URL or request URI back to the same site-relative key.
	 *
	 * @param string $url Incoming URL.
	 */
	public function lookup( string $url ): ?array {
		$home = home_url( '/' );
		if ( str_starts_with( $url, '/' ) ) {
			$base = (string) wp_parse_url( $home, PHP_URL_PATH );
			if ( ! str_starts_with( $url, $base ) ) {
				return null;
			}
			$url = '/' . substr( $url, strlen( $base ) );
		}
		$path  = Rules::path( $url, $home );
		$rules = $this->rules();
		$rule  = null === $path ? null : Rules::match( $rules, $path );
		return $rule && ! Rules::canonical_conflict( $rules, $rule ) ? $rule : null;
	}

	/** Match public reads only. Never forward submitted form data or incoming query parameters. */
	public function route(): void {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ||
			is_preview() || is_feed() || is_embed() || is_robots() || is_trackback() || get_query_var( 'sitemap' ) || get_query_var( 'sitemap-stylesheet' ) || headers_sent() ) {
			return;
		}
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		if ( ! in_array( $method, array( 'get', 'head' ), true ) || ! isset( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Rules::path validates the encoded URI without stripping percent escapes.
		$rule = $this->lookup( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		if ( ! $rule ) {
			return;
		}
		if ( 410 === $rule['code'] ) {
			status_header( 410 );
			nocache_headers();
			if ( 'head' === $method ) {
				exit;
			}
			wp_die( esc_html( Copy::text( 'redirects.removed' ) ), esc_html( Copy::text( 'redirects.gone' ) ), array( 'response' => 410 ) );
		}
		$target = wp_sanitize_redirect( home_url( $rule['target'] ) );
		if ( str_starts_with( $target, home_url( '/' ) ) && ! $this->lookup( $target ) && wp_safe_redirect( $target, $rule['code'], 'Flagship SEO' ) ) {
			exit;
		}
	}

	/**
	 * Exclude any matching provider URL, including taxonomy and author archives.
	 *
	 * @param bool   $excluded Existing decision.
	 * @param string $url      Provider location.
	 */
	public function excluded( bool $excluded, string $url ): bool {
		return $excluded || null !== $this->lookup( $url );
	}

	/**
	 * Apply resolvable post IDs before pagination. URL filtering covers other rules.
	 *
	 * @param array  $ids      Existing exclusions.
	 * @param string $provider Core provider.
	 */
	public function exclude_posts( array $ids, string $provider ): array {
		if ( 'posts' !== $provider ) {
			return $ids;
		}
		$blog = get_current_blog_id();
		if ( ! isset( $this->ids[ $blog ] ) ) {
			$this->ids[ $blog ] = array();
			$rules              = $this->rules();
			foreach ( array_slice( $rules, 0, 25 ) as $rule ) {
				if ( empty( $rule['enabled'] ) || ! is_string( $rule['source'] ?? null ) ) {
					continue;
				}
				$id = Sitemaps::post_id( home_url( $rule['source'] ) );
				if ( $id && $this->lookup( (string) get_permalink( $id ) ) ) {
					$this->ids[ $blog ][] = $id;
				}
			}
		}
		return array_unique( array_merge( $ids, $this->ids[ $blog ] ) );
	}

	/** Register admin navigation even when the feature is paused. */
	public function register_pages(): void {
		Navigation::register_page( 'links', 'missing', 'redirects.missing', static fn( $s ) => \FlagshipSEO\Redirects\Controls::render( $s['redirects'], $s['modules']['redirects'], true ) );
		foreach ( array( 'technical', 'links' ) as $screen ) {
			Navigation::register_page( $screen, 'redirects', 'redirects.page', static fn( $s ) => \FlagshipSEO\Redirects\Controls::render( $s['redirects'], $s['modules']['redirects'] ) );
		}
	}
}
