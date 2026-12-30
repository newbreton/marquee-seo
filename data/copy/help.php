<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'help.page'                 => array( 'label' => __( 'Help', 'flagship-seo' ) ),
	'help.nav'                  => array( 'label' => __( 'Help pages', 'flagship-seo' ) ),
	'help.view-glossary'        => array( 'label' => __( 'Word meanings', 'flagship-seo' ) ),
	'help.view-automatic'       => array( 'label' => __( 'What happens automatically', 'flagship-seo' ) ),
	'help.view-questions'       => array( 'label' => __( 'Common questions', 'flagship-seo' ) ),
	'help.view-blocks'          => array( 'label' => __( 'Blocks', 'flagship-seo' ) ),
	'help.view-internal-links'  => array( 'label' => __( 'Links between pages', 'flagship-seo' ) ),
	'help.internal-links-title' => array( 'label' => __( 'Why links between pages matter', 'flagship-seo' ) ),
	'help.internal-links-intro' => array( 'label' => __( 'Links help visitors move from one page to another and help search engines understand which pages go together and which pages matter most. A page with no links from other pages can be easy to miss. Use the Links screen to see pages with few or no links, check the words used in links, and download a report.', 'flagship-seo' ) ),
	'help.blocks-title'         => array( 'label' => __( 'Blocks you can add to a page', 'flagship-seo' ) ),
	'help.blocks-intro'         => array( 'label' => __( 'Use the plus button in the editor and look for the Flagship SEO group, or search for a block name. Each block has a short guide in its side panel.', 'flagship-seo' ) ),
	'help.blocks-shortcodes'    => array( 'label' => __( 'Two blocks also work as shortcodes for other builders. Paste [mrqseo_toc] into the page text for a contents list, or wrap words in [mrqseo_nosnippet] and [/mrqseo_nosnippet] to keep them out of search result previews.', 'flagship-seo' ) ),
	'help.glossary-title'       => array( 'label' => __( 'Word meanings', 'flagship-seo' ) ),
	'help.glossary-intro'       => array( 'label' => __( 'These words appear in Flagship SEO. Search for a word to read what it means in plain words.', 'flagship-seo' ) ),
	'help.search'               => array(
		'label' => __( 'Search word meanings', 'flagship-seo' ),
		'help'  => __( 'Type a word or phrase to find its meaning.', 'flagship-seo' ),
	),
	'help.search-button'        => array( 'label' => __( 'Search', 'flagship-seo' ) ),
	'help.search-reset'         => array( 'label' => __( 'Show all words', 'flagship-seo' ) ),
	'help.glossary-count'       => array(
		/* translators: 1: Matching words, 2: Total words. */
		'label' => __( 'Showing %1$d of %2$d words.', 'flagship-seo' ),
	),
	'help.glossary-empty'       => array( 'label' => __( 'No words match your search. Try a shorter word or choose Show all words.', 'flagship-seo' ) ),
	'help.automatic-title'      => array( 'label' => __( 'What does this plugin do automatically?', 'flagship-seo' ) ),
	'help.automatic-intro'      => array( 'label' => __( 'Flagship SEO turns on features that fit your site. Each item below runs only while its feature is on. Open Modules under Tools to turn a feature on or off.', 'flagship-seo' ) ),
	'help.automatic-count'      => array(
		/* translators: 1: Working features, 2: Listed features. */
		'label' => __( '%1$d of %2$d are working on your site now.', 'flagship-seo' ),
	),
	'help.automatic-on'         => array( 'label' => __( 'Working now', 'flagship-seo' ) ),
	'help.automatic-off'        => array( 'label' => __( 'Off or paused', 'flagship-seo' ) ),
	'help.automatic-empty'      => array( 'label' => __( 'No automatic tasks are listed right now.', 'flagship-seo' ) ),
	'help.questions-title'      => array( 'label' => __( 'Common questions', 'flagship-seo' ) ),
	'help.questions-intro'      => array( 'label' => __( 'Short answers to questions people often ask about Flagship SEO.', 'flagship-seo' ) ),
	'help.faq-1'                => array(
		'label' => __( 'What does Flagship SEO do for my site?', 'flagship-seo' ),
		'help'  => __( 'It turns on helpful features so people can find your pages and see how they look when shared. Most features work as soon as you activate it. You can change or turn off any feature under Tools > Modules.', 'flagship-seo' ),
	),
	'help.faq-2'                => array(
		'label' => __( 'Do I need a paid plan or an account?', 'flagship-seo' ),
		'help'  => __( 'No. Flagship SEO is free, with no accounts or paid upgrades. It runs on your own site and does not send your data to outside services.', 'flagship-seo' ),
	),
	'help.faq-3'                => array(
		'label' => __( 'What happens when I first activate the plugin?', 'flagship-seo' ),
		'help'  => __( 'It turns on recommended features that fit your site, so you get useful results without extra work. Setup is optional under Tools > Setup wizard. You can walk through the choices or ask it to use the recommended ones.', 'flagship-seo' ),
	),
	'help.faq-4'                => array(
		'label' => __( 'Does Flagship SEO track my visitors or collect my data?', 'flagship-seo' ),
		'help'  => __( 'No. It does not track visitors, collect statistics or send reports to outside services. Your choices and results stay on your own site.', 'flagship-seo' ),
	),
	'help.faq-5'                => array(
		'label' => __( 'How can I see how a page will look in search results?', 'flagship-seo' ),
		'help'  => __( 'Open any post or page in the editor. Flagship SEO shows computer and phone previews of the result. You can write your own title and summary for that page right there, or leave them blank to use the suggested text.', 'flagship-seo' ),
	),
	'help.faq-6'                => array(
		'label' => __( 'A page has moved or no longer exists. What can I do?', 'flagship-seo' ),
		'help'  => __( 'Open Links to send an old address to a working page, or use Missing pages to add a broken address you know about. Flagship SEO sends visitors to the page you choose. It does not track visitors or keep a history of missing pages.', 'flagship-seo' ),
	),
	'help.faq-7'                => array(
		'label' => __( 'What is the cleanup feature, and should I use it?', 'flagship-seo' ),
		'help'  => __( 'WordPress adds some extra details visitors rarely need, such as its version number and emoji code. Cleanup can hide those details and adjust some links. New sites start with recommended cleanup on. In Advanced view, open Technical > Page cleanup to choose each item.', 'flagship-seo' ),
	),
	'help.faq-8'                => array(
		'label' => __( 'How does the weekly site health check work?', 'flagship-seo' ),
		'help'  => __( 'Flagship SEO checks your site each week and gives it a score out of 100. Each item explains what it found, why it matters and what to do next. You can run checks yourself at any time, turn on a weekly email or undo eligible changes in Activity.', 'flagship-seo' ),
	),
	'help.faq-9'                => array(
		'label' => __( 'What is the difference between Simple and Advanced view?', 'flagship-seo' ),
		'help'  => __( 'Simple view shows fewer options, so you see only what most people need. Advanced view shows every setting and tab. Changing your view only changes what you see; it does not change your site. Each setting has a recommended value and a reset button.', 'flagship-seo' ),
	),
	'help.faq-10'               => array(
		'label' => __( 'Will Flagship SEO make my site private or hide it from search engines?', 'flagship-seo' ),
		'help'  => __( 'No. It keeps your current visibility unless you confirm a change during setup. Allowing search engines does not make a site private or public; it only changes whether WordPress asks search engines to list your pages.', 'flagship-seo' ),
	),
	'help.sidebar'              => array( 'label' => __( 'Read common questions and word meanings under Tools > Help.', 'flagship-seo' ) ),
	'help.open'                 => array( 'label' => __( 'Open Help', 'flagship-seo' ) ),
	'help.tab-dashboard'        => array(
		'label' => __( 'Dashboard help', 'flagship-seo' ),
		'help'  => __( 'This screen shows your latest site checks, the next things to fix and a short list of recent changes. The health score is the percentage of checks that passed.', 'flagship-seo' ),
		'why'   => __( 'Choose Fix it to review a change before it happens. Open Activity to see the full history and undo changes when it is safe.', 'flagship-seo' ),
	),
	'help.tab-content'          => array(
		'label' => __( 'Content help', 'flagship-seo' ),
		'help'  => __( 'Open a post or page to see how it could look in search results and to review writing suggestions. Picture settings let you add missing picture descriptions.', 'flagship-seo' ),
		'why'   => __( 'Page titles, summaries and pictures are edited on the page itself. Picture description settings apply across your site.', 'flagship-seo' ),
	),
	'help.tab-appearance'       => array(
		'label' => __( 'Appearance help', 'flagship-seo' ),
		'help'  => __( 'Tell search engines who you are, choose what search results may show and pick a picture for shared links.', 'flagship-seo' ),
		'why'   => __( 'Text you write on a page always wins over the suggested text here. Use Advanced to see more choices for how titles are built.', 'flagship-seo' ),
	),
	'help.tab-technical'        => array(
		'label' => __( 'Technical help', 'flagship-seo' ),
		'help'  => __( 'Choose what search engines may list for your site, clean up extra page details and send visitors from old addresses to working pages.', 'flagship-seo' ),
		'why'   => __( 'New sites start with recommended choices you can change at any time. Review saved page moves before changing them.', 'flagship-seo' ),
	),
	'help.tab-links'            => array(
		'label' => __( 'Links help', 'flagship-seo' ),
		'help'  => __( 'See saved link counts from page checks, add a page move or send a broken address to a working page.', 'flagship-seo' ),
		'why'   => __( 'Page checks run in the background after you save a page. Open a page and run its check again after changing its links.', 'flagship-seo' ),
	),
	'help.tab-tools'            => array(
		'label' => __( 'Tools help', 'flagship-seo' ),
		'help'  => __( 'Turn features on or off, finish setup, import or export your settings and read help for common questions or word meanings.', 'flagship-seo' ),
		'why'   => __( 'Each feature has a plain explanation. Turning a feature off keeps its saved choices.', 'flagship-seo' ),
	),
	'help.tab-editor'           => array(
		'label' => __( 'Editor help', 'flagship-seo' ),
		'help'  => __( 'Use this box to edit how this page appears in search results and when someone shares it. The previews show the computer and phone views.', 'flagship-seo' ),
		'why'   => __( 'Leave a field blank to use the suggested text. Your view choice only changes which options you see. Writing suggestions appear below when page checks are on.', 'flagship-seo' ),
	),
);
