<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'migration.switch'                   => array(
		'label' => __( 'Bring your data from another SEO plugin', 'flagship-seo' ),
		'help'  => __( 'Move search titles, descriptions and page moves from another SEO plugin into Flagship SEO.', 'flagship-seo' ),
	),
	'migration.replace'                  => array(
		'label'   => __( 'Replace what I already wrote here', 'flagship-seo' ),
		'help'    => __( 'When you tick this box, the values from the other plugin will replace any values you already wrote in Flagship SEO.', 'flagship-seo' ),
		'why'     => __( 'Most people leave this unchecked. It keeps your own edits safe and only fills in what is missing.', 'flagship-seo' ),
		'warning' => __( 'This cannot be undone, except by using the undo button after the import finishes.', 'flagship-seo' ),
	),
	'migration.page'                     => array(
		'label' => __( 'Bring your data over', 'flagship-seo' ),
	),
	'migration.csv-page'                 => array(
		'label' => __( 'Spreadsheet export and import', 'flagship-seo' ),
	),
	'migration.job'                      => array(
		'label' => __( 'Bringing data over from another SEO plugin', 'flagship-seo' ),
	),
	'migration.imported'                 => array(
		'label' => __( 'Brought data over from another SEO plugin.', 'flagship-seo' ),
	),
	'migration.found'                    => array(
		/* translators: %s: name of the other SEO plugin. */
		'label' => __( 'We found %s on your site. Want to bring your titles and descriptions over?', 'flagship-seo' ),
	),
	'migration.none'                     => array(
		'label' => __( 'We did not find another SEO plugin on this site that we can bring data from.', 'flagship-seo' ),
	),
	'migration.preview'                  => array(
		'label' => __( 'See what will change', 'flagship-seo' ),
	),
	'migration.preview-title'            => array(
		/* translators: %s: plugin name. */
		'label' => __( 'What we will bring over from %s', 'flagship-seo' ),
	),
	'migration.back'                     => array(
		'label' => __( 'Go back', 'flagship-seo' ),
	),
	'migration.start'                    => array(
		'label' => __( 'Bring it over', 'flagship-seo' ),
	),
	'migration.scan-count'               => array(
		/* translators: %d: number of pages. */
		'label' => __( 'Pages and posts with data to bring over: %d.', 'flagship-seo' ),
	),
	'migration.posts-title'              => array(
		'label' => __( 'Titles, descriptions and other page settings', 'flagship-seo' ),
	),
	'migration.templates-title'          => array(
		'label' => __( 'Title templates', 'flagship-seo' ),
	),
	'migration.redirects-title'          => array(
		'label' => __( 'Page moves', 'flagship-seo' ),
	),
	'migration.no-changes'               => array(
		'label' => __( 'We found nothing to bring over from this plugin.', 'flagship-seo' ),
	),
	'migration.col-page'                 => array(
		'label' => __( 'Page', 'flagship-seo' ),
	),
	'migration.col-field'                => array(
		'label' => __( 'What', 'flagship-seo' ),
	),
	'migration.col-old'                  => array(
		'label' => __( 'In the other plugin', 'flagship-seo' ),
	),
	'migration.col-new'                  => array(
		'label' => __( 'In Flagship SEO', 'flagship-seo' ),
	),
	'migration.col-note'                 => array(
		'label' => __( 'What will happen', 'flagship-seo' ),
	),
	'migration.untitled'                 => array(
		/* translators: %d: page number. */
		'label' => __( 'Page #%d', 'flagship-seo' ),
	),
	'migration.showing'                  => array(
		/* translators: 1: Current page, 2: Total pages. */
		'label' => __( 'Page %1$d of %2$d', 'flagship-seo' ),
	),
	'migration.field-title'              => array(
		'label' => __( 'Search title', 'flagship-seo' ),
	),
	'migration.field-description'        => array(
		'label' => __( 'Search description', 'flagship-seo' ),
	),
	'migration.field-canonical'          => array(
		'label' => __( 'Main address', 'flagship-seo' ),
	),
	'migration.field-noindex'            => array(
		'label' => __( 'Hide from search', 'flagship-seo' ),
	),
	'migration.field-nofollow'           => array(
		'label' => __( 'Ask search engines not to follow links', 'flagship-seo' ),
	),
	'migration.field-social-title'       => array(
		'label' => __( 'Sharing title', 'flagship-seo' ),
	),
	'migration.field-social-description' => array(
		'label' => __( 'Sharing description', 'flagship-seo' ),
	),
	'migration.field-social-image'       => array(
		'label' => __( 'Sharing picture', 'flagship-seo' ),
	),
	'migration.field-keyphrase'          => array(
		'label' => __( 'Main topic words', 'flagship-seo' ),
	),
	'migration.field-template'           => array(
		'label' => __( 'Title template', 'flagship-seo' ),
	),
	'migration.field-redirect'           => array(
		'label' => __( 'Page move', 'flagship-seo' ),
	),
	'migration.context-home'             => array(
		'label' => __( 'Homepage', 'flagship-seo' ),
	),
	'migration.context-archive'          => array(
		'label' => __( 'Archive pages', 'flagship-seo' ),
	),
	'migration.context-search'           => array(
		'label' => __( 'Search results', 'flagship-seo' ),
	),
	'migration.context-404'              => array(
		'label' => __( 'Not found page', 'flagship-seo' ),
	),
	'migration.value-noindex'            => array(
		'label' => __( 'Hide from search', 'flagship-seo' ),
	),
	'migration.value-nofollow'           => array(
		'label' => __( 'Ask search engines not to follow links', 'flagship-seo' ),
	),
	'migration.value-image'              => array(
		/* translators: %d: picture number. */
		'label' => __( 'Picture #%d', 'flagship-seo' ),
	),
	'migration.out-import'               => array(
		'label' => __( 'Will be added', 'flagship-seo' ),
	),
	'migration.out-kept'                 => array(
		'label' => __( 'You already wrote your own, so yours stays', 'flagship-seo' ),
	),
	'migration.out-replace'              => array(
		'label' => __( 'Will replace what you wrote', 'flagship-seo' ),
	),
	'migration.out-same'                 => array(
		'label' => __( 'Already the same', 'flagship-seo' ),
	),
	'migration.out-flagged'              => array(
		'label' => __( 'We skipped this one', 'flagship-seo' ),
	),
	'migration.out-paused'               => array(
		'label' => __( 'Will be saved but turned off', 'flagship-seo' ),
	),
	'migration.reason-token'             => array(
		/* translators: %s: list of template parts. */
		'label' => __( 'Uses a template part we cannot convert: %s', 'flagship-seo' ),
	),
	'migration.reason-canonical'         => array(
		'label' => __( 'This is not a valid web address.', 'flagship-seo' ),
	),
	'migration.reason-image'             => array(
		'label' => __( 'We could not match this picture to a picture in your media library.', 'flagship-seo' ),
	),
	'migration.reason-value'             => array(
		'label' => __( 'This value could not be read.', 'flagship-seo' ),
	),
	'migration.reason-redirect-regex'    => array(
		'label' => __( 'Pattern matching moves are not supported.', 'flagship-seo' ),
	),
	'migration.reason-redirect-code'     => array(
		/* translators: %s: response code. */
		'label' => __( 'Response code %s is not supported.', 'flagship-seo' ),
	),
	'migration.reason-redirect-target'   => array(
		'label' => __( 'The destination is missing or is not on this site.', 'flagship-seo' ),
	),
	'migration.reason-redirect-source'   => array(
		'label' => __( 'The old address is missing or is not on this site.', 'flagship-seo' ),
	),
	'migration.reason-redirect-exists'   => array(
		'label' => __( 'You already have a move from this address.', 'flagship-seo' ),
	),
	'migration.running'                  => array(
		'label' => __( 'Bringing your data over. You can leave this page; the work keeps going.', 'flagship-seo' ),
	),
	'migration.progress'                 => array(
		/* translators: 1: pages done, 2: total pages. */
		'label' => __( 'Pages done: %1$d of %2$d.', 'flagship-seo' ),
	),
	'migration.complete'                 => array(
		'label' => __( 'The import is finished.', 'flagship-seo' ),
	),
	'migration.failed'                   => array(
		'label' => __( 'We could not finish bringing your data over. Check the site and try again.', 'flagship-seo' ),
	),
	'migration.resume'                   => array(
		'label' => __( 'Continue', 'flagship-seo' ),
	),
	'migration.stopped'                  => array(
		'label' => __( 'The import stopped. You can undo the changes already made.', 'flagship-seo' ),
	),
	'migration.redirect-sample'          => array(
		'label' => __( 'This preview shows the first group of page moves. The import will check all of them.', 'flagship-seo' ),
	),
	'migration.csv-sample'               => array(
		'label' => __( 'This preview shows up to 20 changed rows. The import will check every valid row.', 'flagship-seo' ),
	),
	'migration.csv-replace'              => array(
		'label' => __( 'Replace rows that already have settings. Blank cells will clear those values. Leave this unchecked to skip those rows.', 'flagship-seo' ),
	),
	'migration.field-primary'            => array(
		'label' => __( 'Main search phrase', 'flagship-seo' ),
	),
	'migration.cancel'                   => array(
		'label' => __( 'Stop the import', 'flagship-seo' ),
	),
	'migration.report-title'             => array(
		'label' => __( 'What we brought over', 'flagship-seo' ),
	),
	'migration.report-imported'          => array(
		/* translators: %d: number of values. */
		'label' => __( 'Values brought over: %d', 'flagship-seo' ),
	),
	'migration.report-kept'              => array(
		/* translators: %d: number of values. */
		'label' => __( 'Values you already wrote, kept: %d', 'flagship-seo' ),
	),
	'migration.report-flagged'           => array(
		/* translators: %d: number of items. */
		'label' => __( 'Items skipped: %d', 'flagship-seo' ),
	),
	'migration.report-redirects'         => array(
		/* translators: %d: number of page moves. */
		'label' => __( 'Page moves brought over: %d', 'flagship-seo' ),
	),
	'migration.report-templates'         => array(
		/* translators: %d: number of templates. */
		'label' => __( 'Title templates brought over: %d', 'flagship-seo' ),
	),
	'migration.report-flags-title'       => array(
		'label' => __( 'Items to check by hand', 'flagship-seo' ),
	),
	'migration.flag-line'                => array(
		/* translators: 1: Item name, 2: Value. */
		'label' => __( '%1$s: %2$s', 'flagship-seo' ),
	),
	'migration.undo'                     => array(
		'label' => __( 'Undo the last import', 'flagship-seo' ),
	),
	'migration.undo-help'                => array(
		'label' => __( 'This puts back the values you had before the last import.', 'flagship-seo' ),
	),
	'migration.undone'                   => array(
		'label' => __( 'The last import was undone.', 'flagship-seo' ),
	),
	'migration.undo-failed'              => array(
		'label' => __( 'We could not undo the last import. Check your latest values.', 'flagship-seo' ),
	),
	'migration.deactivate'               => array(
		/* translators: %s: plugin name. */
		'label' => __( '%s is still turned on. Two SEO plugins can add the same information twice. You can turn it off when you are ready.', 'flagship-seo' ),
	),
	'migration.plugins-link'             => array(
		'label' => __( 'Go to plugins', 'flagship-seo' ),
	),
	'migration.error'                    => array(
		'label' => __( 'We could not start the import. Check the site and try again.', 'flagship-seo' ),
	),
	'migration.csv-intro'                => array(
		'label' => __( 'For advanced users. Save or load search titles, descriptions and other page settings as a spreadsheet.', 'flagship-seo' ),
	),
	'migration.csv-export'               => array(
		'label' => __( 'Download the spreadsheet', 'flagship-seo' ),
	),
	'migration.csv-export-help'          => array(
		'label' => __( 'Save a spreadsheet with your posts and pages.', 'flagship-seo' ),
	),
	'migration.csv-import'               => array(
		'label' => __( 'Upload a spreadsheet', 'flagship-seo' ),
	),
	'migration.csv-import-help'          => array(
		'label' => __( 'Choose a spreadsheet in the same format as the download.', 'flagship-seo' ),
	),
	'migration.csv-file'                 => array(
		'label' => __( 'Spreadsheet file', 'flagship-seo' ),
	),
	'migration.csv-columns'              => array(
		/* translators: %s: column names. */
		'label' => __( 'The first row must have these column names: %s', 'flagship-seo' ),
	),
	'migration.csv-bad'                  => array(
		'label' => __( 'We could not read this file. Use the spreadsheet you downloaded from this page.', 'flagship-seo' ),
	),
	'migration.csv-bad-size'             => array(
		'label' => __( 'The file is too large. The limit is 1 MB.', 'flagship-seo' ),
	),
	'migration.csv-bad-rows'             => array(
		'label' => __( 'The file has too many rows. The limit is 500.', 'flagship-seo' ),
	),
	'migration.csv-bad-header'           => array(
		/* translators: %s: column names. */
		'label' => __( 'The first row must have these column names: %s', 'flagship-seo' ),
	),
	'migration.csv-expired'              => array(
		'label' => __( 'This check has expired. Upload the file again.', 'flagship-seo' ),
	),
	'migration.csv-valid'                => array(
		/* translators: %d: number of rows. */
		'label' => __( '%d rows are ready to import.', 'flagship-seo' ),
	),
	'migration.csv-invalid'              => array(
		/* translators: %d: number of rows. */
		'label' => __( '%d rows have problems and will be skipped.', 'flagship-seo' ),
	),
	'migration.csv-preview-title'        => array(
		'label' => __( 'Check the spreadsheet before importing', 'flagship-seo' ),
	),
	'migration.csv-import-button'        => array(
		'label' => __( 'Import these rows', 'flagship-seo' ),
	),
	'migration.csv-cancel'               => array(
		'label' => __( 'Cancel', 'flagship-seo' ),
	),
	'migration.csv-done'                 => array(
		/* translators: 1: number of imported rows, 2: number of skipped rows. */
		'label' => __( 'Imported %1$d rows. Skipped %2$d rows.', 'flagship-seo' ),
	),
	'migration.csv-col-row'              => array(
		'label' => __( 'Row', 'flagship-seo' ),
	),
	'migration.csv-col-problem'          => array(
		'label' => __( 'Problem', 'flagship-seo' ),
	),
	'migration.csv-err-id'               => array(
		'label' => __( 'The page number is missing or not valid.', 'flagship-seo' ),
	),
	'migration.csv-err-post'             => array(
		'label' => __( 'That page could not be found.', 'flagship-seo' ),
	),
	'migration.csv-err-canonical'        => array(
		'label' => __( 'This is not a valid web address.', 'flagship-seo' ),
	),
	'migration.csv-err-flag'             => array(
		'label' => __( 'Use 1, 0 or leave this cell blank.', 'flagship-seo' ),
	),
	'migration.csv-err-image'            => array(
		'label' => __( 'The picture number is not valid for your media library.', 'flagship-seo' ),
	),
	'migration.csv-err-duplicate'        => array(
		'label' => __( 'This page number appears more than once.', 'flagship-seo' ),
	),
	'migration.csv-err-type'             => array(
		'label' => __( 'The page type does not match.', 'flagship-seo' ),
	),
	'migration.csv-err-read'             => array(
		'label' => __( 'The file could not be read.', 'flagship-seo' ),
	),
	'migration.csv-imported'             => array(
		/* translators: %d: number of rows. */
		'label' => __( 'Imported %d rows from a spreadsheet.', 'flagship-seo' ),
	),
	'migration.wizard'                   => array(
		/* translators: %s: plugin name. */
		'label'   => __( 'Bring over titles and descriptions from %s?', 'flagship-seo' ),
		'help'    => __( 'This asks before anything changes on your site.', 'flagship-seo' ),
		'example' => __( 'We copy values into Flagship SEO and leave anything you already wrote unless you choose to replace it later.', 'flagship-seo' ),
		'why'     => __( 'This avoids having two plugins add the same information twice.', 'flagship-seo' ),
	),
	'migration.choice'                   => array(
		'label' => __( 'What would you like to do?', 'flagship-seo' ),
		'help'  => __( 'Pick one option below to continue.', 'flagship-seo' ),
	),
	'migration.choice-import'            => array(
		'label' => __( 'Bring my data over now (recommended)', 'flagship-seo' ),
	),
	'migration.choice-wait'              => array(
		'label' => __( 'Not now', 'flagship-seo' ),
	),
);
