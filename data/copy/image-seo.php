<?php
/**
 * Flagship SEO interface text.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'image-seo.page'                 => array( 'label' => __( 'Picture descriptions', 'flagship-seo' ) ),
	'image-seo.switch'               => array(
		'label' => __( 'Picture descriptions', 'flagship-seo' ),
		'help'  => __( 'Review missing {{alt text}} and improve image descriptions.', 'flagship-seo' ),
	),
	'image-seo.edited'               => array( 'label' => __( 'Finished updating image details. You can review the changes in the image editor.', 'flagship-seo' ) ),
	'image-seo.intro'                => array(
		'label' => __( 'Help people who cannot see a picture understand it. We leave existing descriptions and pictures marked as decoration alone. Automatic suggestions only change what visitors see.', 'flagship-seo' ),
	),
	'image-seo.alt'                  => array(
		'label'   => __( 'Suggest missing picture descriptions', 'flagship-seo' ),
		'help'    => __( 'Use the file name or your own wording to describe pictures that have no description.', 'flagship-seo' ),
		'warning' => __( 'Check your file names first. A name like IMG123 may confuse readers.', 'flagship-seo' ),
	),
	'image-seo.title'                => array(
		'label' => __( 'Add missing picture titles', 'flagship-seo' ),
		'help'  => __( 'Add a title when the picture has no description or title.', 'flagship-seo' ),
	),
	'image-seo.caption'              => array(
		'label' => __( 'Add missing captions', 'flagship-seo' ),
		'help'  => __( 'Show a line under a picture if it has no description or caption.', 'flagship-seo' ),
	),
	'image-seo.alt_template'         => array(
		'label' => __( 'Wording for picture descriptions', 'flagship-seo' ),
		'help'  => __( 'Choose what to use for a missing description.', 'flagship-seo' ),
	),
	'image-seo.title_template'       => array(
		'label' => __( 'Wording for picture titles', 'flagship-seo' ),
		'help'  => __( 'Choose what to use for a missing picture title.', 'flagship-seo' ),
	),
	'image-seo.caption_template'     => array(
		'label' => __( 'Wording for captions', 'flagship-seo' ),
		'help'  => __( 'Choose the words visitors see below the picture.', 'flagship-seo' ),
	),
	'image-seo.codes'                => array(
		'label' => __( 'Use {file} for the file name, {title} for the page title, {site} for the site name and {group} for the first category.', 'flagship-seo' ),
	),
	'image-seo.open'                 => array(
		'label' => __( 'Review pictures', 'flagship-seo' ),
	),
	'image-seo.description'          => array(
		'label' => __( 'Picture description', 'flagship-seo' ),
		'help'  => __( 'Explain what the picture adds to the page, or save an empty box if it is only decoration.', 'flagship-seo' ),
	),
	'image-seo.find'                 => array(
		'label' => __( 'Words to find', 'flagship-seo' ),
		'help'  => __( 'Enter the exact words to look for, including capital letters.', 'flagship-seo' ),
	),
	'image-seo.replace'              => array(
		'label' => __( 'New words', 'flagship-seo' ),
		'help'  => __( 'Enter the new wording, or leave this blank to remove the words you found.', 'flagship-seo' ),
	),
	'image-seo.match-alt'            => array(
		'label' => __( 'Search picture descriptions', 'flagship-seo' ),
		'help'  => __( 'Check the words read aloud by screen readers.', 'flagship-seo' ),
	),
	'image-seo.match-title'          => array(
		'label' => __( 'Search picture titles', 'flagship-seo' ),
		'help'  => __( 'Check the names shown in your media library.', 'flagship-seo' ),
	),
	'image-seo.match-caption'        => array(
		'label' => __( 'Search captions', 'flagship-seo' ),
		'help'  => __( 'Check the words that appear under pictures.', 'flagship-seo' ),
	),
	'image-seo.missing-only'         => array(
		'label' => __( 'Show pictures that still need a description', 'flagship-seo' ),
		'help'  => __( 'Skip pictures that have a description or that you marked as decoration.', 'flagship-seo' ),
	),
	'image-seo.alt-label'            => array(
		'label' => __( 'Picture description', 'flagship-seo' ),
	),
	'image-seo.title-label'          => array(
		'label' => __( 'Picture title', 'flagship-seo' ),
	),
	'image-seo.caption-label'        => array(
		'label' => __( 'Caption', 'flagship-seo' ),
	),
	'image-seo.status'               => array(
		'label' => __( 'Description status', 'flagship-seo' ),
	),
	'image-seo.missing'              => array(
		'label' => __( 'Missing', 'flagship-seo' ),
	),
	'image-seo.decorative'           => array(
		'label' => __( 'Marked as decoration', 'flagship-seo' ),
	),
	'image-seo.provided'             => array(
		'label' => __( 'Written', 'flagship-seo' ),
	),
	'image-seo.pages'                => array(
		/* translators: 1: Current page, 2: Total pages. */
		'label' => __( 'Page %1$d of %2$d', 'flagship-seo' ),
	),
	'image-seo.journal'              => array(
		'label' => __( 'Replace words or undo changes', 'flagship-seo' ),
	),
	'image-seo.instructions'         => array(
		'label' => __( 'Check each suggestion before saving. This updates your media library. Descriptions already saved inside pages stay the same.', 'flagship-seo' ),
	),
	'image-seo.show'                 => array(
		'label' => __( 'Show all pictures', 'flagship-seo' ),
	),
	'image-seo.missing-view'         => array(
		'label' => __( 'Show pictures missing descriptions', 'flagship-seo' ),
	),
	'image-seo.error'                => array(
		'label' => __( 'We could not save this change. Refresh the page and try again.', 'flagship-seo' ),
	),
	'image-seo.saved'                => array(
		'label' => __( 'Saved', 'flagship-seo' ),
	),
	'image-seo.image'                => array(
		'label' => __( 'Picture', 'flagship-seo' ),
	),
	'image-seo.suggest'              => array(
		'label' => __( 'Use suggestion', 'flagship-seo' ),
	),
	'image-seo.save'                 => array(
		'label' => __( 'Save', 'flagship-seo' ),
	),
	'image-seo.none'                 => array(
		'label' => __( 'There are no pictures you can edit in this view.', 'flagship-seo' ),
	),
	'image-seo.job-writing'          => array(
		'label' => __( 'Checking this change', 'flagship-seo' ),
	),
	'image-seo.job-discarding'       => array(
		'label' => __( 'Removing history', 'flagship-seo' ),
	),
	'image-seo.job-paused'           => array(
		'label' => __( 'We could not save your progress. Resume the job to check the last change and continue.', 'flagship-seo' ),
	),
	'image-seo.job-remove'           => array(
		'label' => __( 'Remove this history', 'flagship-seo' ),
	),
	'image-seo.job-warning'          => array(
		'label' => __( 'Your pictures will stay as they are. Removing this history permanently removes the option to undo these changes.', 'flagship-seo' ),
	),
	'image-seo.job-confirm'          => array(
		'label' => __( 'Permanently remove history', 'flagship-seo' ),
	),
	'image-seo.job-error'            => array(
		'label' => __( 'We could not start this task. Check your search and try again. If the task appears in your history, open it and resume it.', 'flagship-seo' ),
	),
	'image-seo.job-find-and-replace' => array(
		'label' => __( 'Find and replace words', 'flagship-seo' ),
	),
	'image-seo.job-instructions'     => array(
		'label' => __( 'Preview matching words across your pictures before applying changes. We skip very long or formatted text.', 'flagship-seo' ),
	),
	'image-seo.job-preview-changes'  => array(
		'label' => __( 'Preview changes', 'flagship-seo' ),
	),
	'image-seo.job-undo-log'         => array(
		'label' => __( 'Change history', 'flagship-seo' ),
	),
	'image-seo.job-newer-runs'       => array(
		'label' => __( 'Newer changes', 'flagship-seo' ),
	),
	'image-seo.job-older-runs'       => array(
		'label' => __( 'Older changes', 'flagship-seo' ),
	),
	'image-seo.job-scanning'         => array(
		'label' => __( 'Looking for matches', 'flagship-seo' ),
	),
	'image-seo.job-dry-run-preview'  => array(
		'label' => __( 'Preview only', 'flagship-seo' ),
	),
	'image-seo.job-applying'         => array(
		'label' => __( 'Saving changes', 'flagship-seo' ),
	),
	'image-seo.job-finished'         => array(
		'label' => __( 'Finished', 'flagship-seo' ),
	),
	'image-seo.job-undoing'          => array(
		'label' => __( 'Reversing changes', 'flagship-seo' ),
	),
	'image-seo.job-undo-finished'    => array(
		'label' => __( 'Changes reversed', 'flagship-seo' ),
	),
	'image-seo.job-owner'            => array(
		'label' => __( 'The person who started this step no longer has permission. You can finish it using your own permissions.', 'flagship-seo' ),
	),
	'image-seo.job-takeover'         => array(
		'label' => __( 'Continue under my account', 'flagship-seo' ),
	),
	'image-seo.job-unavailable'      => array(
		'label' => __( 'Work stopped because the history is incomplete. Some changes may already be saved. Review the remaining records before removing them. Removing history does not undo changes.', 'flagship-seo' ),
	),
	'image-seo.job-proposed'         => array(
		'label' => __( 'Suggested', 'flagship-seo' ),
	),
	'image-seo.job-applied'          => array(
		'label' => __( 'Saved', 'flagship-seo' ),
	),
	'image-seo.job-skipped'          => array(
		'label' => __( 'Skipped', 'flagship-seo' ),
	),
	'image-seo.job-undo-skipped'     => array(
		'label' => __( 'Kept a later edit', 'flagship-seo' ),
	),
	'image-seo.matches'              => array(
		/* translators: %d: Matching fields. */
		'label' => __( 'We found %d matches. We skip pictures you cannot edit and any text changed since the preview.', 'flagship-seo' ),
	),
	'image-seo.job-image-id'         => array(
		'label' => __( 'Picture number', 'flagship-seo' ),
	),
	'image-seo.job-field'            => array(
		'label' => __( 'Type of text', 'flagship-seo' ),
	),
	'image-seo.job-before'           => array(
		'label' => __( 'Before', 'flagship-seo' ),
	),
	'image-seo.job-after'            => array(
		'label' => __( 'After', 'flagship-seo' ),
	),
	'image-seo.job-status'           => array(
		'label' => __( 'Progress', 'flagship-seo' ),
	),
	'image-seo.job-batches'          => array(
		'label' => __( 'WordPress checks up to 20 pictures at a time.', 'flagship-seo' ),
	),
	'image-seo.job-refresh-status'   => array(
		'label' => __( 'Refresh progress', 'flagship-seo' ),
	),
	'image-seo.job-resume-job'       => array(
		'label' => __( 'Continue', 'flagship-seo' ),
	),
	'image-seo.job-apply-all'        => array(
		'label' => __( 'Apply changes to all matching pictures', 'flagship-seo' ),
	),
	'image-seo.job-undo-this-run'    => array(
		'label' => __( 'Undo these changes', 'flagship-seo' ),
	),
	'image-seo.applied'              => array(
		'label' => __( 'Updated the automatic picture settings.', 'flagship-seo' ),
	),
	'image-seo.filled'               => array(
		'label' => __( 'Filled a missing picture description in the media library.', 'flagship-seo' ),
	),
	'image-seo.proposal'             => array(
		'label' => __( 'If this text describes the picture accurately, save it in the media library. It may appear wherever you reuse the picture. Text saved inside a page stays unchanged.', 'flagship-seo' ),
	),
	'image-seo.undo-requested'       => array(
		'label' => __( 'Undo requested. Check picture history for progress.', 'flagship-seo' ),
	),
	'image-seo.undo-done'            => array(
		'label' => __( 'Finished checking which picture changes could be reversed. See picture history for any skipped edits.', 'flagship-seo' ),
	),
);
