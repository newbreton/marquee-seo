<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'meta.page'        => array( 'label' => __( 'Search titles', 'flagship-seo' ) ),
	'meta.switch'      => array(
		'label'   => __( 'Search titles and summaries', 'flagship-seo' ),
		'help'    => __( 'Add titles and page summaries for search engines.', 'flagship-seo' ),
		'why'     => __( 'A clear {{meta description}} helps people decide whether to visit.', 'flagship-seo' ),
		'example' => __( 'A page about growing herbs can mention which herbs grow indoors.', 'flagship-seo' ),
	),
	'meta.generated'   => array( 'label' => __( 'Created a short search summary for a page.', 'flagship-seo' ) ),
	'meta.applied'     => array( 'label' => __( 'Updated how search titles are built.', 'flagship-seo' ) ),
	'meta.intro'       => array(
		'label' => __( 'Choose how page titles look in search results. A title you write in the editor always comes first.', 'flagship-seo' ),
	),
	'meta.tokens'      => array(
		'label' => __( 'Use {title} for the page name, {separator} for a divider and {site} for your site name. For example, {title} {separator} {site} could become Growing herbs - Garden Notes.', 'flagship-seo' ),
	),
	'meta.busy'        => array(
		'label' => __( 'Another update is running. Wait a moment and try again.', 'flagship-seo' ),
	),
	'meta.home'        => array(
		'label' => __( 'Home page title', 'flagship-seo' ),
		'help'  => __( 'Show your site name and a short description of what you offer.', 'flagship-seo' ),
	),
	'meta.singular'    => array(
		'label'   => __( 'Default page title', 'flagship-seo' ),
		'help'    => __( 'Choose how to combine the page title and site name for most posts and pages.', 'flagship-seo' ),
		'example' => __( 'Growing herbs - Garden Notes', 'flagship-seo' ),
	),
	'meta.search'      => array(
		'label' => __( 'Title for searches on your site', 'flagship-seo' ),
		'help'  => __( 'Show what someone searched for and the name of your site.', 'flagship-seo' ),
	),
	'meta.404'         => array(
		'label' => __( 'Title for missing pages', 'flagship-seo' ),
		'help'  => __( 'Tell visitors that the page they tried to open could not be found.', 'flagship-seo' ),
	),
	'meta.archive'     => array(
		'label' => __( 'Title for groups of posts', 'flagship-seo' ),
		'help'  => __( 'Show the name of the group and your site name above a list of posts.', 'flagship-seo' ),
	),
	'meta.type'        => array(
		'label' => __( 'Title for {name}', 'flagship-seo' ),
		'help'  => __( 'Choose a title for this kind of content, or leave this blank to use the default above.', 'flagship-seo' ),
	),
	'meta.types'       => array(
		'label' => __( 'Different titles for specific kinds of content', 'flagship-seo' ),
	),
	'meta.taxonomies'  => array(
		'label' => __( 'Different titles for groups of posts', 'flagship-seo' ),
	),
	'meta.bar'         => array(
		'label' => __( 'What search engines see', 'flagship-seo' ),
	),
	'meta.title'       => array(
		'label' => __( 'Search result title', 'flagship-seo' ),
	),
	'meta.description' => array(
		'label' => __( 'Search result description', 'flagship-seo' ),
	),
	'meta.canonical'   => array(
		'label' => __( 'Preferred address of this page', 'flagship-seo' ),
	),
	'meta.robots'      => array(
		'label' => __( 'Instructions for search engines', 'flagship-seo' ),
	),
	'meta.absent'      => array(
		'label' => __( 'Not sent', 'flagship-seo' ),
	),
	'meta.empty'       => array(
		'label' => __( 'Sent with no text', 'flagship-seo' ),
	),
	'meta.unavailable' => array(
		'label' => __( 'Content unavailable', 'flagship-seo' ),
	),
	'meta.refresh'     => array(
		'label' => __( 'Refresh search descriptions', 'flagship-seo' ),
	),
	'meta.explain'     => array(
		'label' => __( 'We update public pages in small groups and keep descriptions you wrote yourself.', 'flagship-seo' ),
	),
	'meta.running'     => array(
		'label' => __( 'Updating', 'flagship-seo' ),
	),
	'meta.done'        => array(
		'label' => __( 'Finished', 'flagship-seo' ),
	),
	'meta.start'       => array(
		'label' => __( 'Update descriptions', 'flagship-seo' ),
	),
	'meta.resume'      => array(
		'label' => __( 'Continue updating', 'flagship-seo' ),
	),
	'meta.cancel'      => array(
		'label' => __( 'Stop updating', 'flagship-seo' ),
	),
	'meta.conflicts'   => array(
		'label' => __( 'Other search tools', 'flagship-seo' ),
	),
	'meta.result'      => array(
		/* translators: 1: Generated descriptions, 2: Skipped posts, 3: Unavailable posts. */
		'label' => __( 'Created %1$d descriptions. Skipped %2$d pages. Content unavailable on %3$d pages.', 'flagship-seo' ),
	),
	'meta.number'      => array(
		/* translators: %s: Current page number. */
		'label' => __( 'Page %s', 'flagship-seo' ),
	),
	'meta.line'        => array(
		/* translators: 1: Label, 2: Value. */
		'label' => __( '%1$s - %2$s', 'flagship-seo' ),
	),
);
