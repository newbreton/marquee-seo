<?php
/**
 * Virtual llms.txt output.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Ai;

use FlagshipSEO\Editor\Focus;
use FlagshipSEO\Settings;
use FlagshipSEO\Workspace\Query as WorkspaceQuery;

/** Serve a plain guide built from priority pages when switched on. */
final class Llms {

	/** Whether the current request asks for the guide file. */
	public static function requested(): bool {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only path check compared to a literal.
		$uri  = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		return 'llms.txt' === ltrim( $path, '/' );
	}

	/** Serve llms.txt when the option is on; otherwise leave the request alone. */
	public static function serve(): void {
		if ( ! self::requested() ) {
			return;
		}
		$settings = Settings::site()->get();
		if ( empty( $settings['modules']['ai-discovery'] ) || empty( $settings['ai-discovery']['llms'] ) ) {
			return;
		}
		nocache_headers();
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text file with plain-text fields.
		echo self::content();
		exit;
	}

	/** Build the plain-text guide from pages marked as priority. */
	public static function content(): string {
		$title   = trim( wp_strip_all_tags( (string) get_option( 'blogname' ) ) );
		$tagline = trim( wp_strip_all_tags( (string) get_option( 'blogdescription' ) ) );
		$out     = '# ' . $title . "\n\n" . ( '' !== $tagline ? '> ' . $tagline . "\n\n" : '' );
		$types   = array_values( array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) ) );
		$query   = new \WP_Query(
			array(
				'post_type'           => $types,
				'post_status'         => 'publish',
				'has_password'        => false,
				'posts_per_page'      => 100,
				'orderby'             => 'title',
				'order'               => 'ASC',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Bounded guide query runs only for an explicit llms.txt request.
				'meta_query'          => array(
					array(
						'key'   => Focus::PRIORITY,
						'value' => '1',
					),
				),
			)
		);

		foreach ( $query->posts as $post ) {
			if ( function_exists( 'is_post_publicly_viewable' ) && ! is_post_publicly_viewable( $post ) ) {
				continue;
			}
			$name = trim( (string) preg_replace( '/[\s\p{Z}]+/u', ' ', wp_strip_all_tags( get_the_title( $post ) ) ) );
			$url  = (string) get_permalink( $post );
			if ( '' === $name || '' === $url ) {
				continue;
			}
			$name        = str_replace( array( '[', ']' ), array( '(', ')' ), $name );
			$description = trim( (string) preg_replace( '/[\s\p{Z}]+/u', ' ', wp_strip_all_tags( (string) get_post_meta( $post->ID, WorkspaceQuery::DESCRIPTION, true ) ) ) );
			$out        .= '- [' . $name . '](' . $url . ')' . ( '' !== $description ? ': ' . $description : '' ) . "\n";
		}

		return rtrim( $out, "\n" ) . "\n";
	}
}
