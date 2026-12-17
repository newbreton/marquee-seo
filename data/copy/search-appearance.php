<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

return array(
	'search-appearance.page'                       => array( 'label' => __( 'Search previews', 'flagship-seo' ) ),
	'search-appearance.switch'                     => array(
		'label' => __( 'Search appearance', 'flagship-seo' ),
		'help'  => __( 'Choose which pages and previews search engines may show.', 'flagship-seo' ),
	),
	'search-appearance.intro'                      => array(
		'label' => __( 'Choose how much text, video and imagery search engines may show. You can also keep groups of pages out of search results.', 'flagship-seo' ),
	),
	'search-appearance.heading'                    => array(
		'label' => __( 'How much of this page can appear in search', 'flagship-seo' ),
	),
	'search-appearance.guidance'                   => array(
		'label' => __( 'Hiding or limiting text previews also limits the words shown in regular search results. Google says these settings limit how much content it can show in AI Overviews and AI Mode.', 'flagship-seo' ),
	),
	'search-appearance.docs'                       => array(
		'label' => __( 'Read how Google uses these choices', 'flagship-seo' ),
	),
	'search-appearance.inherit'                    => array(
		'label' => __( 'Use the site setting', 'flagship-seo' ),
	),
	'search-appearance.none'                       => array(
		'label' => __( 'No picture', 'flagship-seo' ),
	),
	'search-appearance.standard'                   => array(
		'label' => __( 'Small picture', 'flagship-seo' ),
	),
	'search-appearance.large'                      => array(
		'label' => __( 'Large picture', 'flagship-seo' ),
	),
	'search-appearance.yes'                        => array(
		'label' => __( 'Yes', 'flagship-seo' ),
	),
	'search-appearance.no'                         => array(
		'label' => __( 'No', 'flagship-seo' ),
	),
	'search-appearance.max-snippet'                => array(
		'label' => __( 'Text preview limit', 'flagship-seo' ),
		'help'  => __( 'Enter a maximum number of characters or leave this blank to let search engines decide.', 'flagship-seo' ),
	),
	'search-appearance.max-video-preview'          => array(
		'label' => __( 'Video preview limit', 'flagship-seo' ),
		'help'  => __( 'Enter a maximum number of seconds or leave this blank to let search engines decide.', 'flagship-seo' ),
	),
	'search-appearance.max-image-preview'          => array(
		'label' => __( 'Largest picture in search results', 'flagship-seo' ),
		'help'  => __( 'Choose how large a picture search engines can show next to a result.', 'flagship-seo' ),
	),
	'search-appearance.nosnippet'                  => array(
		'label' => __( 'Hide text and video previews', 'flagship-seo' ),
		'help'  => __( 'Ask search engines to show this result without a text summary or video preview.', 'flagship-seo' ),
	),
	'search-appearance.noimageindex'               => array(
		'label' => __( 'Keep pictures out of image search', 'flagship-seo' ),
		'help'  => __( 'Ask search engines to leave pictures on these pages out of image search.', 'flagship-seo' ),
	),
	'search-appearance.limits'                     => array(
		'label' => __( 'Leave limits blank to use the site settings. Use -1 to let search engines choose without a limit.', 'flagship-seo' ),
	),
	'search-appearance.visibility'                 => array(
		'label' => __( 'Which pages to hide from search engines', 'flagship-seo' ),
	),
	'search-appearance.pagination'                 => array(
		'label' => __( 'Hide later pages of a list', 'flagship-seo' ),
		'help'  => __( 'Keep the first page in search results and hide page two and later pages.', 'flagship-seo' ),
	),
	'search-appearance.date'                       => array(
		'label' => __( 'Hide pages grouped by date', 'flagship-seo' ),
		'help'  => __( 'Leave monthly and yearly lists of posts out of search results.', 'flagship-seo' ),
	),
	'search-appearance.search'                     => array(
		'label' => __( 'Hide searches people run on your site', 'flagship-seo' ),
		'help'  => __( 'Keep the results of searches on your site out of public search engines.', 'flagship-seo' ),
	),
	'search-appearance.attachment'                 => array(
		'label' => __( 'Hide separate pages for media files', 'flagship-seo' ),
		'help'  => __( 'Keep pages WordPress makes for individual uploads out of search results.', 'flagship-seo' ),
	),
	'search-appearance.taxonomy'                   => array(
		'label' => __( 'Hide lists grouped by {name}', 'flagship-seo' ),
		'help'  => __( 'Keep these lists out of search results while leaving the individual posts available.', 'flagship-seo' ),
	),
	'search-appearance.author'                     => array(
		'label'   => __( 'Pages that list posts by one writer', 'flagship-seo' ),
		'help'    => __( 'Choose what happens to author pages when someone visits or searches for them.', 'flagship-seo' ),
		'why'     => __( 'The automatic choice hides author pages from search when only one writer has published posts.', 'flagship-seo' ),
		'warning' => __( 'Sending visitors to your home page is a permanent change that browsers may remember.', 'flagship-seo' ),
	),
	'search-appearance.leave'                      => array(
		'label' => __( 'Choose automatically', 'flagship-seo' ),
	),
	'search-appearance.hide'                       => array(
		'label' => __( 'Hide from search engines', 'flagship-seo' ),
	),
	'search-appearance.send'                       => array(
		'label' => __( 'Send visitors to the home page', 'flagship-seo' ),
	),
	'search-appearance.override-max-snippet'       => array(
		'label' => __( 'Text preview limit for this page', 'flagship-seo' ),
		'help'  => __( 'Enter the most characters a search engine can show from this page.', 'flagship-seo' ),
	),
	'search-appearance.override-max-video-preview' => array(
		'label' => __( 'Video preview limit for this page', 'flagship-seo' ),
		'help'  => __( 'Enter the most seconds of video a search engine can show from this page.', 'flagship-seo' ),
	),
	'search-appearance.override-max-image-preview' => array(
		'label' => __( 'Picture size for this page', 'flagship-seo' ),
		'help'  => __( 'Choose how large a picture may appear in this search result.', 'flagship-seo' ),
	),
	'search-appearance.override-nosnippet'         => array(
		'label' => __( 'Hide previews for this page', 'flagship-seo' ),
		'help'  => __( 'Ask search engines to leave text and video out of this search result.', 'flagship-seo' ),
	),
	'search-appearance.override-noimageindex'      => array(
		'label' => __( 'Keep these pictures out of image search', 'flagship-seo' ),
		'help'  => __( 'Ask search engines to leave pictures on this page out of image results.', 'flagship-seo' ),
	),
);
