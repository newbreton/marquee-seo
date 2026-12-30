<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'editor.switch'      => array(
		'label' => __( 'Search preview in the editor', 'flagship-seo' ),
		'help'  => __( 'Choose how each page appears in search results.', 'flagship-seo' ),
	),
	'editor.intro'       => array(
		'label' => __( 'Preview how this page could look in search results. Search engines may choose different words.', 'flagship-seo' ),
	),
	'editor.overview'    => array(
		'label' => __( 'Open a post or page and find Flagship SEO below the editor. You can review the search preview before publishing.', 'flagship-seo' ),
	),
	'editor.title'       => array(
		'label' => __( 'Search result title', 'flagship-seo' ),
		'help'  => __( 'Write the heading people see in search results, or leave this blank to use the suggested title.', 'flagship-seo' ),
	),
	'editor.description' => array(
		'label'   => __( 'Search result description', 'flagship-seo' ),
		'help'    => __( 'Describe the page in a sentence, or leave this blank to use the suggested summary.', 'flagship-seo' ),
		'example' => __( 'Learn how to grow basil on a sunny windowsill.', 'flagship-seo' ),
	),
	'editor.canonical'   => array(
		'label' => __( 'Preferred address of this page', 'flagship-seo' ),
		'help'  => __( 'If the same page can be reached through more than one address, this tells search engines which one to list.', 'flagship-seo' ),
		'why'   => __( 'Leave this blank to use the normal address for this page.', 'flagship-seo' ),
	),
	'editor.noindex'     => array(
		'label'   => __( 'Hide from search engines', 'flagship-seo' ),
		'help'    => __( 'Turn this on to ask search engines to leave this page out of their results.', 'flagship-seo' ),
		'warning' => __( 'Anyone with the address can still open a public page.', 'flagship-seo' ),
	),
	'editor.nofollow'    => array(
		'label' => __( 'Ask search engines to skip links on this page', 'flagship-seo' ),
		'help'  => __( 'Use this when you do not want search engines to follow any of the links on this page.', 'flagship-seo' ),
	),
	'editor.priority'    => array(
		'label' => __( 'Mark as an important page', 'flagship-seo' ),
		'help'  => __( 'Mark this page for your own review without changing how search engines rank it.', 'flagship-seo' ),
	),
	'editor.keyphrases'  => array(
		'label'   => __( 'Main topic words', 'flagship-seo' ),
		'help'    => __( 'Enter up to ten phrases people might search for, one per line, to check how well this page covers your topic.', 'flagship-seo' ),
		'why'     => __( 'We check the first phrase unless you chose another one in Advanced.', 'flagship-seo' ),
		'example' => __( 'How to grow basil', 'flagship-seo' ),
	),
	'editor.primary'     => array(
		'label' => __( 'Most important phrase', 'flagship-seo' ),
		'help'  => __( 'Choose which phrase to check, or leave this blank to use the first one in your list.', 'flagship-seo' ),
	),
	'editor.desktop'     => array(
		'label' => __( 'Computer preview', 'flagship-seo' ),
	),
	'editor.mobile'      => array(
		'label' => __( 'Phone preview', 'flagship-seo' ),
	),
	'editor.good'        => array(
		'label' => __( 'Good length', 'flagship-seo' ),
	),
	'editor.long'        => array(
		'label' => __( 'A bit long', 'flagship-seo' ),
	),
	'editor.over'        => array(
		'label' => __( 'Too long', 'flagship-seo' ),
	),
	'editor.duplicate'   => array(
		'label' => __( 'Another post already uses this main phrase. Pick a different one if the pages cover different topics.', 'flagship-seo' ),
	),
	'editor.failed'      => array(
		'label' => __( 'We could not check this phrase. Save your work and try again.', 'flagship-seo' ),
	),
	'editor.profile'     => array(
		'label' => __( 'For more options, choose Advanced in your WordPress profile. Save your work before reloading this editor.', 'flagship-seo' ),
	),
	'editor.mode'        => array(
		'label' => __( 'Flagship SEO view', 'flagship-seo' ),
	),
);
