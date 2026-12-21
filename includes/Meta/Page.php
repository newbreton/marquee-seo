<?php
/**
 * Metadata context of the current public WordPress query.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Meta;

use FlagshipSEO\UX\Copy;

use WP_Post;
use WP_Post_Type;
use WP_Term;
use WP_User;

/** Resolves title variables, description sources, and canonical URLs. */
final class Page {

	/**
	 * The current query's post, term, author, or post type.
	 *
	 * @var mixed
	 */
	private mixed $queried;

	/**
	 * Use the current query or an explicit subject for editor previews.
	 *
	 * @param WP_Post|WP_Term|null $preview_subject Item being edited, if any.
	 */
	public function __construct( private WP_Post|WP_Term|null $preview_subject = null ) {
		$this->queried = $preview_subject ?? get_queried_object();
	}

	/**
	 * Return the post or term that owns manual overrides on this query.
	 *
	 * @return WP_Post|WP_Term|null Object with registered metadata.
	 */
	public function subject(): WP_Post|WP_Term|null {
		return $this->queried instanceof WP_Post || $this->queried instanceof WP_Term ? $this->queried : null;
	}

	/**
	 * Return the title template for this query.
	 *
	 * @param array $templates Saved context and post type templates.
	 * @return string Selected template.
	 */
	public function template( array $templates ): string {
		$templates  = apply_filters( 'mrqseo_title_templates', $templates, $this->queried );
		$contexts   = $templates['contexts'];
		$taxonomies = isset( $templates['taxonomies'] ) && is_array( $templates['taxonomies'] ) ? $templates['taxonomies'] : array();
		if ( null !== $this->preview_subject ) {
			if ( $this->preview_subject instanceof WP_Term ) {
				return $taxonomies[ $this->preview_subject->taxonomy ] ?? $contexts['archive'];
			}
			if ( 'page' === get_option( 'show_on_front' ) ) {
				if ( (int) get_option( 'page_on_front' ) === $this->preview_subject->ID ) {
					return $contexts['home'];
				}
				if ( (int) get_option( 'page_for_posts' ) === $this->preview_subject->ID ) {
					return $contexts['archive'];
				}
			}
			return $templates['post_types'][ $this->preview_subject->post_type ] ?? $contexts['singular'];
		}
		return match ( true ) {
			is_404()   => $contexts['404'],
			is_search() => $contexts['search'],
			is_front_page() => $contexts['home'],
			is_singular() && $this->queried instanceof WP_Post => $templates['post_types'][ $this->queried->post_type ] ?? $contexts['singular'],
			$this->queried instanceof WP_Term => $taxonomies[ $this->queried->taxonomy ] ?? $contexts['archive'],
			default => $contexts['archive'],
		};
	}

	/**
	 * Resolve one requested variable using the main query and cached metadata.
	 *
	 * @param string $key        Placeholder name.
	 * @param array  $core_parts The document title parts supplied by WordPress.
	 * @return string Plain variable value.
	 */
	public function variable( string $key, array $core_parts ): string {
		$post    = $this->queried instanceof WP_Post ? $this->queried : null;
		$term    = $this->queried instanceof WP_Term ? $this->queried : null;
		$private = $this->is_private();
		$date    = null === $this->preview_subject && is_date();
		$value   = match ( strtolower( $key ) ) {
			'title'    => $core_parts['title'] ?? '',
			'sitename' => get_bloginfo( 'name' ),
			'tagline'  => get_bloginfo( 'description' ),
			'sep'      => apply_filters( 'document_title_separator', '-' ),
			'category' => $post ? ( get_the_category( $post->ID )[0]->name ?? '' ) : ( 'category' === ( $term->taxonomy ?? '' ) ? $term->name : '' ),
			'author'   => $post ? get_the_author_meta( 'display_name', $post->post_author ) : ( $this->queried instanceof WP_User ? $this->queried->display_name : '' ),
			'date'     => $post ? get_the_date( '', $post ) : ( $date ? ( $core_parts['title'] ?? '' ) : '' ),
			'modified' => $post ? get_the_modified_date( '', $post ) : '',
			'year'     => $date ? $this->date_part( 'year', 0, 4 ) : wp_date( 'Y' ),
			'page'     => $core_parts['page'] ?? ( null === $this->preview_subject ? $this->page_label() : '' ),
			'excerpt'  => $post && ! $private ? Descriptions::excerpt_or_cache( $post ) : '',
			'term'     => $term->name ?? '',
			default    => $private ? '' : $this->custom_field( $key ),
		};
		return Fields::text( $value );
	}

	/**
	 * Return the description to emit, using the manual override first.
	 *
	 * @return string Description or an empty string.
	 */
	public function description(): string {
		if ( $this->is_private() || is_preview() ) {
			return '';
		}
		$manual = Fields::text( Fields::get( $this->subject(), 'description' ) );
		if ( '' !== $manual ) {
			return $manual;
		}
		return $this->queried instanceof WP_Post ? Descriptions::excerpt_or_cache( $this->queried ) : '';
	}

	/**
	 * Return the canonical for the current query, including archive pagination.
	 *
	 * @return string Canonical URL or an empty string.
	 */
	public function canonical(): string {
		if ( is_search() || is_404() || is_preview() ) {
			return '';
		}
		$manual = Fields::url( Fields::get( $this->subject(), 'canonical' ) );
		if ( '' !== $manual ) {
			return $manual;
		}
		if ( is_singular() && $this->queried instanceof WP_Post ) {
			return Fields::url( wp_get_canonical_url( $this->queried ) );
		}

		$base = match ( true ) {
			is_front_page() => home_url( '/' ),
			is_home() && $this->queried instanceof WP_Post => get_permalink( $this->queried ),
			$this->queried instanceof WP_Term => get_term_link( $this->queried ),
			$this->queried instanceof WP_Post_Type => get_post_type_archive_link( $this->queried->name ),
			$this->queried instanceof WP_User => get_author_posts_url( $this->queried->ID, $this->queried->user_nicename ),
			is_day() => get_day_link( $this->date_part( 'year', 0, 4 ), $this->date_part( 'monthnum', 4, 2 ), $this->date_part( 'day', 6, 2 ) ),
			is_month() => get_month_link( $this->date_part( 'year', 0, 4 ), $this->date_part( 'monthnum', 4, 2 ) ),
			is_year() => get_year_link( $this->date_part( 'year', 0, 4 ) ),
			default => '',
		};
		$base = Fields::url( $base );
		$page = (int) get_query_var( 'paged' );
		return '' !== $base && $page > 1 ? self::paginate( $base, $page ) : $base;
	}

	/**
	 * Determine whether the queried post is private or password-protected.
	 *
	 * @return bool Whether public metadata should be restricted.
	 */
	public function is_private(): bool {
		return $this->queried instanceof WP_Post && ( 'private' === $this->queried->post_status || '' !== $this->queried->post_password );
	}

	/**
	 * Provide a page label when the theme has not initialized WordPress's loop globals.
	 *
	 * @return string Localized pagination label.
	 */
	private function page_label(): string {
		$page = max( (int) get_query_var( 'page' ), (int) get_query_var( 'paged' ) );
		if ( $page < 2 || is_404() ) {
			return '';
		}
		/* translators: %s: Current page number. */
		return sprintf( Copy::text( 'meta.number' ), number_format_i18n( $page ) );
	}

	/**
	 * Add pagination to the canonical archive URL without request query arguments.
	 *
	 * @param string $base Base canonical archive URL.
	 * @param int    $page Current page number.
	 * @return string Archive page URL.
	 */
	private static function paginate( string $base, int $page ): string {
		global $wp_rewrite;
		if ( ! $wp_rewrite->using_permalinks() || wp_parse_url( $base, PHP_URL_QUERY ) ) {
			return add_query_arg( 'paged', $page, $base );
		}
		if ( $wp_rewrite->using_index_permalinks() && untrailingslashit( $base ) === untrailingslashit( home_url( '/' ) ) ) {
			$base = home_url( '/' . $wp_rewrite->index );
		}
		return trailingslashit( $base ) . user_trailingslashit( $wp_rewrite->pagination_base . '/' . $page, 'paged' );
	}

	/**
	 * Resolve query variables in both plain and pretty date permalinks.
	 *
	 * @param string $key    WordPress date query variable.
	 * @param int    $offset Starting position in the compact date query.
	 * @param int    $length Number of digits to read.
	 * @return int Date component.
	 */
	private function date_part( string $key, int $offset, int $length ): int {
		$value = (int) get_query_var( $key );
		return $value > 0 ? $value : (int) substr( (string) get_query_var( 'm' ), $offset, $length );
	}

	/**
	 * Read a scalar public custom field explicitly named in the title template.
	 *
	 * @param string $variable Custom field placeholder.
	 * @return mixed Stored scalar, or an empty string.
	 */
	private function custom_field( string $variable ): mixed {
		if ( ! preg_match( '/\Acf_(?:\{([a-z0-9_.:-]+)\}|([a-z0-9_.:-]+))\z/i', $variable, $matches, PREG_UNMATCHED_AS_NULL ) ) {
			return '';
		}

		$key = $matches[1] ?? $matches[2];
		if ( $this->queried instanceof WP_Post && ! is_protected_meta( $key, 'post' ) ) {
			return get_post_meta( $this->queried->ID, $key, true );
		}
		if ( $this->queried instanceof WP_Term && ! is_protected_meta( $key, 'term' ) ) {
			return get_term_meta( $this->queried->term_id, $key, true );
		}
		return '';
	}
}
