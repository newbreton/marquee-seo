<?php
/**
 * Remove scheduled work and honor each site's data-retention setting.
 *
 * @package FlagshipSEO
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/Settings.php';
require_once __DIR__ . '/includes/Schema/Entities.php';
require_once __DIR__ . '/includes/Health/Runner.php';
require_once __DIR__ . '/includes/Analysis/Worker.php';
require_once __DIR__ . '/includes/Analysis/Index.php';
require_once __DIR__ . '/includes/Content_Source.php';
require_once __DIR__ . '/includes/Meta/Fields.php';
require_once __DIR__ . '/includes/Meta/Descriptions.php';
require_once __DIR__ . '/includes/Meta/Regeneration.php';
require_once __DIR__ . '/includes/Editor/Focus.php';
require_once __DIR__ . '/includes/Editor/KeyphraseIndex.php';
require_once __DIR__ . '/includes/Module.php';
require_once __DIR__ . '/includes/Modules/SearchAppearance.php';
require_once __DIR__ . '/includes/Appearance/Rules.php';
require_once __DIR__ . '/includes/Social/Images.php';
require_once __DIR__ . '/includes/Social/Options.php';
require_once __DIR__ . '/includes/Migration/Importer.php';
require_once __DIR__ . '/includes/InternalLinks/Index.php';

$mrqseo_cleanup_site = static function (): void {
	global $wpdb;
	wp_unschedule_hook( FlagshipSEO\Content_Source::FETCH_HOOK );
	wp_unschedule_hook( FlagshipSEO\Meta\Descriptions::JOB );
	wp_unschedule_hook( FlagshipSEO\Meta\Regeneration::JOB );
	wp_unschedule_hook( FlagshipSEO\Editor\KeyphraseIndex::JOB );
	wp_unschedule_hook( FlagshipSEO\Modules\SearchAppearance::AUTHOR_JOB );
	wp_unschedule_hook( FlagshipSEO\Social\Images::JOB );
	wp_unschedule_hook( 'mrqseo_sitemap_build' );
	wp_unschedule_hook( 'mrqseo_page_list_build' );
	wp_unschedule_hook( 'mrqseo_bot_prune' );
	wp_unschedule_hook( 'mrqseo_llms_build' );
	wp_unschedule_hook( 'mrqseo_link_totals' );
	wp_unschedule_hook( FlagshipSEO\InternalLinks\Index::JOB );
	wp_unschedule_hook( FlagshipSEO\InternalLinks\Index::SYNC_JOB );
	wp_unschedule_hook( 'mrqseo_broken_links_check' );
	wp_unschedule_hook( 'mrqseo_broken_links_daily' );
	$guide = get_transient( 'mrqseo_llms_guide' );
	for ( $i = 1; $i <= ( $guide['pages'] ?? 0 ); ++$i ) {
		delete_transient( 'mrqseo_sitemap_llms_' . $i );
	}
	delete_transient( 'mrqseo_llms_guide' );
	wp_unschedule_hook( 'mrqseo_image_replace' );
	wp_unschedule_hook( FlagshipSEO\Health\Runner::WEEKLY );
	wp_unschedule_hook( FlagshipSEO\Health\Runner::JOB );
	wp_unschedule_hook( FlagshipSEO\Analysis\Worker::JOB );
	wp_unschedule_hook( FlagshipSEO\Analysis\Index::JOB );
	wp_unschedule_hook( 'mrqseo_check_sitemap_pages' );
	wp_unschedule_hook( FlagshipSEO\Migration\Importer::JOB );
	foreach ( array( 'mrqseo_regenerate_descriptions', 'mrqseo_check_sitemap_pages', 'mrqseo_sitemap_build', 'mrqseo_page_list_build', 'mrqseo_bot_prune', 'mrqseo_llms_build', FlagshipSEO\InternalLinks\Index::JOB, FlagshipSEO\InternalLinks\Index::SYNC_JOB, 'mrqseo_broken_links_check', 'mrqseo_image_replace', FlagshipSEO\Analysis\Worker::JOB, FlagshipSEO\Analysis\Index::JOB, FlagshipSEO\Health\Runner::JOB, FlagshipSEO\Migration\Importer::JOB ) as $job ) {
		delete_option( $job . '_lease' );
		delete_option( $job . '_last' );
		delete_option( $job . '_error' );
	}
	wp_unschedule_hook( 'mrqseo_recover_descriptions' );
	delete_option( 'mrqseo_regenerate_descriptions_failures' );
	$settings = get_option( FlagshipSEO\Settings::OPTION );
	if ( ! is_array( $settings ) || ! in_array( $settings['delete_data'] ?? false, array( true, 1, '1' ), true ) ) {
		return;
	}

	// WordPress cannot enumerate transient keys in a persistent object cache.
	$cursor = 0;
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One-time keyset scan of owned cache pointers.
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND post_id > %d ORDER BY post_id LIMIT 100",
				FlagshipSEO\Content_Source::CACHE_KEY,
				$cursor
			)
		);
		foreach ( $ids as $id ) {
			$cursor = (int) $id;
			FlagshipSEO\Content_Source::forget( $cursor );
		}
		$found = count( $ids );
	} while ( 100 === $found );
	delete_metadata( 'post', 0, FlagshipSEO\Content_Source::CACHE_KEY, '', true );

	// Include old revisions and orphaned timeout rows, even after a cache backend change.
	$cursor = 0;
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Discover only plugin-owned transient names.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT option_id, option_name FROM {$wpdb->options} WHERE option_id > %d AND (option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s) ORDER BY option_id LIMIT 100",
				$cursor,
				$wpdb->esc_like( '_transient_mrqseo_sitemap_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_mrqseo_sitemap_' ) . '%',
				$wpdb->esc_like( '_transient_mrqseo_html_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_mrqseo_html_' ) . '%',
				$wpdb->esc_like( '_transient_mrqseo_markdown_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_mrqseo_markdown_' ) . '%',
				$wpdb->esc_like( '_transient_mrqseo_auto_links_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_mrqseo_auto_links_' ) . '%',
				$wpdb->esc_like( '_transient_mrqseo_migration_csv_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_mrqseo_migration_csv_' ) . '%',
				$wpdb->esc_like( 'mrqseo_migration_snapshot_' ) . '%',
				$wpdb->esc_like( 'mrqseo_images_' ) . '%'
			)
		);
		foreach ( $rows as $row ) {
			$cursor = (int) $row->option_id;
			if ( preg_match( '/^mrqseo_(?:images_run_[a-f0-9-]{36}|(?:migration_snapshot|images_chunk)_[a-f0-9-]{36}_[0-9]+)$/D', $row->option_name ) ) {
				delete_option( $row->option_name );
			}
			if ( preg_match( '/^_transient_(?:timeout_)?mrqseo_(?:migration_csv_[0-9]+|html_[0-9]+_[a-f0-9]{32}|markdown_[0-9]+|auto_links_[0-9]+|sitemap_(?:chunk|health|pagelist|llms)_[0-9]+(?:_[a-f0-9-]{36}(?:_[0-9]+)?)?)$/D', $row->option_name ) ) {
				delete_option( $row->option_name );
			}
		}
		$found = count( $rows );
	} while ( 100 === $found );

	foreach ( FlagshipSEO\Meta\Fields::override_keys() as $key ) {
		delete_metadata( 'post', 0, $key, '', true );
		delete_metadata( 'term', 0, $key, '', true );
	}
	delete_metadata( 'post', 0, FlagshipSEO\Meta\Fields::GENERATED, '', true );
	delete_metadata( 'post', 0, FlagshipSEO\Social\Images::CACHE, '', true );
	delete_metadata( 'post', 0, FlagshipSEO\Social\Options::META, '', true );
	delete_metadata( 'post', 0, FlagshipSEO\InternalLinks\Index::PENDING, '', true );
	delete_metadata( 'post', 0, FlagshipSEO\InternalLinks\Index::META, '', true );
	foreach ( array_merge( FlagshipSEO\Schema\Entities::TYPES, array( 'mrqseo_location' ) ) as $entity_type ) {
		if ( ! post_type_exists( $entity_type ) ) {
			register_post_type( $entity_type, array( 'public' => false ) );
		}
		do {
			$entity_ids       = get_posts(
				array(
					'post_type'      => $entity_type,
					'post_status'    => array_keys( get_post_stati() ),
					'fields'         => 'ids',
					'posts_per_page' => 100,
				)
			);
			$continue_cleanup = ! empty( $entity_ids );
			foreach ( $entity_ids as $entity_id ) {
				if ( ! wp_delete_post( $entity_id, true ) ) {
					$continue_cleanup = false;
				}
			}
		} while ( $continue_cleanup );
	}
	foreach ( array( '_mrqseo_schema_template', '_mrqseo_schema_values', '_mrqseo_schema_map', '_mrqseo_schema_custom', '_mrqseo_schema_invalid' ) as $schema_key ) {
		delete_metadata( 'post', 0, $schema_key, '', true );
	}
	foreach ( array( FlagshipSEO\Editor\Focus::KEYPHRASES, FlagshipSEO\Editor\Focus::PRIORITY, FlagshipSEO\Appearance\Rules::META ) as $key ) {
		delete_metadata( 'post', 0, $key, '', true );
		delete_metadata( 'term', 0, $key, '', true );
	}
	FlagshipSEO\Editor\KeyphraseIndex::purge();
	FlagshipSEO\Analysis\Index::purge();
	foreach ( array( FlagshipSEO\Analysis\Worker::RESULT, FlagshipSEO\Analysis\Worker::PENDING, FlagshipSEO\Analysis\Worker::IGNORED ) as $key ) {
		delete_metadata( 'post', 0, $key, '', true );
	}
	foreach ( array( 'mrqseo_mode', 'mrqseo_dismissed', 'mrqseo_walkthrough', 'mrqseo_migration_csv' ) as $preference ) {
		delete_metadata( 'user', 0, $wpdb->prefix . $preference, '', true );
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.SchemaChange -- Drop only this site's journal after explicit opt-in.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'mrqseo_activity' ) );
	delete_option( 'mrqseo_activity_schema' );
	delete_option( 'mrqseo_recommendations' );
	delete_option( 'mrqseo_profile' );
	delete_option( 'mrqseo_local_started' );
	delete_option( FlagshipSEO\Health\Runner::STATE );
	delete_option( FlagshipSEO\Health\Runner::REPORT );
	delete_option( FlagshipSEO\Settings::OPTION );
	delete_option( FlagshipSEO\Meta\Regeneration::STATE );
	delete_option( FlagshipSEO\Migration\Importer::STATE );
	delete_option( FlagshipSEO\Migration\Importer::SNAPSHOT );
	delete_option( FlagshipSEO\Migration\Importer::UNDO );
	delete_option( FlagshipSEO\InternalLinks\Index::CURSOR );
	foreach ( array( 'mrqseo_link_revision', 'mrqseo_link_work', 'mrqseo_link_totals_last', 'mrqseo_link_totals_error', 'mrqseo_link_totals_lease' ) as $name ) {
		delete_option( $name );
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Remove temporary link totals.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'mrqseo_link_edge_' ) . '%' ) );
	delete_option( 'mrqseo_broken_links_report' );
	delete_option( 'mrqseo_broken_links_work' );
	delete_option( 'mrqseo_broken_links_slug_offers' );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Delete only this plugin's external check cache rows.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_mrqseo_broken_ext_' ) . '%', $wpdb->esc_like( '_transient_timeout_mrqseo_broken_ext_' ) . '%' ) );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Delete only this plugin's dated count options.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'mrqseo_bot_day_' ) . '%' ) );
	$pages = get_transient( 'mrqseo_page_list' );
	for ( $i = 0; $i < (int) ( $pages['chunks'] ?? 0 ); ++$i ) {
		delete_transient( 'mrqseo_sitemap_pagelist_' . $i );
	}
	delete_transient( 'mrqseo_page_list' );
	$directory = get_transient( 'mrqseo_sitemap_html' );
	$chunks    = (int) ( $directory['chunks'] ?? 0 );
	for ( $i = 0; $i < $chunks; ++$i ) {
		delete_transient( 'mrqseo_sitemap_chunk_' . $i );
	}
	delete_transient( 'mrqseo_sitemap_html' );
	delete_transient( 'mrqseo_sitemap_pages' );
	delete_transient( 'mrqseo_sitemap_health' );
};

if ( ! is_multisite() ) {
	$mrqseo_cleanup_site();
	return;
}

( static function () use ( $mrqseo_cleanup_site ): void {
	$batch_size = 100;
	$offset     = 0;

	do {
		$site_ids = get_sites(
			array(
				'fields'  => 'ids',
				'number'  => $batch_size,
				'offset'  => $offset,
				'orderby' => 'id',
				'order'   => 'ASC',
			)
		);

		foreach ( $site_ids as $site_id ) {
			switch_to_blog( (int) $site_id );
			try {
				$mrqseo_cleanup_site();
			} finally {
				restore_current_blog();
			}
		}

		$site_count = count( $site_ids );
		$offset    += $site_count;
	} while ( $site_count === $batch_size );
} )();
