<?php
/**
 * Keep WooCommerce shop pages out of search results.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Woo;

/** Read the pages WooCommerce stores in its own options. */
final class Pages {

	/**
	 * Page IDs configured in WooCommerce.
	 *
	 * @return list<int> Page IDs.
	 */
	public static function ids(): array {
		$spec = require dirname( __DIR__, 2 ) . '/data/woocommerce.php';
		$ids  = array();
		foreach ( $spec['page_options'] as $option ) {
			$raw = get_option( $option );
			$id  = is_string( $raw ) || is_int( $raw ) ? filter_var( $raw, FILTER_VALIDATE_INT ) : false;
			if ( false !== $id && $id > 0 ) {
				$ids[] = $id;
			}
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * Hide cart, checkout and account pages from search engines.
	 *
	 * @param array $robots Current robots directives.
	 * @return array Directives to be emitted by WordPress core.
	 */
	public static function robots( array $robots ): array {
		if ( ! Options::active() || empty( Options::current()['hide-pages'] ) || ! is_singular() || ! is_page() ) {
			return $robots;
		}
		if ( ! in_array( get_queried_object_id(), self::ids(), true ) ) {
			return $robots;
		}
		unset( $robots['index'], $robots['all'] );
		$robots['noindex'] = true;
		return $robots;
	}
}
