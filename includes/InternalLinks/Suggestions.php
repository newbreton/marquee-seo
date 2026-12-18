<?php
/**
 * Editor suggestions for internal links.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\InternalLinks;

use FlagshipSEO\Editor\Focus;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\Workspace\Query as WorkspaceQuery;
use WP_Post;

/** Rank related pages locally and offer copy-link buttons in the editor. */
final class Suggestions {

	/** Words ignored while matching topics. */
	private const STOPWORDS = array( 'the', 'and', 'for', 'with', 'that', 'this', 'from', 'your', 'you', 'are', 'was', 'were', 'have', 'has', 'had', 'how', 'what', 'why', 'when', 'where', 'which', 'who', 'will', 'can', 'not', 'but', 'all', 'any', 'our', 'their', 'they', 'them', 'then', 'than', 'into', 'onto', 'over', 'under', 'about', 'more', 'most', 'some', 'such', 'only', 'also', 'very', 'just', 'like', 'make', 'made', 'use', 'used', 'using', 'site', 'page', 'pages', 'post', 'posts', 'here', 'there', 'been', 'being', 'does', 'did', 'its', 'out', 'off', 'too', 'via', 'per' );

	/**
	 * Extract unique meaningful words from text.
	 *
	 * @param string $text Input text.
	 * @return list<string> Tokens.
	 */
	public static function tokens( string $text ): array {
		$lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
		$words = preg_split( '/[^\p{L}\p{N}]+/u', $lower, -1, PREG_SPLIT_NO_EMPTY );
		$kept  = array();
		foreach ( is_array( $words ) ? $words : array() as $word ) {
			$length = function_exists( 'mb_strlen' ) ? mb_strlen( $word, 'UTF-8' ) : strlen( $word );
			if ( $length >= 3 && ! in_array( $word, self::STOPWORDS, true ) ) {
				$kept[] = $word;
			}
		}
		return array_values( array_unique( $kept ) );
	}

	/**
	 * Rank candidate pages for a source page.
	 *
	 * @param array $source     Source id, tokens and topics.
	 * @param array $candidates Candidate rows.
	 * @param int   $limit      Maximum results.
	 * @return list<int> Ranked post IDs.
	 */
	public static function rank( array $source, array $candidates, int $limit = 8 ): array {
		$source_tokens = (array) ( $source['tokens'] ?? array() );
		$source_topics = (array) ( $source['topics'] ?? array() );
		$scored        = array();
		foreach ( $candidates as $candidate ) {
			if ( ! empty( $candidate['linked'] ) || ( isset( $source['id'] ) && (int) $candidate['id'] === (int) $source['id'] ) ) {
				continue;
			}
			$score = count( array_intersect( $source_tokens, (array) ( $candidate['tokens'] ?? array() ) ) )
				+ 2 * count( array_intersect( $source_topics, (array) ( $candidate['topics'] ?? array() ) ) );
			if ( $score > 0 ) {
				$scored[] = array(
					'id'    => (int) $candidate['id'],
					'score' => $score + ( ! empty( $candidate['priority'] ) ? 3 : 0 ),
					'title' => (string) ( $candidate['title'] ?? '' ),
				);
			}
		}
		usort(
			$scored,
			static function ( array $a, array $b ): int {
				if ( $a['score'] !== $b['score'] ) {
					return $b['score'] <=> $a['score'];
				}
				$title = strcasecmp( $a['title'], $b['title'] );
				return 0 !== $title ? $title : ( $a['id'] <=> $b['id'] );
			}
		);
		return array_column( array_slice( $scored, 0, max( 0, $limit ) ), 'id' );
	}

	/**
	 * Build ranked suggestions for one post.
	 *
	 * @param WP_Post $post  Subject post.
	 * @param int     $limit Maximum suggestions.
	 * @return list<array{id: int, title: string, url: string}> Suggestions.
	 */
	public static function items( WP_Post $post, int $limit = 8 ): array {
		$source_tokens = self::tokens( get_the_title( $post ) );
		$phrases       = Focus::get( $post )['phrases'];
		$phrase_tokens = self::tokens( implode( ' ', array_map( 'strval', (array) $phrases ) ) );
		$source        = array(
			'id'     => (int) $post->ID,
			'tokens' => array_values( array_unique( array_merge( $source_tokens, $phrase_tokens ) ) ),
			'topics' => array_values( array_unique( array_merge( self::terms_tokens( $post ), $phrase_tokens ) ) ),
		);

		$linked_ids  = array();
		$linked_urls = array();
		$stored      = get_post_meta( $post->ID, Index::META, true );
		foreach ( is_array( $stored ) ? $stored : array() as $link ) {
			if ( (int) ( $link['post'] ?? 0 ) > 0 ) {
				$linked_ids[] = (int) $link['post'];
			}
			if ( is_string( $link['url'] ?? null ) ) {
				$linked_urls[ Reports::key( $link['url'] ) ] = true;
			}
		}

		$args  = array(
			'post_type'      => Index::types(),
			'post_status'    => 'publish',
			'posts_per_page' => 200, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- Bounded suggestion pool.
			'orderby'        => 'modified ID',
			'order'          => 'DESC',
			'no_found_rows'  => true,
			'has_password'   => false,
		);
		$posts = get_posts( $args );
		if ( 200 === count( $posts ) ) {
			// Include older priority pages and title matches outside the recent pool.
			$extra = array(
				'meta_key'   => Focus::PRIORITY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Only on large sites.
				'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Priority pool.
			);
			$posts = array_merge( $posts, get_posts( $extra + $args ) );
			foreach ( array_slice( $source['tokens'], 0, 3 ) as $token ) {
				$posts = array_merge(
					$posts,
					get_posts(
						array(
							's'              => $token,
							'search_columns' => array( 'post_title' ),
							'posts_per_page' => 30,
						) + $args
					)
				);
			}
		}
		$candidates = array();
		$map        = array();
		foreach ( $posts as $candidate ) {
			if ( ! $candidate instanceof WP_Post || isset( $map[ $candidate->ID ] ) || (int) $candidate->ID === (int) $post->ID || ! is_post_publicly_viewable( $candidate ) ) {
				continue;
			}
			if ( '1' === (string) get_post_meta( $candidate->ID, WorkspaceQuery::NOINDEX, true ) ) {
				continue;
			}
			$url = (string) get_permalink( $candidate );
			if ( ! $url || apply_filters( 'mrqseo_sitemap_is_redirected', false, $url ) ) {
				continue;
			}
			$phrase            = Focus::get( $candidate )['phrases'];
			$tokens            = self::tokens( implode( ' ', array_map( 'strval', (array) $phrase ) ) );
			$row               = array(
				'id'       => (int) $candidate->ID,
				'title'    => wp_strip_all_tags( get_the_title( $candidate ) ),
				'url'      => $url,
				'tokens'   => array_values( array_unique( array_merge( self::tokens( get_the_title( $candidate ) ), $tokens ) ) ),
				'topics'   => array_values( array_unique( array_merge( self::terms_tokens( $candidate ), $tokens ) ) ),
				'priority' => Focus::priority( $candidate ),
				'linked'   => in_array( (int) $candidate->ID, $linked_ids, true ) || isset( $linked_urls[ Reports::key( $url ) ] ),
			);
			$candidates[]      = $row;
			$map[ $row['id'] ] = $row;
		}

		$results = array();
		foreach ( self::rank( $source, $candidates, $limit ) as $id ) {
			if ( isset( $map[ $id ] ) ) {
				$results[] = array(
					'id'    => $id,
					'title' => $map[ $id ]['title'],
					'url'   => $map[ $id ]['url'],
				);
			}
		}
		return $results;
	}

	/**
	 * Tokens from public taxonomy terms attached to a post.
	 *
	 * @param WP_Post $post Post.
	 * @return list<string> Topic tokens.
	 */
	private static function terms_tokens( WP_Post $post ): array {
		$tokens  = array();
		$default = (int) get_option( 'default_category' );
		foreach ( get_object_taxonomies( $post->post_type ) as $taxonomy ) {
			if ( ! is_taxonomy_viewable( $taxonomy ) ) {
				continue;
			}
			$terms = get_the_terms( $post, $taxonomy );
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				if ( ! $term instanceof \WP_Term || ( 'category' === $taxonomy && (int) $term->term_id === $default ) ) {
					continue;
				}
				$tokens = array_merge( $tokens, self::tokens( $term->name ) );
			}
		}
		return $tokens;
	}

	/**
	 * Render the editor suggestions section.
	 *
	 * @param mixed $subject Editor item.
	 */
	public static function render( $subject ): void {
		if ( ! $subject instanceof WP_Post || ! current_user_can( 'edit_post', $subject->ID ) ) {
			return;
		}
		$items = self::items( $subject );
		echo '<section class="mrqseo-internal-suggestions">';
		echo '<h3>' . esc_html( Copy::text( 'internal-links.editor-title' ) ) . '</h3>';
		echo '<p>' . esc_html( Copy::text( 'internal-links.editor-intro' ) ) . '</p>';
		if ( ! $items ) {
			echo '<p>' . esc_html( Copy::text( 'internal-links.editor-empty' ) ) . '</p>';
		} else {
			echo '<ul class="mrqseo-suggestions">';
			foreach ( $items as $item ) {
				echo '<li><a href="' . esc_url( $item['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $item['title'] ) . '</a> ';
				echo '<button type="button" class="button" data-mrqseo-copy data-url="' . esc_url( $item['url'] ) . '" data-copied="' . esc_attr( Copy::text( 'internal-links.editor-copied' ) ) . '" data-label="' . esc_attr( Copy::text( 'internal-links.editor-copy' ) ) . '">' . esc_html( Copy::text( 'internal-links.editor-copy' ) ) . '</button></li>';
			}
			echo '</ul>';
		}
		echo '</section>';
	}
}
