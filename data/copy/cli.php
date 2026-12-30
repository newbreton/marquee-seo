<?php
/**
 * WP-CLI output labels and messages.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

defined( 'ABSPATH' ) || exit;

return array(
	'cli.denied'                  => array( 'label' => __( 'This user cannot manage SEO settings.', 'flagship-seo' ) ),
	'cli.score'                   => array(
		/* translators: %d: Health score out of 100. */
		'label' => __( 'Score: %d', 'flagship-seo' ),
	),
	'cli.health-complete'         => array( 'label' => __( 'Health checks complete.', 'flagship-seo' ) ),
	'cli.analysis-off'            => array( 'label' => __( 'The content analysis module is off.', 'flagship-seo' ) ),
	'cli.analysis-choice'         => array( 'label' => __( 'Choose either post IDs or --all.', 'flagship-seo' ) ),
	'cli.analysis-id'             => array( 'label' => __( 'Post IDs must be positive integers.', 'flagship-seo' ) ),
	'cli.analysis-usage'          => array( 'label' => __( 'Provide post IDs or use --all.', 'flagship-seo' ) ),
	'cli.analysis-skip-missing'   => array(
		/* translators: %d: Post ID. */
		'label' => __( 'Skipped missing or inaccessible post %d.', 'flagship-seo' ),
	),
	'cli.analysis-skip-queue'     => array(
		/* translators: %d: Post ID. */
		'label' => __( 'Skipped post %d.', 'flagship-seo' ),
	),
	'cli.analysis-skip-failed'    => array(
		/* translators: %d: Post ID. */
		'label' => __( 'Could not analyze post %d.', 'flagship-seo' ),
	),
	'cli.analysis-none'           => array( 'label' => __( 'No posts could be analyzed.', 'flagship-seo' ) ),
	'cli.analysis-done'           => array(
		/* translators: %d: Number of analyzed posts. */
		'label' => __( 'Analyzed %d posts.', 'flagship-seo' ),
	),
	'cli.no-sources'              => array( 'label' => __( 'No other plugin data sources are defined.', 'flagship-seo' ) ),
	'cli.scan-line'               => array(
		/* translators: 1: active state, 2: source ID, 3: source label, 4: post count. */
		'label' => __( '[%1$s] %2$s %3$s posts=%4$d', 'flagship-seo' ),
	),
	'cli.active'                  => array( 'label' => __( 'active', 'flagship-seo' ) ),
	'cli.absent'                  => array( 'label' => __( 'absent', 'flagship-seo' ) ),
	'cli.scan-complete'           => array( 'label' => __( 'Scan complete.', 'flagship-seo' ) ),
	'cli.migration-off'           => array( 'label' => __( 'The migration module is off.', 'flagship-seo' ) ),
	'cli.import-source'           => array( 'label' => __( 'Provide an active source ID from wp flagship-seo scan.', 'flagship-seo' ) ),
	'cli.import-confirm'          => array(
		/* translators: %s: Source ID. */
		'label' => __( 'Import data from %s?', 'flagship-seo' ),
	),
	'cli.import-start'            => array( 'label' => __( 'Could not start the import. Another import may be running.', 'flagship-seo' ) ),
	'cli.import-unfinished'       => array( 'label' => __( 'Import did not finish. Check the migration screen for details.', 'flagship-seo' ) ),
	'cli.import-done'             => array(
		/* translators: 1: values imported, 2: redirects imported. */
		'label' => __( 'Import finished: %1$d values, %2$d redirects.', 'flagship-seo' ),
	),
	'cli.format-choice'           => array( 'label' => __( 'Choose csv or json.', 'flagship-seo' ) ),
	'cli.local-file'              => array( 'label' => __( 'Provide a local file path.', 'flagship-seo' ) ),
	'cli.write-failed'            => array( 'label' => __( 'Could not write the page moves file.', 'flagship-seo' ) ),
	'cli.exported'                => array(
		/* translators: 1: number of rules, 2: file path. */
		'label' => __( 'Exported %1$d page moves to %2$s.', 'flagship-seo' ),
	),
	'cli.read-file'               => array( 'label' => __( 'Provide a readable page moves file.', 'flagship-seo' ) ),
	'cli.read-failed'             => array( 'label' => __( 'Could not read the page moves file.', 'flagship-seo' ) ),
	'cli.import-redirect-confirm' => array( 'label' => __( 'Import page moves from this file?', 'flagship-seo' ) ),
	'cli.no-redirects'            => array( 'label' => __( 'No page moves imported. Existing page moves were preserved.', 'flagship-seo' ) ),
	'cli.save-redirects'          => array( 'label' => __( 'Could not save the page moves.', 'flagship-seo' ) ),
	'cli.import-redirects-done'   => array(
		/* translators: 1: rules imported, 2: rules skipped. */
		'label' => __( 'Imported %1$d page moves and skipped %2$d.', 'flagship-seo' ),
	),
	'cli.row-fields'              => array(
		/* translators: %d: Row number. */
		'label' => __( 'Row %d: invalid page move fields.', 'flagship-seo' ),
	),
	'cli.row-error'               => array(
		/* translators: 1: Row number, 2: Error text. */
		'label' => __( 'Row %1$d: %2$s', 'flagship-seo' ),
	),
	'cli.no-rows'                 => array( 'label' => __( 'No page move rows found. Check the file format and headers.', 'flagship-seo' ) ),
);
