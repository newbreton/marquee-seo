<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'health.page'                      => array( 'label' => __( 'Site health', 'flagship-seo' ) ),
	'health.checklist'                 => array( 'label' => __( 'Checklist', 'flagship-seo' ) ),
	'health.switch'                    => array(
		'label' => __( 'Site health', 'flagship-seo' ),
		'help'  => __( 'Check your site each week and show problems to fix.', 'flagship-seo' ),
	),
	'health.scan'                      => array( 'label' => __( 'Checked the site and updated the list of problems.', 'flagship-seo' ) ),
	'health.applied'                   => array( 'label' => __( 'Updated the site health preferences.', 'flagship-seo' ) ),
	'health.mail'                      => array( 'label' => __( 'Sent the weekly site report to WordPress for delivery.', 'flagship-seo' ) ),
	'health.intro'                     => array(
		'label' => __( 'We check each week for problems that could stop people from finding your site. Start with the items that need attention.', 'flagship-seo' ),
	),
	'health.digest'                    => array(
		'label' => __( 'Email a weekly report to the site administrator', 'flagship-seo' ),
		'help'  => __( 'Send the latest checks and suggested fixes to the email address in WordPress settings.', 'flagship-seo' ),
		'why'   => __( 'Running a check yourself never sends an email.', 'flagship-seo' ),
	),
	'health.review-titles'             => array(
		'label' => __( 'Review search titles', 'flagship-seo' ),
		'help'  => __( 'Check that each title makes the page easy to recognize.', 'flagship-seo' ),
	),
	'health.review-coverage'           => array(
		'label' => __( 'Check which pages search engines can find', 'flagship-seo' ),
		'help'  => __( 'Review the list and make sure it includes the pages you want people to visit.', 'flagship-seo' ),
	),
	'health.review-content'            => array(
		'label' => __( 'Review important pages', 'flagship-seo' ),
		'help'  => __( 'Check the writing suggestions for your most important pages.', 'flagship-seo' ),
	),
	'health.review-images'             => array(
		'label' => __( 'Review picture descriptions', 'flagship-seo' ),
		'help'  => __( 'Describe pictures that add information and mark the others as decoration.', 'flagship-seo' ),
	),
	'health.social'                    => array(
		'label' => __( 'Choose a picture for shared pages', 'flagship-seo' ),
	),
	'health.wizard'                    => array(
		'label' => __( 'Review your site settings', 'flagship-seo' ),
	),
	'health.wizard-help'               => array(
		'label' => __( 'Your site already works with the suggested settings. We only save changes when you finish.', 'flagship-seo' ),
	),
	'health.steps'                     => array(
		'label' => __( '4 of 4 - Choose what you want to use', 'flagship-seo' ),
	),
	'health.steps-help'                => array(
		'label' => __( 'Keep site health on for weekly checks. You can choose email updates on the checklist.', 'flagship-seo' ),
	),
	'health.finish'                    => array(
		'label' => __( 'Save and finish', 'flagship-seo' ),
	),
	'health.skip'                      => array(
		'label' => __( 'Go to the dashboard without saving', 'flagship-seo' ),
	),
	'health.visibility-heading'        => array(
		'label' => __( 'Can search engines list this site?', 'flagship-seo' ),
	),
	'health.discourage'                => array(
		'label' => __( 'Discourage search engines is on. Keep this choice for a private site or a site you are still building.', 'flagship-seo' ),
	),
	'health.reading'                   => array(
		'label' => __( 'Review who can find your site in a new tab', 'flagship-seo' ),
	),
	'health.pending'                   => array(
		'label' => __( 'We are checking your site in the background. You can keep working.', 'flagship-seo' ),
	),
	'health.error'                     => array(
		'label' => __( 'WordPress could not start the check. Try again or ask your host to check scheduled tasks.', 'flagship-seo' ),
	),
	'health.score'                     => array(
		'label' => __( 'Site health score', 'flagship-seo' ),
	),
	'health.score-help'                => array(
		'label' => __( 'This is the percentage of site checks that passed. Checks we could not finish earn no points. Writing suggestions are separate.', 'flagship-seo' ),
	),
	'health.last'                      => array(
		/* translators: %s: Date and time. */
		'label' => __( 'Last checked %s', 'flagship-seo' ),
	),
	'health.waiting'                   => array(
		'label' => __( 'Your first results will appear after the check finishes.', 'flagship-seo' ),
	),
	'health.run'                       => array(
		'label' => __( 'Run site checks', 'flagship-seo' ),
	),
	'health.refresh'                   => array(
		'label' => __( 'Refresh results', 'flagship-seo' ),
	),
	'health.setup'                     => array(
		'label' => __( 'Review optional settings', 'flagship-seo' ),
	),
	'health.no-list'                   => array(
		'label' => __( 'We are waiting for the first page list check.', 'flagship-seo' ),
	),
	'health.content-title'             => array(
		'label' => __( 'Pages to improve', 'flagship-seo' ),
	),
	'health.enable'                    => array(
		'label' => __( 'Turn on Page checks and Search preview in the editor to get new suggestions.', 'flagship-seo' ),
	),
	'health.counts'                    => array(
		/* translators: 1: Affected pages, 2: Checked pages, 3: Unavailable pages. */
		'label' => __( 'Pages with suggestions: %1$d of %2$d checked. Content unavailable: %3$d. We skip pending and ignored checks.', 'flagship-seo' ),
	),
	'health.posts'                     => array(
		'label' => __( 'Review posts', 'flagship-seo' ),
	),
	'health.tasks'                     => array(
		'label' => __( 'What to do first', 'flagship-seo' ),
	),
	'health.progress'                  => array(
		/* translators: 1: Completed tasks, 2: Total tasks. */
		'label' => __( '%1$d of %2$d done. Site checks update automatically. Tick the items you have reviewed.', 'flagship-seo' ),
	),
	'health.todo'                      => array(
		'label' => __( 'To do', 'flagship-seo' ),
	),
	'health.done'                      => array(
		'label' => __( 'Done', 'flagship-seo' ),
	),
	'health.save'                      => array(
		'label' => __( 'Save my progress and email choice', 'flagship-seo' ),
	),
	'health.open'                      => array(
		'label' => __( 'Review this setting', 'flagship-seo' ),
	),
	'health.keep'                      => array(
		'label' => __( 'No change needed.', 'flagship-seo' ),
	),
	'health.unknown'                   => array(
		'label' => __( 'We could not complete this check.', 'flagship-seo' ),
	),
	'health.retry'                     => array(
		'label' => __( 'Check that the home page opens and run site checks again.', 'flagship-seo' ),
	),
	'health.score-mail'                => array(
		/* translators: %d: Site score. */
		'label' => __( 'Site health score %d/100', 'flagship-seo' ),
	),
	'health.mail-count'                => array(
		/* translators: 1: Affected pages, 2: Checked pages. */
		'label' => __( 'Pages with suggestions: %1$d of %2$d.', 'flagship-seo' ),
	),
	'health.subject'                   => array(
		'label' => __( 'Your weekly Flagship SEO report', 'flagship-seo' ),
	),
	'health.mail-issue'                => array(
		'label' => __( 'Review this check', 'flagship-seo' ),
	),
	'health.before'                    => array(
		'label' => __( 'Review these choices when you are ready.', 'flagship-seo' ),
	),
	'health.more'                      => array(
		'label' => __( 'Show checks that passed', 'flagship-seo' ),
	),
	'health.details'                   => array(
		'label' => __( 'Details for your site administrator', 'flagship-seo' ),
	),
	'health.advanced'                  => array(
		'label' => __( 'Choose Advanced in the header to see this setting.', 'flagship-seo' ),
	),
	'health.visibility'                => array(
		'label'     => __( 'Allow search engines to list your site', 'flagship-seo' ),
		'help'      => __( 'WordPress is asking search engines to leave your site out of results.', 'flagship-seo' ),
		'why'       => __( 'People may not find your site in search results.', 'flagship-seo' ),
		'fix'       => __( 'When the site is ready for visitors, clear "Discourage search engines" in Reading Settings.', 'flagship-seo' ),
		'passed'    => __( 'Your site allows search engines to list it.', 'flagship-seo' ),
		'passedwhy' => __( 'Search engines can include your public pages in results.', 'flagship-seo' ),
	),
	'health.homepage'                  => array(
		'label'     => __( 'Check the home page', 'flagship-seo' ),
		'help'      => __( 'Your site could not open its own home page.', 'flagship-seo' ),
		'why'       => __( 'Visitors and search engines may also have trouble opening it.', 'flagship-seo' ),
		'fix'       => __( 'Open your home page in a private window. If it works, ask your host whether the site can reach itself.', 'flagship-seo' ),
		'passed'    => __( 'We could open the home page.', 'flagship-seo' ),
		'passedwhy' => __( 'Your site can reach its home page to check what visitors see.', 'flagship-seo' ),
	),
	'health.robots'                    => array(
		'label'     => __( 'Check which pages search engines can visit', 'flagship-seo' ),
		'help'      => __( 'Your site tells search engines to skip an address we checked.', 'flagship-seo' ),
		'why'       => __( 'Search engines may miss public pages or pictures.', 'flagship-seo' ),
		'fix'       => __( 'Open the site rules and ask your site administrator to review the blocked address. Keep private areas blocked.', 'flagship-seo' ),
		'passed'    => __( 'We found no rules blocking the addresses we checked.', 'flagship-seo' ),
		'passedwhy' => __( 'Your site rules let search engines visit the addresses we checked.', 'flagship-seo' ),
	),
	'health.sitemap'                   => array(
		'label'     => __( 'Check the public page list', 'flagship-seo' ),
		'help'      => __( 'We could not read the list of pages your site shares with search engines.', 'flagship-seo' ),
		'why'       => __( 'Search engines may take longer to find new pages.', 'flagship-seo' ),
		'fix'       => __( 'Check that WordPress allows search engines to visit. Then open Page lists for search engines and choose Check the list.', 'flagship-seo' ),
		'passed'    => __( 'We could read your public page list.', 'flagship-seo' ),
		'passedwhy' => __( 'This list helps search engines discover new pages and changes.', 'flagship-seo' ),
	),
	'health.https'                     => array(
		'label'     => __( 'Check both site addresses', 'flagship-seo' ),
		'help'      => __( 'One or both of your site addresses do not start with https://.', 'flagship-seo' ),
		'why'       => __( 'Visitors may see a connection warning.', 'flagship-seo' ),
		'fix'       => __( 'Ask your host to confirm that both addresses work securely before changing them in WordPress.', 'flagship-seo' ),
		'passed'    => __( 'Both site addresses start with https://.', 'flagship-seo' ),
		'passedwhy' => __( 'These addresses ask browsers to use a secure connection.', 'flagship-seo' ),
	),
	'health.duplicates'                => array(
		'label'     => __( 'Check for repeated page details', 'flagship-seo' ),
		'help'      => __( 'Your home page sends the same kind of information more than once.', 'flagship-seo' ),
		'why'       => __( 'Search engines may choose a different title, description or address than you intended.', 'flagship-seo' ),
		'fix'       => __( 'Check your theme and active plugins. Keep just one tool responsible for each repeated detail.', 'flagship-seo' ),
		'passed'    => __( 'We found no repeated details among the items checked.', 'flagship-seo' ),
		'passedwhy' => __( 'A single set of details helps search engines understand which ones to use.', 'flagship-seo' ),
	),
	'health.canonical'                 => array(
		'label'     => __( 'Check the preferred home address', 'flagship-seo' ),
		'help'      => __( 'Your home page lists a different address as the preferred one, or gives no preference.', 'flagship-seo' ),
		'why'       => __( 'Search engines may list the wrong address.', 'flagship-seo' ),
		'fix'       => __( 'Check the site address in WordPress. In Advanced view, check the preferred address on your home page too.', 'flagship-seo' ),
		'passed'    => __( 'The preferred address matches your home page.', 'flagship-seo' ),
		'passedwhy' => __( 'This helps search engines show the right home page address.', 'flagship-seo' ),
	),
	'health.identity'                  => array(
		'label'     => __( 'Tell search engines who you are', 'flagship-seo' ),
		'help'      => __( 'Your site is missing its name or short description.', 'flagship-seo' ),
		'why'       => __( 'Readers may have trouble recognizing your site.', 'flagship-seo' ),
		'fix'       => __( 'Enter the name readers know and a short sentence about what you offer.', 'flagship-seo' ),
		'passed'    => __( 'Your site has a name and a short description.', 'flagship-seo' ),
		'passedwhy' => __( 'A familiar name and description help people recognize your site.', 'flagship-seo' ),
	),
	'health.incomplete'                => array(
		'label' => __( 'Enter your site name and complete the remaining steps.', 'flagship-seo' ),
	),
	'health.picture'                   => array(
		'label' => __( 'Choose a picture you can open in the media library.', 'flagship-seo' ),
	),
	'health.invalid'                   => array(
		'label' => __( 'We could not recognize this request. Refresh the page and try again.', 'flagship-seo' ),
	),
	'health.review-title-length'       => array(
		'label' => __( 'Open each page and aim for a clear title of about 30 to 60 characters.', 'flagship-seo' ),
	),
	'health.review-description-length' => array(
		'label' => __( 'Open each page and describe its main benefit in about 120 to 155 characters.', 'flagship-seo' ),
	),
	'health.review-h1'                 => array(
		'label' => __( 'Use one main heading on each page. Check whether your page layout already adds one.', 'flagship-seo' ),
	),
	'health.affected'                  => array(
		'label' => __( 'Pages affected: {n}.', 'flagship-seo' ),
	),
	'health.retry-rules'               => array(
		'label' => __( 'Ask your host to check that your site rules are available, then run the checks again.', 'flagship-seo' ),
	),
	'health.next-step'                 => array(
		'label' => __( 'Your next step', 'flagship-seo' ),
	),
	'health.review-next'               => array(
		'label' => __( 'Review your checklist to see what else you can improve.', 'flagship-seo' ),
	),
	'health.recent'                    => array(
		'label' => __( 'Last 10 changes', 'flagship-seo' ),
	),
	'health.fix-sitemap'               => array(
		'label' => __( 'Page lists are off in Flagship SEO.', 'flagship-seo' ),
		'why'   => __( 'A list helps search engines find your public pages.', 'flagship-seo' ),
		'fix'   => __( 'Turn on page lists to apply your saved choices.', 'flagship-seo' ),
	),
	'health.fix-duplicate-move'        => array(
		'label' => __( 'Two moves send visitors to the same page from the same address.', 'flagship-seo' ),
		'why'   => __( 'The general move already covers the more specific link.', 'flagship-seo' ),
		'fix'   => __( 'Review and remove the extra move.', 'flagship-seo' ),
	),
);
