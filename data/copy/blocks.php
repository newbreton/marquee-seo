<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'blocks.switch'                         => array(
		'label' => __( 'Blocks', 'flagship-seo' ),
		'help'  => __( 'Add ready-made sections like quick answers, key facts, questions and answers, sources, and a contents list to your pages without writing any code.', 'flagship-seo' ),
	),
	'blocks.applied'                        => array( 'label' => __( 'Updated the blocks settings.', 'flagship-seo' ) ),
	'blocks.intro'                          => array( 'label' => __( 'Blocks are ready-made sections you can drop into any page or post using the WordPress editor. The contents list and hide-from-previews block also have shortcodes if you use a different page builder.', 'flagship-seo' ) ),
	'blocks.page'                           => array( 'label' => __( 'Blocks', 'flagship-seo' ) ),
	'blocks.category'                       => array( 'label' => __( 'Flagship SEO', 'flagship-seo' ) ),
	'blocks.schema'                         => array(
		'label' => __( 'Let search engines read my questions and facts as extra page labels', 'flagship-seo' ),
		'help'  => __( 'Adds hidden labels that visitors do not see to pages that use the Questions and Answers or Key Facts block.', 'flagship-seo' ),
		'why'   => __( 'Some search results can show your questions and answers right in the listing. This is off by default because it helps most when the content truly is a clear list of questions or facts.', 'flagship-seo' ),
	),
	'blocks.shortcodes-title'               => array( 'label' => __( 'Shortcodes for other builders', 'flagship-seo' ) ),
	'blocks.shortcodes-intro'               => array( 'label' => __( 'If your page builder does not use the block editor, paste these shortcodes into your page text: [mrqseo_toc] for a contents list, or wrap words in [mrqseo_nosnippet]hidden words[/mrqseo_nosnippet] to keep them out of search result previews.', 'flagship-seo' ) ),
	'blocks.toc-default'                    => array( 'label' => __( 'On this page', 'flagship-seo' ) ),
	'blocks.reviewed-on'                    => array( 'label' => __( 'Reviewed on', 'flagship-seo' ) ),
	'blocks.home'                           => array( 'label' => __( 'Home', 'flagship-seo' ) ),
	'blocks.search-title'                   => array( 'label' => __( 'Search results', 'flagship-seo' ) ),
	'blocks.not-found'                      => array( 'label' => __( 'Page not found', 'flagship-seo' ) ),
	'blocks.breadcrumb-label'               => array( 'label' => __( 'Where you are on this site', 'flagship-seo' ) ),
	'blocks.label-page-list'                => array( 'label' => __( 'Pages', 'flagship-seo' ) ),
	'blocks.name-quick-answer'              => array( 'label' => __( 'Quick Answer', 'flagship-seo' ) ),
	'blocks.desc-quick-answer'              => array( 'label' => __( 'A short direct answer shown at the top of a page.', 'flagship-seo' ) ),
	'blocks.help-quick-answer'              => array( 'label' => __( 'Place this block near the top of your page to give visitors an immediate answer before they read the rest. It works well for pages that answer one main question.', 'flagship-seo' ) ),
	'blocks.name-key-facts'                 => array( 'label' => __( 'Key Facts', 'flagship-seo' ) ),
	'blocks.desc-key-facts'                 => array( 'label' => __( 'A short list of important points.', 'flagship-seo' ) ),
	'blocks.help-key-facts'                 => array( 'label' => __( 'Use this block to highlight the most important takeaways on your page as a simple list. Each fact is one line that readers can scan quickly.', 'flagship-seo' ) ),
	'blocks.name-questions-answers'         => array( 'label' => __( 'Questions and Answers', 'flagship-seo' ) ),
	'blocks.desc-questions-answers'         => array( 'label' => __( 'A list of common questions with their answers, shown as open/close rows.', 'flagship-seo' ) ),
	'blocks.help-questions-answers'         => array( 'label' => __( 'Add this block when you want to answer several questions in one place. Each question starts closed and opens when someone clicks it.', 'flagship-seo' ) ),
	'blocks.name-sources'                   => array( 'label' => __( 'Sources', 'flagship-seo' ) ),
	'blocks.desc-sources'                   => array( 'label' => __( 'A list of links to where the information came from.', 'flagship-seo' ) ),
	'blocks.help-sources'                   => array( 'label' => __( 'Use this block at the bottom of a page to show readers where your facts came from. Each source is a link you provide with its web address.', 'flagship-seo' ) ),
	'blocks.name-reviewed-date'             => array( 'label' => __( 'Reviewed Date', 'flagship-seo' ) ),
	'blocks.desc-reviewed-date'             => array( 'label' => __( 'Shows when you last checked the page for accuracy.', 'flagship-seo' ) ),
	'blocks.help-reviewed-date'             => array( 'label' => __( 'Pick a date to show visitors when you last reviewed this page. You choose the date yourself, and it is never filled in automatically.', 'flagship-seo' ) ),
	'blocks.name-table-of-contents'         => array( 'label' => __( 'Table of Contents', 'flagship-seo' ) ),
	'blocks.desc-table-of-contents'         => array( 'label' => __( 'An automatic list of the headings on the page that jumps to each one.', 'flagship-seo' ) ),
	'blocks.help-table-of-contents'         => array( 'label' => __( 'This block builds a clickable list from every heading on your page. Readers can tap any item to jump straight to that section.', 'flagship-seo' ) ),
	'blocks.name-hide-from-previews'        => array( 'label' => __( 'Hide From Previews', 'flagship-seo' ) ),
	'blocks.desc-hide-from-previews'        => array( 'label' => __( 'Wraps other blocks so search results may show a shorter preview without those words.', 'flagship-seo' ) ),
	'blocks.help-hide-from-previews'        => array( 'label' => __( 'Drop this block around text you do not want in the short preview that appears in search results. The hidden content still shows on your page, it just stays out of the {{snippet}}.', 'flagship-seo' ) ),
	'blocks.name-breadcrumbs'               => array( 'label' => __( 'Breadcrumbs', 'flagship-seo' ) ),
	'blocks.desc-breadcrumbs'               => array( 'label' => __( 'A trail of links showing where the current page sits on the site.', 'flagship-seo' ) ),
	'blocks.help-breadcrumbs'               => array( 'label' => __( 'This block adds a small row of links near the top of the page so visitors can see where they are and click back to any parent section.', 'flagship-seo' ) ),
	'blocks.name-page-list'                 => array( 'label' => __( 'Page List', 'flagship-seo' ) ),
	'blocks.desc-page-list'                 => array( 'label' => __( 'A list of public pages to help visitors find their way around.', 'flagship-seo' ) ),
	'blocks.help-page-list'                 => array( 'label' => __( 'This list follows your {{sitemap}} settings. It leaves out protected pages and pages you chose to hide from search. The list updates in the background.', 'flagship-seo' ) ),
	'blocks.editor-panel'                   => array( 'label' => __( 'About this block', 'flagship-seo' ) ),
	'blocks.editor-title'                   => array( 'label' => __( 'Title', 'flagship-seo' ) ),
	'blocks.editor-toc-preview'             => array( 'label' => __( 'The list of headings is built from this page when someone visits it.', 'flagship-seo' ) ),
	'blocks.editor-breadcrumbs-preview'     => array( 'label' => __( 'The trail of links appears here based on where this page sits in your site structure.', 'flagship-seo' ) ),
	'blocks.editor-page-list-preview'       => array( 'label' => __( 'Your public pages will appear here when the list is ready.', 'flagship-seo' ) ),
	'blocks.editor-fact'                    => array( 'label' => __( 'Fact', 'flagship-seo' ) ),
	'blocks.editor-add-fact'                => array( 'label' => __( 'Add fact', 'flagship-seo' ) ),
	/* translators: %d: Row number. */
	'blocks.remove-fact'                    => array( 'label' => __( 'Remove fact %d', 'flagship-seo' ) ),
	/* translators: %d: Row number. */
	'blocks.remove-question'                => array( 'label' => __( 'Remove question %d', 'flagship-seo' ) ),
	/* translators: %d: Row number. */
	'blocks.remove-source'                  => array( 'label' => __( 'Remove source %d', 'flagship-seo' ) ),
	'blocks.editor-remove'                  => array( 'label' => __( 'Remove', 'flagship-seo' ) ),
	'blocks.editor-question'                => array( 'label' => __( 'Question', 'flagship-seo' ) ),
	'blocks.editor-answer'                  => array( 'label' => __( 'Answer', 'flagship-seo' ) ),
	'blocks.editor-add-question'            => array( 'label' => __( 'Add question and answer', 'flagship-seo' ) ),
	'blocks.editor-source-label'            => array( 'label' => __( 'Link text', 'flagship-seo' ) ),
	'blocks.editor-source-url'              => array( 'label' => __( 'Web address', 'flagship-seo' ) ),
	'blocks.editor-add-source'              => array( 'label' => __( 'Add source', 'flagship-seo' ) ),
	'blocks.editor-date'                    => array( 'label' => __( 'Date reviewed', 'flagship-seo' ) ),
	'blocks.editor-date-placeholder'        => array( 'label' => __( 'YYYY-MM-DD', 'flagship-seo' ) ),
	'blocks.editor-date-help'               => array( 'label' => __( 'Type or pick the date you last checked this page, and it is never filled in for you.', 'flagship-seo' ) ),
	'blocks.editor-answer-placeholder'      => array( 'label' => __( 'Write the answer here.', 'flagship-seo' ) ),
	'blocks.editor-toc-heading-placeholder' => array( 'label' => __( 'On this page', 'flagship-seo' ) ),
);
