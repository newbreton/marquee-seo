<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'ui.dashboard'        => array( 'label' => __( 'Dashboard', 'flagship-seo' ) ),
	'ui.content'          => array( 'label' => __( 'Content', 'flagship-seo' ) ),
	'ui.appearance'       => array( 'label' => __( 'Appearance', 'flagship-seo' ) ),
	'ui.technical'        => array( 'label' => __( 'Technical', 'flagship-seo' ) ),
	'ui.links'            => array( 'label' => __( 'Links', 'flagship-seo' ) ),
	'ui.tools'            => array( 'label' => __( 'Tools', 'flagship-seo' ) ),
	'ui.name'             => array( 'label' => __( 'Flagship SEO', 'flagship-seo' ) ),
	'ui.version'          => array( 'label' => __( 'Version', 'flagship-seo' ) ),
	'ui.screens'          => array( 'label' => __( 'Flagship SEO screens', 'flagship-seo' ) ),
	'ui.pages'            => array( 'label' => __( 'Pages in this section', 'flagship-seo' ) ),
	'ui.simple'           => array( 'label' => __( 'Simple', 'flagship-seo' ) ),
	'ui.advanced'         => array( 'label' => __( 'Advanced', 'flagship-seo' ) ),
	'ui.mode'             => array(
		'label' => __( 'View', 'flagship-seo' ),
		'help'  => __( 'Choose how many options you see. This only changes your view.', 'flagship-seo' ),
	),
	'ui.apply'            => array( 'label' => __( 'Change view', 'flagship-seo' ) ),
	'ui.note'             => array( 'label' => __( 'Choose Advanced above to see more settings and tabs.', 'flagship-seo' ) ),
	'ui.why'              => array( 'label' => __( 'Why this matters', 'flagship-seo' ) ),
	'ui.example'          => array( 'label' => __( 'Example', 'flagship-seo' ) ),
	'ui.recommended'      => array( 'label' => __( 'Recommended', 'flagship-seo' ) ),
	'ui.reset'            => array( 'label' => __( 'Reset to recommended', 'flagship-seo' ) ),
	'ui.what'             => array( 'label' => __( 'What\'s this?', 'flagship-seo' ) ),
	'ui.warning'          => array( 'label' => __( 'Take care', 'flagship-seo' ) ),
	'ui.dismiss'          => array( 'label' => __( 'Dismiss for good', 'flagship-seo' ) ),
	'ui.denied'           => array( 'label' => __( 'You cannot make this change. Ask a site administrator for help.', 'flagship-seo' ) ),
	'ui.save'             => array( 'label' => __( 'Save changes', 'flagship-seo' ) ),
	'ui.modules'          => array( 'label' => __( 'Modules', 'flagship-seo' ) ),
	'ui.remove'           => array(
		'label'   => __( 'Delete data on uninstall', 'flagship-seo' ),
		'help'    => __( 'Erase saved Flagship SEO settings and reports when you delete the plugin.', 'flagship-seo' ),
		'why'     => __( 'Keep this off to keep your work if you install the plugin again.', 'flagship-seo' ),
		'warning' => __( 'You cannot recover deleted settings here.', 'flagship-seo' ),
	),
	'ui.diagnostics'      => array( 'label' => __( 'Diagnostics', 'flagship-seo' ) ),
	'ui.activity'         => array( 'label' => __( 'Activity', 'flagship-seo' ) ),
	'ui.time'             => array( 'label' => __( 'Time', 'flagship-seo' ) ),
	'ui.module'           => array( 'label' => __( 'Module', 'flagship-seo' ) ),
	'ui.change'           => array( 'label' => __( 'What happened', 'flagship-seo' ) ),
	'ui.undo'             => array( 'label' => __( 'Undo', 'flagship-seo' ) ),
	'ui.undone'           => array( 'label' => __( 'Undone', 'flagship-seo' ) ),
	'ui.history'          => array( 'label' => __( 'The latest 500 changes appear here. You can undo a change when it is safe to do so.', 'flagship-seo' ) ),
	'ui.empty'            => array( 'label' => __( 'There are no changes to show yet.', 'flagship-seo' ) ),
	'ui.previous'         => array( 'label' => __( 'Previous', 'flagship-seo' ) ),
	'ui.next'             => array( 'label' => __( 'Next', 'flagship-seo' ) ),
	'ui.failed'           => array( 'label' => __( 'This change could not be undone. Check the latest settings before trying again.', 'flagship-seo' ) ),
	'ui.updated'          => array( 'label' => __( 'Your changes are saved.', 'flagship-seo' ) ),
	'ui.conflict'         => array( 'label' => __( 'These plugins may add the same information twice. Review their settings and choose one to handle each task.', 'flagship-seo' ) ),
	'ui.review'           => array( 'label' => __( 'Review settings', 'flagship-seo' ) ),
	'ui.saved'            => array( 'label' => __( 'Settings changed. Review the saved options before making further changes.', 'flagship-seo' ) ),
	'ui.reverted'         => array( 'label' => __( 'The earlier setting was restored.', 'flagship-seo' ) ),
	'ui.transfer'         => array( 'label' => __( 'Copy your settings to another site', 'flagship-seo' ) ),
	'ui.export'           => array( 'label' => __( 'Download settings', 'flagship-seo' ) ),
	'ui.backup'           => array( 'label' => __( 'Save a copy of your settings before importing. This copy leaves out personal preferences, email choices, progress, and the option to erase data.', 'flagship-seo' ) ),
	'ui.secrets'          => array( 'label' => __( 'The file contains no passwords or user accounts from WordPress. Check your own text and links for private details before sharing.', 'flagship-seo' ) ),
	'ui.scope'            => array( 'label' => __( 'Choose which settings to copy', 'flagship-seo' ) ),
	'ui.scope-help'       => array( 'label' => __( 'Only the ticked parts are included when downloading, and only the ticked parts are replaced when importing.', 'flagship-seo' ) ),
	'ui.no-modules'       => array( 'label' => __( 'Tick at least one part to copy.', 'flagship-seo' ) ),
	'ui.import'           => array( 'label' => __( 'Import settings', 'flagship-seo' ) ),
	'ui.paste'            => array( 'label' => __( 'Paste the contents of a Flagship SEO settings file.', 'flagship-seo' ) ),
	'ui.replace'          => array( 'label' => __( 'Importing replaces the options in the file, including module choices. Review them before continuing.', 'flagship-seo' ) ),
	'ui.private-export'   => array( 'label' => __( 'Some settings may contain an email address or a private key. Check your text and links, or leave that part out and try again.', 'flagship-seo' ) ),
	'ui.bad'              => array( 'label' => __( 'These settings could not be read. Use a settings file from this version of Flagship SEO.', 'flagship-seo' ) ),
	'ui.setup'            => array( 'label' => __( 'Setup wizard', 'flagship-seo' ) ),
	'ui.general'          => array( 'label' => __( 'Open General Settings', 'flagship-seo' ) ),
	'ui.overview'         => array( 'label' => __( 'Editor overview', 'flagship-seo' ) ),
	'ui.overview_help'    => array( 'label' => __( 'Open a post or page to edit how it appears in search results. Save your changes to check the content.', 'flagship-seo' ) ),
	'ui.posts'            => array( 'label' => __( 'Review posts', 'flagship-seo' ) ),
	'ui.pages_link'       => array( 'label' => __( 'Review pages', 'flagship-seo' ) ),
	'ui.reports'          => array( 'label' => __( 'Link reports', 'flagship-seo' ) ),
	'ui.reports_help'     => array( 'label' => __( 'These counts come from saved page checks. Open a page and run the check again after changing its links.', 'flagship-seo' ) ),
	'ui.no_reports'       => array( 'label' => __( 'No checked pages are available yet. Save a page to start a check.', 'flagship-seo' ) ),
	'ui.page'             => array( 'label' => __( 'Page', 'flagship-seo' ) ),
	'ui.internal'         => array( 'label' => __( 'Links to your site', 'flagship-seo' ) ),
	'ui.external'         => array( 'label' => __( 'Links to other sites', 'flagship-seo' ) ),
	'ui.paused'           => array( 'label' => __( 'This feature is off. Open Modules to turn it on.', 'flagship-seo' ) ),
	'ui.advanced_only'    => array( 'label' => __( 'Switch to Advanced above to open this page.', 'flagship-seo' ) ),
	'ui.notices'          => array( 'label' => __( 'Flagship SEO notices', 'flagship-seo' ) ),
	'ui.enabled'          => array( 'label' => __( 'Turned this feature on.', 'flagship-seo' ) ),
	'ui.disabled'         => array( 'label' => __( 'Turned this feature off.', 'flagship-seo' ) ),
	'ui.invalid'          => array( 'label' => __( 'This control is missing some details. Check the field registration.', 'flagship-seo' ) ),
	'ui.switch'           => array( 'label' => __( 'Settings', 'flagship-seo' ) ),
	'ui.imported'         => array( 'label' => __( 'Loaded settings from your backup.', 'flagship-seo' ) ),
	'ui.section'          => array(
		'label' => __( 'What this section does', 'flagship-seo' ),
	),
	'ui.ready'            => array(
		'label' => __( 'This is already set up for you. Change only what you need.', 'flagship-seo' ),
	),
	'ui.inactive'         => array(
		'label' => __( 'This feature is off. Turn it on under Tools > Modules to use these settings.', 'flagship-seo' ),
	),
	'ui.found'            => array(
		'label' => __( 'What we found', 'flagship-seo' ),
	),
	'ui.why-check'        => array(
		'label' => __( 'Why it matters', 'flagship-seo' ),
	),
	'ui.fix'              => array(
		'label' => __( 'How to fix it', 'flagship-seo' ),
	),
	'ui.next-check'       => array(
		'label' => __( 'What to do', 'flagship-seo' ),
	),
	'ui.good'             => array(
		'label' => __( 'Good', 'flagship-seo' ),
	),
	'ui.better'           => array(
		'label' => __( 'Could be better', 'flagship-seo' ),
	),
	'ui.attention'        => array(
		'label' => __( 'Needs attention', 'flagship-seo' ),
	),
	'ui.unknown'          => array(
		'label' => __( 'Could not check', 'flagship-seo' ),
	),
	'ui.hint'             => array(
		'label' => __( 'Suggestion', 'flagship-seo' ),
	),
	'ui.info'             => array(
		'label' => __( 'For reference', 'flagship-seo' ),
	),
	'ui.ignored'          => array(
		'label' => __( 'Ignored', 'flagship-seo' ),
	),
	'ui.auto'             => array(
		'label' => __( 'Turned this feature on after checking your site.', 'flagship-seo' ),
	),
	'ui.detected'         => array(
		'label' => __( 'We turned on features that work with your site. Review them here or turn off any you do not need.', 'flagship-seo' ),
	),
	'ui.turn-off'         => array(
		'label' => __( 'Turn off', 'flagship-seo' ),
	),
	'ui.fix-now'          => array(
		'label' => __( 'Fix it', 'flagship-seo' ),
	),
	'ui.review-fix'       => array(
		'label' => __( 'Review this change', 'flagship-seo' ),
	),
	'ui.confirm-fix'      => array(
		'label' => __( 'Confirm change', 'flagship-seo' ),
	),
	'ui.cancel-fix'       => array(
		'label' => __( 'Cancel', 'flagship-seo' ),
	),
	'ui.stale-fix'        => array(
		'label' => __( 'We could not safely make this change. Check the latest results before trying again.', 'flagship-seo' ),
	),
	'ui.diag-off'         => array(
		'label' => __( 'Warnings about other search tools are off. Turn them on under Tools > Modules to check for overlapping tools.', 'flagship-seo' ),
	),
	'ui.diag-none'        => array(
		'label' => __( 'No other search tools that this check knows about are active on your site.', 'flagship-seo' ),
	),
	'ui.diag-list'        => array(
		'label' => __( 'These active search tools may do some of the same jobs. Review their settings and keep one tool for each job.', 'flagship-seo' ),
	),
	'ui.jobs'             => array(
		'label' => __( 'Tasks that run in the background', 'flagship-seo' ),
	),
	'ui.job-descriptions' => array(
		'label' => __( 'Updating search descriptions', 'flagship-seo' ),
	),
	'ui.job-sitemap'      => array(
		'label' => __( 'Checking the page list for search engines', 'flagship-seo' ),
	),
	'ui.job-html'         => array(
		'label' => __( 'Building the page list for visitors', 'flagship-seo' ),
	),
	'ui.job-line'         => array(
		/* translators: 1: Task name, 2: Last run time, 3: Next scheduled run. */
		'label' => __( '%1$s. Last run %2$s. Next scheduled run %3$s.', 'flagship-seo' ),
	),
	'ui.job-never'        => array(
		'label' => __( 'has not run yet', 'flagship-seo' ),
	),
	'ui.job-none'         => array(
		'label' => __( 'not scheduled', 'flagship-seo' ),
	),
	'ui.job-error'        => array(
		'label' => __( 'We could not schedule this task. Check that your site can run scheduled tasks, then start it again.', 'flagship-seo' ),
	),
	'ui.http-off'         => array(
		'label' => __( 'Flagship SEO does not download pages while checking content.', 'flagship-seo' ),
	),
);
