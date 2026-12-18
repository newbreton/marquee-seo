<?php
/**
 * Simple per-page search status for lists and the bulk editor.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Workspace;

use FlagshipSEO\Editor\Focus;
use FlagshipSEO\Meta\Descriptions;
use FlagshipSEO\Meta\Fields;
use FlagshipSEO\UX\Copy;
use WP_Post;

/** Summarize saved metadata without reading page content. */
final class Status {
	public const GOOD      = 'good';
	public const BETTER    = 'better';
	public const ATTENTION = 'attention';

	/** Icons paired with each visible status label. */
	private const ICONS = array(
		self::GOOD      => 'yes-alt',
		self::BETTER    => 'flag',
		self::ATTENTION => 'warning',
	);

	/** Translated label keys. */
	private const LABELS = array(
		self::GOOD      => 'ui.good',
		self::BETTER    => 'ui.better',
		self::ATTENTION => 'ui.attention',
	);

	/**
	 * Read the manual search title.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function title( WP_Post $post ): string {
		return Fields::text( Fields::get( $post, 'title' ) );
	}

	/**
	 * Read the description that can appear in search results.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function description( WP_Post $post ): string {
		$manual = Fields::text( Fields::get( $post, 'description' ) );
		return '' !== $manual ? $manual : Descriptions::excerpt_or_cache( $post );
	}

	/**
	 * Whether the post is hidden from search engines.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function hidden( WP_Post $post ): bool {
		return rest_sanitize_boolean( Fields::get( $post, 'noindex' ) );
	}

	/**
	 * Whether the owner marked the post as a priority page.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function priority( WP_Post $post ): bool {
		return Focus::priority( $post );
	}

	/**
	 * Choose the highest-priority status for a post.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function level( WP_Post $post ): string {
		if ( self::hidden( $post ) || '' === self::description( $post ) ) {
			return self::ATTENTION;
		}
		return '' === self::title( $post ) ? self::BETTER : self::GOOD;
	}

	/**
	 * Explain the status in one sentence.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function tooltip( WP_Post $post ): string {
		$hidden  = self::hidden( $post );
		$missing = '' === self::description( $post );
		if ( $hidden && $missing ) {
			return Copy::text( 'workspace.tip-hidden-missing' );
		}
		if ( $hidden ) {
			return Copy::text( 'workspace.tip-hidden' );
		}
		if ( $missing ) {
			return Copy::text( 'workspace.tip-missing' );
		}
		if ( '' === self::title( $post ) ) {
			return Copy::text( 'workspace.tip-better' );
		}
		return Copy::text( 'workspace.tip-good' );
	}

	/**
	 * Return the visible label, tooltip, icon and stable level.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function state( WP_Post $post ): array {
		$level = self::level( $post );
		return array(
			'level'   => $level,
			'label'   => Copy::text( self::LABELS[ $level ] ),
			'tooltip' => self::tooltip( $post ),
			'icon'    => self::ICONS[ $level ],
		);
	}

	/**
	 * Render a status label with an icon and tooltip.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render( WP_Post $post ): void {
		$state = self::state( $post );
		echo '<span class="mrqseo-seo-status" data-level="' . esc_attr( $state['level'] ) . '" title="' . esc_attr( $state['tooltip'] ) . '"><span class="dashicons dashicons-' . esc_attr( $state['icon'] ) . '" aria-hidden="true"></span> <span class="mrqseo-seo-label">' . esc_html( $state['label'] ) . '</span><span class="mrqseo-seo-tip screen-reader-text">: ' . esc_html( $state['tooltip'] ) . '</span></span>';
	}
}
