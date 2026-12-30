<?php
/**
 * Recognized SEO plugins and their standard entry points.
 *
 * @package FlagshipSEO
 */

defined( 'ABSPATH' ) || exit;

return array(
	array(
		__( 'Yoast SEO', 'flagship-seo' ),
		array( 'wordpress-seo/wp-seo.php', 'wordpress-seo-premium/wp-seo-premium.php' ),
	),
	array(
		__( 'Rank Math', 'flagship-seo' ),
		array( 'seo-by-rank-math/rank-math.php', 'seo-by-rank-math-pro/rank-math-pro.php' ),
	),
	array(
		__( 'All in One SEO (AIOSEO)', 'flagship-seo' ),
		array( 'all-in-one-seo-pack/all_in_one_seo_pack.php', 'all-in-one-seo-pack-pro/all_in_one_seo_pack.php' ),
	),
	array(
		__( 'SEOPress', 'flagship-seo' ),
		array( 'wp-seopress/seopress.php', 'wp-seopress-pro/seopress-pro.php' ),
	),
	array( __( 'Slim SEO', 'flagship-seo' ), array( 'slim-seo/slim-seo.php' ) ),
	array( __( 'The SEO Framework', 'flagship-seo' ), array( 'autodescription/autodescription.php' ) ),
);
