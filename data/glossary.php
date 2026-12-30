<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'301'              => __( 'A code that tells browsers and search engines a page has moved permanently.', 'flagship-seo' ),
	'302'              => __( 'A code that tells browsers and search engines a page has moved for now.', 'flagship-seo' ),
	'307'              => __( 'A temporary move that tells browsers and search engines to keep the same kind of request.', 'flagship-seo' ),
	'308'              => __( 'A permanent move that tells browsers and search engines to keep the same kind of request.', 'flagship-seo' ),
	'404'              => __( 'A code that means a page could not be found at this address.', 'flagship-seo' ),
	'410'              => __( 'A code that tells browsers and search engines a page has been removed for good.', 'flagship-seo' ),
	'canonical'        => __( 'The main address you want search engines to show when several pages have the same content.', 'flagship-seo' ),
	'noindex'          => __( 'A request to leave a page out of search results.', 'flagship-seo' ),
	'nofollow'         => __( 'A note to search engines that you do not want to endorse a link.', 'flagship-seo' ),
	'schema'           => __( 'A shared set of labels that helps search engines understand things like products and recipes.', 'flagship-seo' ),
	'structured data'  => __( 'Extra labels in the page code that explain what the page is about.', 'flagship-seo' ),
	'JSON-LD'          => __( 'A way to put those extra labels in the page code without changing how the page looks.', 'flagship-seo' ),
	'sitemap'          => __( 'A list of page addresses that helps search engines find your pages.', 'flagship-seo' ),
	'redirect'         => __( 'A rule that sends a visitor from an old address to another one.', 'flagship-seo' ),
	'slug'             => __( 'The short name at the end of a page address.', 'flagship-seo' ),
	'permalink'        => __( 'The full web address for a post or page.', 'flagship-seo' ),
	'meta description' => __( 'A short summary that search engines may show below a page title.', 'flagship-seo' ),
	'Open Graph'       => __( 'Labels that tell social sites which image and text to show when someone shares a page.', 'flagship-seo' ),
	'SERP'             => __( 'The page of results you see after searching.', 'flagship-seo' ),
	'crawl'            => __( 'To visit pages and follow links to discover content.', 'flagship-seo' ),
	'crawler'          => __( 'A program that visits pages for a search engine.', 'flagship-seo' ),
	'index'            => __( 'The collection of pages a search engine can choose from for results.', 'flagship-seo' ),
	'robots.txt'       => __( 'A set of instructions at the root of your site that tells visiting programs which paths to avoid.', 'flagship-seo' ),
	'snippet'          => __( 'The short preview of a page in search results.', 'flagship-seo' ),
	'alt text'         => __( 'A description of an image for people who cannot see it.', 'flagship-seo' ),
	'breadcrumb'       => __( 'A trail of links that shows where a page sits on your site.', 'flagship-seo' ),
	'anchor text'      => __( 'The words you click to follow a link.', 'flagship-seo' ),
	'orphan page'      => __( 'A page with no links to it from other pages on your site.', 'flagship-seo' ),
	'llms.txt'         => __( 'An optional guide to useful pages for tools that read your site. It does not control access.', 'flagship-seo' ),
	'keyphrase'        => __( 'The words you expect someone to search for to find this page.', 'flagship-seo' ),
);
