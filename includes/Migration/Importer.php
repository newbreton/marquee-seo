<?php
/**
 * Resumable import from another SEO plugin with undo.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Migration;

use FlagshipSEO\Background\Manager;
use FlagshipSEO\Redirects\Rules as RedirectRules;
use FlagshipSEO\Settings;
use FlagshipSEO\UX\Activity;
use FlagshipSEO\UX\Copy;

/** Runs the import in background batches and restores the last import on undo. */
final class Importer {

	/** Background job hook. */
	const JOB = 'mrqseo_migration_import';

	/** Import progress state option. */
	const STATE = 'mrqseo_migration_progress';

	/** Pending snapshot option. */
	const SNAPSHOT = 'mrqseo_migration_snapshot';

	/** Last completed import snapshot option. */
	const UNDO = 'mrqseo_migration_undo';

	/** Maximum number of flagged items kept for the report. */
	const FLAG_LIMIT = 100;

	/** Register the import cron hook. */
	public static function register(): void {
		add_action( self::JOB, array( self::class, 'run' ) );
	}

	/** Retrieve current migration state or null. */
	public static function state(): ?array {
		$state = get_option( self::STATE );

		return is_array( $state ) ? $state : null;
	}

	/** Retrieve last undo snapshot if valid. */
	public static function last_undo(): ?array {
		$undo = get_option( self::UNDO );

		if ( ! is_array( $undo ) || empty( $undo['token'] ) || ! is_string( $undo['token'] ) ) {
			return null;
		}

		return $undo;
	}

	/**
	 * Return zeroed counts array.
	 *
	 * @return array<string, int>
	 */
	public static function empty_counts(): array {
		return array(
			'values'            => 0,
			'kept'              => 0,
			'flagged'           => 0,
			'redirects'         => 0,
			'redirects_skipped' => 0,
			'templates'         => 0,
			'templates_skipped' => 0,
		);
	}

	/**
	 * Begin a new import run.
	 *
	 * @param string $source_id Source identifier.
	 * @param bool   $replace   Whether to replace existing values.
	 */
	public static function start( string $source_id, bool $replace ): string|false {
		$token = false;
		Manager::exclusive(
			self::JOB,
			static function () use ( $source_id, $replace, &$token ) {
				$token = self::begin( $source_id, $replace );
				return false !== $token;
			}
		);
		return $token;
	}

	/**
	 * Initialize progress while holding the worker lock.
	 *
	 * @param string $source_id Source.
	 * @param bool   $replace Replace existing values.
	 */
	private static function begin( string $source_id, bool $replace ): string|false {
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) || null === Sources::get( $source_id ) ) {
			return false;
		}

		$current = self::state();

		if ( $current && empty( $current['complete'] ) ) {
			return false;
		}

		$token = wp_generate_uuid4();

		$state = array(
			'token'           => $token,
			'source'          => $source_id,
			'actor'           => get_current_user_id(),
			'chunks'          => 0,
			'replace'         => $replace,
			'stage'           => 'posts',
			'cursor'          => 0,
			'redirect_cursor' => 0,
			'processed'       => 0,
			'total'           => Sources::count_posts( $source_id ),
			'counts'          => self::empty_counts(),
			'flags'           => array(),
			'failed'          => false,
			'error'           => '',
			'complete'        => false,
			'undone'          => false,
			'started'         => time(),
			'finished'        => 0,
		);

		delete_option( self::SNAPSHOT );
		update_option( self::STATE, $state, false );

		$re_read = get_option( self::STATE );

		if ( ! is_array( $re_read ) || ( $re_read['token'] ?? '' ) !== $token ) {
			return false;
		}

		if ( ! Manager::schedule( self::JOB, array( $token ) ) ) {
			$state['failed'] = true;
			update_option( self::STATE, $state, false );

			return false;
		}

		return $token;
	}

	/** Resume a paused or interrupted import. */
	public static function resume(): bool {
		return Manager::exclusive( self::JOB, static fn() => self::interrupt( false ) );
	}

	/** Stop future work but retain the undo history. */
	public static function cancel(): bool {
		return Manager::exclusive( self::JOB, static fn() => self::interrupt( true ) );
	}

	/**
	 * Change the current job only between batches.
	 *
	 * @param bool $cancel Stop permanently instead of retrying.
	 */
	private static function interrupt( bool $cancel ): bool {
		$state = self::state();
		if ( ! $state || ! empty( $state['complete'] ) || ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			return false;
		}
		$state['failed'] = false;
		if ( ! $cancel ) {
			$state['actor'] = get_current_user_id();
			update_option( self::STATE, $state, false );
			return self::next( $state['token'], $state );
		}

		wp_clear_scheduled_hook( self::JOB, array( $state['token'] ) );
		$snapshot = get_option( self::SNAPSHOT );
		if ( ! is_array( $snapshot ) || ( $snapshot['token'] ?? '' ) !== $state['token'] ) {
			delete_option( self::STATE );
			return true;
		}
		$state['cancelled'] = true;
		self::finish( $state, $snapshot, $state['token'] );
		return true;
	}

	/**
	 * Entry point for the cron callback.
	 *
	 * @param string $token Run token.
	 */
	public static function run( string $token ): void {
		Manager::run( self::JOB, static fn() => self::batch( $token ) );
	}

	/**
	 * Undo a completed import via activity handler.
	 *
	 * @param mixed $context Activity context with the run token.
	 */
	public static function undo( mixed $context ): bool {
		return Manager::exclusive( self::JOB, static fn() => self::restore( $context ) );
	}

	/**
	 * Revert only unchanged imported values.
	 *
	 * @param mixed $context Activity token.
	 */
	private static function restore( mixed $context ): bool {
		$state = self::state();
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) || ( $state && empty( $state['complete'] ) ) ) {
			return false;
		}

		$undo = get_option( self::UNDO );

		if (
			! is_array( $undo ) ||
			empty( $undo['token'] ) ||
			! is_string( $undo['token'] ) ||
			! hash_equals( $undo['token'], (string) ( $context['token'] ?? '' ) )
		) {
			return false;
		}

		for ( $i = 0; $i < $undo['chunks']; ++$i ) {
			if ( ! is_array( get_option( self::SNAPSHOT . '_' . $undo['token'] . '_' . $i ) ) ) {
				return false;
			}
		}
		foreach ( self::entries( $undo ) as $entry ) {
			$post = (int) ( $entry['post'] ?? 0 );

			if ( $post <= 0 ) {
				continue;
			}

			if ( ! get_post( $post ) ) {
				continue;
			}

			if ( ! current_user_can( 'edit_post', $post ) ) {
				return false;
			}
		}

		$ok = true;

		foreach ( self::entries( $undo ) as $entry ) {
			$post = (int) ( $entry['post'] ?? 0 );
			$key  = (string) ( $entry['key'] ?? '' );
			$had  = ! empty( $entry['had'] );

			if ( $post <= 0 || '' === $key || ! get_post( $post ) ) {
				continue;
			}

			$current_had = metadata_exists( 'post', $post, $key );
			$current     = get_post_meta( $post, $key, true );

			if ( ! $current_had || $current !== $entry['written'] ) {
				continue;
			}

			if ( $had ) {
				if ( false === update_post_meta( $post, $key, wp_slash( $entry['value'] ) ) && get_post_meta( $post, $key, true ) !== $entry['value'] ) {
					$ok = false;
				}
			} elseif ( ! delete_post_meta( $post, $key ) && metadata_exists( 'post', $post, $key ) ) {
					$ok = false;
			}

			if ( ! $ok ) {
				return false;
			}
		}

		if ( is_array( $undo['settings'] ?? null ) ) {
			$settings = Settings::site();
			$options  = $settings->get();

			foreach ( $undo['settings'] as $group => $before ) {
				foreach ( $undo['written'][ $group ] ?? array() as $key => $written ) {
					if ( ( $options[ $group ][ $key ] ?? null ) !== $written ) {
						continue;
					}
					if ( array_key_exists( $key, $before ) ) {
						$options[ $group ][ $key ] = $before[ $key ];
					} else {
						unset( $options[ $group ][ $key ] );
					}
				}
			}
			$settings->restore( $options );
			$saved = $settings->get();
			foreach ( array_keys( $undo['settings'] ) as $group ) {
				if ( $saved[ $group ] !== $options[ $group ] ) {
					return false;
				}
			}
		}

		self::discard( $undo );
		delete_option( self::UNDO );

		$state = self::state();

		if ( $state && ( $state['token'] ?? '' ) === $undo['token'] ) {
			$state['undone'] = true;
			update_option( self::STATE, $state, false );
		}

		return true;
	}

	/** Trigger undo for the last completed import. */
	public static function undo_last(): bool {
		$undo = self::last_undo();

		if ( ! $undo ) {
			return false;
		}

		$activity = (int) ( $undo['activity'] ?? 0 );

		if ( $activity > 0 && ! Activity::expired( $activity ) ) {
			return Activity::undo( $activity );
		}

		return self::undo( array( 'token' => $undo['token'] ) );
	}

	/** Determine batch size via filter. */
	private static function batch_size(): int {
		return max( 1, min( 50, (int) apply_filters( 'mrqseo_migration_batch_size', 20 ) ) );
	}

	/**
	 * Process one batch during cron.
	 *
	 * @param string $token Run token.
	 */
	private static function batch( string $token ): void {
		if ( ! wp_doing_cron() ) {
			return;
		}

		$state = get_option( self::STATE );

		if (
			! is_array( $state ) ||
			( $state['token'] ?? '' ) !== $token ||
			! empty( $state['complete'] ) ||
			! empty( $state['failed'] )
		) {
			return;
		}

		try {
			if ( ! user_can( $state['actor'], \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
				$state['failed'] = true;
				update_option( self::STATE, $state, false );
				return;
			}
			self::process( $state, $token );
		} catch ( \Throwable $error ) {
			$state['failed'] = true;
			update_option( self::STATE, $state, false );
		}
	}

	/**
	 * Run the import pipeline for one stage.
	 *
	 * @param array  $state Current state.
	 * @param string $token Run token.
	 */
	private static function process( array $state, string $token ): void {
		$snapshot = get_option( self::SNAPSHOT );

		if ( ! is_array( $snapshot ) || ( $snapshot['token'] ?? '' ) !== $token ) {
			$snapshot = array(
				'token'    => $token,
				'source'   => $state['source'],
				'time'     => time(),
				'chunks'   => 0,
				'settings' => null,
				'activity' => 0,
			);
		}

		if ( ! array_key_exists( 'settings', $snapshot ) ) {
			$snapshot['settings'] = null;
		}

		$source  = (string) $state['source'];
		$replace = ! empty( $state['replace'] );

		if ( 'posts' === $state['stage'] ) {
			self::process_posts( $state, $snapshot, $token, $source, $replace );
			return;
		}

		if ( 'redirects' === $state['stage'] ) {
			self::process_redirects( $state, $snapshot, $token, $source );
			return;
		}

		if ( 'templates' === $state['stage'] ) {
			self::process_templates( $state, $snapshot, $token, $source, $replace );
		}
	}

	/**
	 * Process the posts import stage.
	 *
	 * @param array  $state    Current state.
	 * @param array  $snapshot Undo snapshot.
	 * @param string $token    Run token.
	 * @param string $source   Source identifier.
	 * @param bool   $replace  Whether to replace values.
	 * @throws \RuntimeException On a failed metadata write.
	 */
	private static function process_posts( array &$state, array &$snapshot, string $token, string $source, bool $replace ): void {
		$ids = Sources::post_ids_batch( $source, (int) $state['cursor'], self::batch_size() );

		if ( empty( $ids ) ) {
			$state['stage']           = 'redirects';
			$state['redirect_cursor'] = 0;
			self::save( $state, $snapshot );
			self::next( $token, $state );

			return;
		}

		_prime_post_caches( $ids, false );
		$chunk   = self::SNAPSHOT . '_' . $token . '_' . $state['chunks'];
		$entries = get_option( $chunk, array() );
		$row_map = Sources::rows( $source, $ids );

		foreach ( $ids as $id ) {
			$id = (int) $id;
			if ( ! user_can( $state['actor'], 'edit_post', $id ) ) {
				++$state['counts']['kept'];
				++$state['processed'];
				$state['cursor'] = $id;
				continue;
			}
			$plan = Planner::plan( $source, $id, $replace, isset( $row_map[ $id ] ) ? $row_map[ $id ] : null );

			foreach ( $plan['writes'] as $key => $value ) {
				$key = (string) $key;

				if ( '' === $key ) {
					continue;
				}

				$entries[ $id . ':' . $key ] ??= array(
					'written' => $value,
					'post'    => $id,
					'key'     => $key,
					'had'     => metadata_exists( 'post', $id, $key ),
					'value'   => get_post_meta( $id, $key, true ),
				);

			}

			foreach ( $plan['fields'] as $outcome ) {
				if ( 'import' === $outcome || 'replace' === $outcome ) {
					++$state['counts']['values'];
				} elseif ( 'kept' === $outcome ) {
					++$state['counts']['kept'];
				} elseif ( 'flagged' === $outcome ) {
					++$state['counts']['flagged'];
				}
			}

			foreach ( $plan['flags'] as $flag ) {
				if ( count( $state['flags'] ) < self::FLAG_LIMIT ) {
					$state['flags'][] = array(
						'post'   => $id,
						'field'  => (string) ( $flag['field'] ?? '' ),
						'reason' => (string) ( $flag['reason'] ?? '' ),
						'detail' => (string) ( $flag['detail'] ?? '' ),
					);
				}
			}

			++$state['processed'];
			$state['cursor'] = $id;
		}

		if ( $entries ) {
			$snapshot['chunks'] = ++$state['chunks'];
			self::checkpoint( $chunk, $entries );
			self::checkpoint( self::SNAPSHOT, $snapshot );
			foreach ( $entries as $entry ) {
				$id  = $entry['post'];
				$key = $entry['key'];
				if ( ! user_can( $state['actor'], 'edit_post', $id ) || get_post_meta( $id, $key, true ) !== $entry['value'] ) {
					continue;
				}
				if ( ! update_post_meta( $id, $key, wp_slash( $entry['written'] ) ) && get_post_meta( $id, $key, true ) !== $entry['written'] ) {
					throw new \RuntimeException();
				}
			}
		}
		self::save( $state, $snapshot );
		self::next( $token, $state );
	}

	/**
	 * Process the redirects import stage.
	 *
	 * @param array  $state    Current state.
	 * @param array  $snapshot Undo snapshot.
	 * @param string $token    Run token.
	 * @param string $source   Source identifier.
	 */
	private static function process_redirects( array &$state, array &$snapshot, string $token, string $source ): void {
		$batch = Redirects::batch( $source, (int) $state['redirect_cursor'], 50 );

		if ( empty( $batch['rows'] ) && ! empty( $batch['done'] ) ) {
			$state['stage'] = 'templates';
			self::save( $state, $snapshot );
			self::next( $token, $state );

			return;
		}

		$settings = Settings::site();
		$options  = $settings->get();
		$rules    = is_array( $options['redirects'] ?? null ) ? $options['redirects'] : array();
		$before   = $rules;

		foreach ( $batch['rows'] as $candidate ) {
			$rule = is_array( $candidate['rule'] ?? null ) ? $candidate['rule'] : null;

			if ( null === $rule ) {
				++$state['counts']['redirects_skipped'];

				if ( count( $state['flags'] ) < self::FLAG_LIMIT ) {
					$state['flags'][] = array(
						'post'   => null,
						'field'  => 'redirect',
						'reason' => 'migration.reason-redirect-' . (string) ( $candidate['reason'] ?? '' ),
						'detail' => (string) ( $candidate['detail'] ?? '' ),
					);
				}

				continue;
			}

			$rule_source = (string) $rule['source'];

			if ( isset( $rules[ $rule_source ] ) ) {
				++$state['counts']['redirects_skipped'];

				if ( count( $state['flags'] ) < self::FLAG_LIMIT ) {
					$state['flags'][] = array(
						'post'   => null,
						'field'  => 'redirect',
						'reason' => 'migration.reason-redirect-exists',
						'detail' => $rule_source,
					);
				}

				continue;
			}

			$rules[ $rule_source ] = $rule;
			++$state['counts']['redirects'];
		}

		if ( $rules !== $before ) {

			$snapshot['settings']['redirects'] = array();
			$options['redirects']              = RedirectRules::normalize( $rules );
			$added                             = array_diff_key( $options['redirects'], $before );
			$snapshot['written']['redirects']  = ( $snapshot['written']['redirects'] ?? array() ) + $added;
			self::checkpoint( self::SNAPSHOT, $snapshot );
			$settings->restore( $options );
		}

		$state['redirect_cursor'] = (int) $batch['next'];

		if ( ! empty( $batch['done'] ) ) {
			$state['stage'] = 'templates';
		}

		self::save( $state, $snapshot );
		self::next( $token, $state );
	}

	/**
	 * Process the templates import stage.
	 *
	 * @param array  $state    Current state.
	 * @param array  $snapshot Undo snapshot.
	 * @param string $token    Run token.
	 * @param string $source   Source identifier.
	 * @param bool   $replace  Whether to replace values.
	 */
	private static function process_templates( array &$state, array &$snapshot, string $token, string $source, bool $replace ): void {
		$plan = Templates::plan( $source, $replace );

		if ( ! empty( $plan['changed'] ) ) {
			$settings = Settings::site();
			$options  = $settings->get();

			$snapshot['settings']['title_templates'] ??= $options['title_templates'];
			$options['title_templates']                = $plan['templates'];
			$snapshot['written']['title_templates']    = $plan['templates'];
			self::checkpoint( self::SNAPSHOT, $snapshot );
			$settings->restore( $options );
		}

		$state['counts']['templates']         += (int) ( $plan['counts']['templates'] ?? 0 );
		$state['counts']['templates_skipped'] += (int) ( $plan['counts']['kept'] ?? 0 ) + (int) ( $plan['counts']['flagged'] ?? 0 );

		foreach ( $plan['rows'] as $row ) {
			if ( 'flagged' === ( $row['outcome'] ?? '' ) && count( $state['flags'] ) < self::FLAG_LIMIT ) {
				$state['flags'][] = array(
					'post'   => null,
					'field'  => 'template',
					'reason' => 'migration.reason-token',
					'detail' => implode( ', ', (array) ( $row['flagged'] ?? array() ) ),
				);
			}
		}
		self::finish( $state, $snapshot, $token );
	}

	/**
	 * Publish undo before closing a job.
	 *
	 * @param array  $state Report.
	 * @param array  $snapshot Undo manifest.
	 * @param string $token Run ID.
	 */
	private static function finish( array $state, array $snapshot, string $token ): void {
		$state['stage']    = 'done';
		$state['complete'] = true;
		$state['finished'] = time();

		$snapshot['activity'] = Activity::log(
			'migration',
			Copy::text( 'migration.imported' ),
			'migration_import',
			array( 'token' => $token )
		);

		$old = self::last_undo();
		self::checkpoint( self::UNDO, $snapshot );
		if ( $old && $old['token'] !== $token ) {
			self::discard( $old );
		}
		self::checkpoint( self::STATE, $state );
		delete_option( self::SNAPSHOT );
	}

	/**
	 * Persist state and snapshot to options.
	 *
	 * @param array $state    Current state.
	 * @param array $snapshot Undo snapshot.
	 */
	private static function save( array $state, array $snapshot ): void {
		self::checkpoint( self::SNAPSHOT, $snapshot );
		self::checkpoint( self::STATE, $state );
	}

	/**
	 * Schedule the next batch if not complete.
	 *
	 * @param string $token Run token.
	 * @param array  $state Current state.
	 */
	private static function next( string $token, array $state ): bool {
		if ( Manager::schedule( self::JOB, array( $token ) ) ) {
			return true;
		}
		$state['failed'] = true;
		update_option( self::STATE, $state, false );
		return false;
	}

	/**
	 * Refuse to write if rollback data cannot be saved.
	 *
	 * @param string $key Option.
	 * @param array  $value Expected data.
	 * @throws \RuntimeException When storage fails.
	 */
	private static function checkpoint( string $key, array $value ): void {
		if ( ! update_option( $key, $value, false ) && get_option( $key ) !== $value ) {
			throw new \RuntimeException();
		}
	}

	/**
	 * Stream rollback data one batch at a time.
	 *
	 * @param array $undo Manifest.
	 */
	private static function entries( array $undo ): \Generator {
		for ( $i = 0; $i < $undo['chunks']; ++$i ) {
			yield from get_option( self::SNAPSHOT . '_' . $undo['token'] . '_' . $i, array() );
		}
	}

	/**
	 * Remove obsolete batches.
	 *
	 * @param array $undo Manifest.
	 */
	private static function discard( array $undo ): void {
		for ( $i = 0; $i < $undo['chunks']; ++$i ) {
			delete_option( self::SNAPSHOT . '_' . $undo['token'] . '_' . $i );
		}
	}
}
