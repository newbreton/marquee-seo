<?php
/**
 * Search appearance module.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\UX\Copy;

use FlagshipSEO\UX\Navigation;

use FlagshipSEO\Appearance\Controls;
use FlagshipSEO\Appearance\Rules;
use FlagshipSEO\Module;
use FlagshipSEO\Settings;
use WP_Post;
use WP_Term;

/** Applies snippet settings and archive indexing policies. */
final class SearchAppearance implements Module {
	/** Module key. */
	public const ID = 'search-appearance';

	/** Background hook that primes WordPress's published author cache. */
	public const AUTHOR_JOB = 'mrqseo_prime_author_count';

	/**
	 * Configure front-end output.
	 *
	 * @param Settings     $settings  Site settings.
	 * @param SeoConflicts $conflicts Active SEO plugin detector.
	 */
	public function __construct( private Settings $settings, private SeoConflicts $conflicts ) {}

	/** Return the module key. */
	public function id(): string {
		return self::ID;
	}

	/** Return the module label. */
	public function label(): string {
		return Copy::text( 'search-appearance.switch' );
	}

	/** Register output, background work, and the authorized editor integration. */
	public function boot(): void {
		add_action( 'wp', array( $this, 'configure' ) );
		add_action( 'admin_init', array( self::class, 'schedule_author_check' ) );
		add_action( 'transition_post_status', array( self::class, 'schedule_author_check' ), 20, 0 );
		add_action(
			self::AUTHOR_JOB,
			static function (): void {
				is_multi_author();
			}
		);
		add_action( 'mrqseo_editor_snippet_controls', array( Controls::class, 'overrides' ) );
		add_action( 'mrqseo_editor_save', array( self::class, 'save_overrides' ), 10, 2 );
	}

	/** Queue a background refresh when WordPress has no current author count. */
	public static function schedule_author_check(): void {
		if ( false === get_transient( 'is_multi_author' ) ) {
			wp_schedule_single_event( time(), self::AUTHOR_JOB );
		}
	}

	/** Configure robots and author redirects for the resolved HTML query. */
	public function configure(): void {
		if ( is_feed() || is_embed() || is_robots() || is_trackback() || is_preview() || $this->conflicts->active_plugins() ) {
			return;
		}
		$options  = $this->settings->get()['appearance'];
		$indexing = $options['indexing'];
		$queried  = get_queried_object();
		$subject  = $queried instanceof WP_Post || $queried instanceof WP_Term ? $queried : null;
		$controls = array_replace( $options['snippets'], self::get_overrides( $subject ) );

		if ( is_search() && ! $indexing['search'] ) {
			remove_filter( 'wp_robots', 'wp_robots_noindex_search' );
		}
		$noindex = ( $indexing['pagination'] && max( (int) get_query_var( 'page' ), (int) get_query_var( 'paged' ), (int) get_query_var( 'cpage' ) ) >= 2 )
			|| ( $indexing['date'] && is_date() )
			|| ( $indexing['search'] && is_search() )
			|| ( $indexing['attachment'] && is_attachment() )
			|| ( $subject instanceof WP_Term && ! empty( $indexing['taxonomies'][ $subject->taxonomy ] ) );

		if ( is_author() ) {
			if ( 'redirect' === $indexing['author'] ) {
				add_action( 'template_redirect', array( self::class, 'redirect_author' ), 9 );
			} else {
				// Use core's read-through cache and the same filtered decision as the sitemap.
				$noindex = $noindex || 'noindex' === $indexing['author'] || ! is_multi_author();
			}
		}
		// Runs before the Meta module records the final directives for its toolbar.
		add_filter( 'wp_robots', static fn ( array $robots ): array => Rules::robots( $robots, $controls, $noindex ), 20 );
	}

	/** Send author archives to the site's homepage. */
	public static function redirect_author(): void {
		if ( wp_safe_redirect( home_url( '/' ), 301, 'Flagship SEO' ) ) {
			exit;
		}
	}

	/**
	 * Read per-object overrides without imposing global defaults.
	 *
	 * @param WP_Post|WP_Term|null $subject Queried or edited object.
	 * @return array Explicit robot directive overrides.
	 */
	public static function get_overrides( WP_Post|WP_Term|null $subject ): array {
		$value = match ( true ) {
			$subject instanceof WP_Post => get_post_meta( $subject->ID, Rules::META, true ),
			$subject instanceof WP_Term => get_term_meta( $subject->term_id, Rules::META, true ),
			default => array(),
		};
		return Rules::snippets( $value, false );
	}

	/**
	 * Save settings submitted through the editor's verified save action.
	 *
	 * @param WP_Post|WP_Term $subject Authorized object.
	 * @param array           $values  Unslashed editor fields.
	 */
	public static function save_overrides( WP_Post|WP_Term $subject, array $values ): void {
		if ( ! is_array( $values['snippets'] ?? null ) ) {
			return;
		}
		$type     = $subject instanceof WP_Post ? 'post' : 'term';
		$id       = $subject instanceof WP_Post ? $subject->ID : $subject->term_id;
		$controls = Rules::snippets( $values['snippets'], false );
		if ( $controls ) {
			update_metadata( $type, $id, Rules::META, $controls );
		} else {
			delete_metadata( $type, $id, Rules::META );
		}
	}

	/** Register admin navigation even when the feature is paused. */
	public function register_pages(): void {
		Navigation::register_page( 'appearance', 'appearance', 'search-appearance.page', static fn( $s ) => \FlagshipSEO\Appearance\Controls::settings( $s['appearance'], $s['modules']['search-appearance'] ) );
	}
}
