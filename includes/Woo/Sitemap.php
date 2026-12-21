<?php
/**
 * Leave hidden WooCommerce products out of the sitemap.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Woo;

/** Restrict the native product sitemap query using WooCommerce visibility terms. */
final class Sitemap {

	/**
	 * Exclude products hidden from both the catalog and search.
	 *
	 * @param array  $args      Sitemap query arguments.
	 * @param string $post_type Sitemap post type.
	 * @return array Query arguments.
	 */
	public static function query( array $args, string $post_type = '' ): array {
		if ( 'product' !== $post_type || ! Options::active() || empty( Options::current()['sitemap-products'] ) ) {
			return $args;
		}
		$spec = require dirname( __DIR__, 2 ) . '/data/woocommerce.php';
		$tax  = $spec['visibility']['taxonomy'];
		if ( ! taxonomy_exists( $tax ) ) {
			return $args;
		}
		// A product is visible if either WooCommerce channel remains open.
		$visible = array( 'relation' => 'OR' );
		foreach ( $spec['visibility']['terms'] as $term ) {
			$visible[] = array(
				'taxonomy'         => $tax,
				'field'            => 'slug',
				'terms'            => array( $term ),
				'operator'         => 'NOT IN',
				'include_children' => false,
			);
		}
		$query = isset( $args['tax_query'] ) && is_array( $args['tax_query'] ) && $args['tax_query'] ? $args['tax_query'] : array();
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Restrict the native sitemap query to visible products.
		$args['tax_query'] = $query
			? array(
				'relation' => 'AND',
				$query,
				$visible,
			)
			: array( $visible );
		return $args;
	}
}
