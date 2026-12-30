<?php
/**
 * Meta key, table and template mappings for other SEO plugins.
 *
 * Each source lists the plugin files used for detection, template variable
 * translation, field mappings (post meta keys and optional table columns),
 * global title template locations and redirect storage.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'yoast'     => array(
		'label'     => __( 'Yoast SEO', 'flagship-seo' ),
		'files'     => array(
			'wordpress-seo/wp-seo.php',
			'wordpress-seo-premium/wp-seo-premium.php',
		),
		'tokens'    => array(
			'pattern' => '/%%([a-z0-9_-]+(?:\([^%]*\))?)%%/i',
			'map'     => array(
				'title'      => '%title%',
				'sitename'   => '%sitename%',
				'sitedesc'   => '%tagline%',
				'sep'        => '%sep%',
				'page'       => '%page%',
				'date'       => '%date%',
				'mod_date'   => '%modified%',
				'excerpt'    => '%excerpt%',
				'term_title' => '%term%',
				'category'   => '%category%',
				'name'       => '%author%',
			),
		),
		'fields'    => array(
			'title'              => array(
				'meta' => array( '_yoast_wpseo_title' ),
				'type' => 'text',
			),
			'description'        => array(
				'meta' => array( '_yoast_wpseo_metadesc' ),
				'type' => 'text',
			),
			'canonical'          => array(
				'meta' => array( '_yoast_wpseo_canonical' ),
				'type' => 'url',
			),
			'noindex'            => array(
				'meta' => array( '_yoast_wpseo_meta-robots-noindex' ),
				'type' => 'flag',
				'map'  => array( '1' => true ),
			),
			'nofollow'           => array(
				'meta' => array( '_yoast_wpseo_meta-robots-nofollow' ),
				'type' => 'flag',
				'map'  => array( '1' => true ),
			),
			'social_title'       => array(
				'meta' => array( '_yoast_wpseo_opengraph-title', '_yoast_wpseo_twitter-title' ),
				'type' => 'text',
			),
			'social_description' => array(
				'meta' => array( '_yoast_wpseo_opengraph-description', '_yoast_wpseo_twitter-description' ),
				'type' => 'text',
			),
			'social_image'       => array(
				'meta' => array( '_yoast_wpseo_opengraph-image-id', '_yoast_wpseo_opengraph-image', '_yoast_wpseo_twitter-image-id', '_yoast_wpseo_twitter-image' ),
				'type' => 'image',
			),
			'keyphrase'          => array(
				'meta'   => array( '_yoast_wpseo_focuskw' ),
				'extra'  => '_yoast_wpseo_focuskeywords',
				'type'   => 'keyphrase',
				'format' => 'yoast',
			),
		),
		'templates' => array(
			'option'   => 'wpseo_titles',
			'format'   => 'array',
			'contexts' => array(
				'home'    => array( 'title-home-wpseo' ),
				'archive' => array( 'title-archive-wpseo' ),
				'search'  => array( 'title-search-wpseo' ),
				'404'     => array( 'title-404-wpseo' ),
			),
			'types'    => array(
				array( 'title-%s' ),
			),
		),
		'redirects' => array(
			'kind'       => 'option',
			'option'     => 'wpseo-premium-redirects-base',
			'source'     => 'origin',
			'target'     => 'target',
			'code'       => 'type',
			'flag'       => 'format',
			'flag_allow' => array( 'plain' ),
		),
	),
	'rank-math' => array(
		'label'     => __( 'Rank Math', 'flagship-seo' ),
		'files'     => array(
			'seo-by-rank-math/rank-math.php',
			'seo-by-rank-math-pro/rank-math-pro.php',
		),
		'tokens'    => array(
			'pattern' => '/%([a-z][a-z0-9_-]*(?:\([^%]*\))?)%/i',
			'map'     => array(
				'title'       => '%title%',
				'sitename'    => '%sitename%',
				'sep'         => '%sep%',
				'sitedesc'    => '%tagline%',
				'term'        => '%term%',
				'page'        => '%page%',
				'date'        => '%date%',
				'modified'    => '%modified%',
				'excerpt'     => '%excerpt%',
				'author'      => '%author%',
				'currentyear' => '%year%',
			),
		),
		'fields'    => array(
			'title'              => array(
				'meta' => array( 'rank_math_title' ),
				'type' => 'text',
			),
			'description'        => array(
				'meta' => array( 'rank_math_description' ),
				'type' => 'text',
			),
			'canonical'          => array(
				'meta' => array( 'rank_math_canonical_url' ),
				'type' => 'url',
			),
			'noindex'            => array(
				'meta'  => array( 'rank_math_robots' ),
				'type'  => 'list',
				'value' => 'noindex',
			),
			'nofollow'           => array(
				'meta'  => array( 'rank_math_robots' ),
				'type'  => 'list',
				'value' => 'nofollow',
			),
			'social_title'       => array(
				'meta' => array( 'rank_math_facebook_title', 'rank_math_twitter_title' ),
				'type' => 'text',
			),
			'social_description' => array(
				'meta' => array( 'rank_math_facebook_description', 'rank_math_twitter_description' ),
				'type' => 'text',
			),
			'social_image'       => array(
				'meta' => array( 'rank_math_facebook_image_id', 'rank_math_facebook_image', 'rank_math_twitter_image_id', 'rank_math_twitter_image' ),
				'type' => 'image',
			),
			'keyphrase'          => array(
				'meta'   => array( 'rank_math_focus_keyword' ),
				'type'   => 'keyphrase',
				'format' => 'comma',
			),
		),
		'templates' => array(
			'option'   => 'rank-math-options-titles',
			'format'   => 'array',
			'contexts' => array(
				'home'   => array( 'homepage_title' ),
				'search' => array( 'search_title' ),
				'404'    => array( '404_title' ),
			),
			'types'    => array(
				array( 'pt_%s_title' ),
			),
		),
		'redirects' => array(
			'kind'           => 'table',
			'table'          => 'rank_math_redirections',
			'id'             => 'id',
			'sources'        => 'sources',
			'source_format'  => 'rankmath_sources',
			'target'         => 'url_to',
			'code'           => 'header_code',
			'status'         => 'status',
			'status_enabled' => array( 'active' ),
			'status_paused'  => array( 'inactive' ),
			'status_skip'    => array( 'trashed' ),
		),
	),
	'aioseo'    => array(
		'label'      => __( 'All in One SEO (AIOSEO)', 'flagship-seo' ),
		'files'      => array(
			'all-in-one-seo-pack/all_in_one_seo_pack.php',
			'all-in-one-seo-pack-pro/all_in_one_seo_pack.php',
		),
		'tokens'     => array(
			'pattern' => '/#([a-z][a-z0-9_]*)/i',
			'map'     => array(
				'post_title'         => '%title%',
				'site_title'         => '%sitename%',
				'tagline'            => '%tagline%',
				'separator_sa'       => '%sep%',
				'post_date'          => '%date%',
				'post_modified_date' => '%modified%',
				'page_number'        => '%page%',
				'post_excerpt'       => '%excerpt%',
				'post_category'      => '%category%',
				'author_name'        => '%author%',
				'current_year'       => '%year%',
			),
		),
		'post_table' => array(
			'name'                  => 'aioseo_posts',
			'id'                    => 'post_id',
			'robots_default_column' => 'robots_default',
		),
		'fields'     => array(
			'title'              => array(
				'meta'   => array( '_aioseop_title' ),
				'column' => array( 'title' ),
				'type'   => 'text',
			),
			'description'        => array(
				'meta'   => array( '_aioseop_description' ),
				'column' => array( 'description' ),
				'type'   => 'text',
			),
			'canonical'          => array(
				'meta'   => array( '_aioseop_custom_link' ),
				'column' => array( 'canonical_url' ),
				'type'   => 'url',
			),
			'noindex'            => array(
				'meta'   => array( '_aioseop_noindex' ),
				'column' => array( 'robots_noindex' ),
				'type'   => 'flag',
				'map'    => array(
					'1'    => true,
					'on'   => true,
					'true' => true,
					'yes'  => true,
				),
			),
			'nofollow'           => array(
				'meta'   => array( '_aioseop_nofollow' ),
				'column' => array( 'robots_nofollow' ),
				'type'   => 'flag',
				'map'    => array(
					'1'    => true,
					'on'   => true,
					'true' => true,
					'yes'  => true,
				),
			),
			'social_title'       => array(
				'column' => array( 'og_title', 'twitter_title' ),
				'type'   => 'text',
			),
			'social_description' => array(
				'column' => array( 'og_description', 'twitter_description' ),
				'type'   => 'text',
			),
			'social_image'       => array(
				'column' => array( 'og_image', 'twitter_image' ),
				'type'   => 'image',
			),
			'keyphrase'          => array(
				'meta'   => array( '_aioseop_keywords' ),
				'column' => array( 'keyphrases' ),
				'type'   => 'keyphrase',
				'format' => 'aioseo',
			),
		),
		'templates'  => array(
			'option'   => 'aioseo_options_dynamic',
			'format'   => 'json',
			'contexts' => array(),
			'types'    => array(
				array( 'searchAppearance', 'postTypes', '%s', 'title' ),
			),
		),
		'redirects'  => array(
			'kind'    => 'table',
			'table'   => 'aioseo_redirects',
			'id'      => 'id',
			'source'  => 'source_url',
			'target'  => 'target_url',
			'code'    => 'type',
			'regex'   => 'regex',
			'enabled' => 'enabled',
		),
	),
	'seopress'  => array(
		'label'     => __( 'SEOPress', 'flagship-seo' ),
		'files'     => array(
			'wp-seopress/seopress.php',
			'wp-seopress-pro/seopress-pro.php',
		),
		'tokens'    => array(
			'pattern' => '/%%([a-z0-9_-]+(?:\([^%]*\))?)%%/i',
			'map'     => array(
				'post_title'   => '%title%',
				'sitetitle'    => '%sitename%',
				'tagline'      => '%tagline%',
				'sep'          => '%sep%',
				'post_date'    => '%date%',
				'current_year' => '%year%',
				'post_excerpt' => '%excerpt%',
				'category'     => '%category%',
			),
		),
		'fields'    => array(
			'title'              => array(
				'meta' => array( '_seopress_titles_title' ),
				'type' => 'text',
			),
			'description'        => array(
				'meta' => array( '_seopress_titles_desc' ),
				'type' => 'text',
			),
			'canonical'          => array(
				'meta' => array( '_seopress_robots_canonical' ),
				'type' => 'url',
			),
			'noindex'            => array(
				'meta' => array( '_seopress_robots_index' ),
				'type' => 'flag',
				'map'  => array( 'no' => true ),
			),
			'nofollow'           => array(
				'meta' => array( '_seopress_robots_follow' ),
				'type' => 'flag',
				'map'  => array( 'no' => true ),
			),
			'social_title'       => array(
				'meta' => array( '_seopress_social_fb_title', '_seopress_social_twitter_title' ),
				'type' => 'text',
			),
			'social_description' => array(
				'meta' => array( '_seopress_social_fb_desc', '_seopress_social_twitter_desc' ),
				'type' => 'text',
			),
			'social_image'       => array(
				'meta' => array( '_seopress_social_fb_img_attachment_id', '_seopress_social_fb_img', '_seopress_social_twitter_img_attachment_id', '_seopress_social_twitter_img' ),
				'type' => 'image',
			),
			'keyphrase'          => array(
				'meta'   => array( '_seopress_analysis_target_kw' ),
				'type'   => 'keyphrase',
				'format' => 'comma',
			),
		),
		'templates' => array(
			'option'   => 'seopress_titles_option_name',
			'format'   => 'array',
			'contexts' => array(
				'home'    => array( 'seopress_titles_home_site_title' ),
				'archive' => array( 'seopress_titles_archives_date_title' ),
				'search'  => array( 'seopress_titles_archives_search_title' ),
				'404'     => array( 'seopress_titles_archives_404_title' ),
			),
			'types'    => array(
				array( 'seopress_titles_single_titles', '%s', 'title' ),
			),
		),
		'redirects' => array(
			'kind'          => 'postmeta',
			'id'            => 'ID',
			'enabled_key'   => '_seopress_redirections_enabled',
			'enabled_value' => 'yes',
			'target_key'    => '_seopress_redirections_value',
			'code_key'      => '_seopress_redirections_type',
			'regex_key'     => '_seopress_redirections_enabled_regex',
		),
	),
);
