<?php
/**
 * Bounded image replacement jobs and undo journals.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Images;

use FlagshipSEO\Background\Manager;

/** Each run owns an immutable search and paginated before/after records. */
final class Replace {
	public const JOB    = 'mrqseo_image_replace';
	public const PREFIX = 'mrqseo_images_run_';
	private const SIZE  = 20;

	/**
	 * Create a preview. Only the signed admin handler starts a job.
	 *
	 * @param string $find Literal text.
	 * @param string $replacement New text.
	 * @param array  $fields Requested fields.
	 */
	public static function start( string $find, string $replacement, array $fields ): string {
		$fields = array_intersect( Templates::FIELDS, $fields );
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) || ! $fields || '' === $find || $find === $replacement || strlen( $find ) > 1000 || strlen( $replacement ) > 1000 ) {
			return '';
		}
		$token = wp_generate_uuid4();
		$run   = array(
			'user'        => get_current_user_id(),
			'time'        => time(),
			'find'        => $find,
			'replacement' => $replacement,
			'fields'      => $fields,
			'phase'       => 'scan',
			'cursor'      => 0,
			'pages'       => 0,
			'matches'     => 0,
		);
		if ( ! add_option( self::PREFIX . $token, $run, '', false ) ) {
			return '';
		}
		if ( ! Manager::schedule( self::JOB, array( $token ) ) ) {
			delete_option( self::PREFIX . $token );
			return '';
		}
		return $token;
	}

	/**
	 * Only allow writes after preview, or undo after completed writes.
	 *
	 * @param string $token Run UUID.
	 * @param string $action Requested transition.
	 */
	public static function transition( string $token, string $action ): bool {
		if ( ! wp_is_uuid( $token ) || ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			return false;
		}
		return Manager::exclusive( self::JOB, static fn() => self::change_phase( $token, $action ) );
	}

	/**
	 * Read the current phase under the worker lease before accepting an edit.
	 *
	 * @param string $token Run UUID.
	 * @param string $action Requested transition.
	 */
	private static function change_phase( string $token, string $action ): bool {
		$key = self::PREFIX . $token;
		wp_cache_delete( $key, 'options' );
		$run = get_option( $key );
		if ( ! $run ) {
			return false;
		}
		if ( in_array( $action, array( 'resume', 'takeover' ), true ) && in_array( $run['phase'], array( 'scan', 'apply', 'undo', 'discard' ), true ) ) {
			$authorized = user_can( $run['user'], \FlagshipSEO\Access\Roles::CAPABILITY );
			if ( 'takeover' === $action ) {
				if ( $authorized || ! current_user_can( 'upload_files' ) ) {
					return false;
				}
				$run['user'] = get_current_user_id();
				if ( ! update_option( $key, $run, false ) ) {
					return false;
				}
			} elseif ( ! $authorized ) {
				return false;
			}
			return Manager::schedule( self::JOB, array( $token ) );
		}
		if ( 'discard' === $action && in_array( $run['phase'], array( 'preview', 'done', 'undone', 'error' ), true ) ) {
			$run['phase'] = 'discard';
			$run['user']  = get_current_user_id();
			return update_option( $key, $run, false ) && Manager::schedule( self::JOB, array( $token ) );
		}
		$next = array(
			'preview' => 'apply',
			'done'    => 'undo',
		);
		if ( ! $run['pages'] || ( $next[ $run['phase'] ] ?? null ) !== $action ) {
			return false;
		}
		$run['phase']  = $action;
		$run['user']   = get_current_user_id();
		$run['cursor'] = 0;
		return update_option( $key, $run, false ) && Manager::schedule( self::JOB, array( $token ) );
	}

	/**
	 * Run one bounded batch under a site lease.
	 *
	 * @param string $token Run UUID.
	 */
	public static function run( string $token ): void {
		if ( ! wp_doing_cron() || ! wp_is_uuid( $token ) ) {
			return;
		}
		$key    = self::PREFIX . $token;
		$failed = false;
		Manager::run(
			self::JOB,
			static function () use ( $key, $token, &$failed ) {
				wp_cache_delete( $key, 'options' );
				$run = get_option( $key );
				if ( ! $run || ! user_can( $run['user'], \FlagshipSEO\Access\Roles::CAPABILITY ) || in_array( $run['phase'], array( 'done', 'undone' ), true ) ) {
					return;
				}
				unset( $run['paused'] );
				if ( 'discard' === $run['phase'] ) {
					for ( $i = 0; $i < self::SIZE && $run['pages'] > 0; ++$i ) {
						$chunk = self::chunk( $token, $run['pages'] );
						if ( ! delete_option( $chunk ) && false !== get_option( $chunk ) ) {
							$run['paused'] = true;
							update_option( $key, $run, false );
							return;
						}
						--$run['pages'];
					}
					if ( ! $run['pages'] ) {
						if ( ! delete_option( $key ) ) {
							$run['paused'] = true;
							update_option( $key, $run, false );
						}
						return;
					}
				} elseif ( 'scan' === $run['phase'] ) {
					self::scan( $run, $token );
				} elseif ( in_array( $run['phase'], array( 'apply', 'undo' ), true ) ) {
					self::write( $run, $token );
				}
				if ( ! update_option( $key, $run, false ) && get_option( $key ) !== $run ) {
					$failed = true;
					update_option( self::JOB . '_error', time(), false );
				} elseif ( 'done' === $run['phase'] ) {
					\FlagshipSEO\UX\Activity::log( 'image-seo', \FlagshipSEO\UX\Copy::text( 'image-seo.edited' ), 'picture_batch', array( 'token' => $token ) );
				} elseif ( 'undone' === $run['phase'] ) {
					\FlagshipSEO\UX\Activity::log( 'image-seo', \FlagshipSEO\UX\Copy::text( 'image-seo.undo-done' ) );
				}
			}
		);
		$run = get_option( $key );
		if ( ! $failed && $run && empty( $run['paused'] ) && user_can( $run['user'], \FlagshipSEO\Access\Roles::CAPABILITY ) && in_array( $run['phase'], array( 'scan', 'apply', 'undo', 'discard' ), true ) ) {
			Manager::schedule( self::JOB, array( $token ) );
		}
	}

	/**
	 * Read plain fields exactly, including slashes.
	 *
	 * @param int    $id Image.
	 * @param string $field Field name.
	 */
	private static function read( int $id, string $field ): string {
		return 'alt' === $field ? (string) get_post_meta( $id, Templates::ALT, true ) : (string) get_post_field( 'title' === $field ? 'post_title' : 'post_excerpt', $id, 'raw' );
	}

	/**
	 * Skip rich markup and bound expansion before allocating replacement text.
	 *
	 * @param string $before Stored field.
	 * @param string $find Literal text.
	 * @param string $replacement Replacement.
	 */
	public static function propose( string $before, string $find, string $replacement ): ?string {
		if ( '' === $find || ! str_contains( $before, $find ) || strlen( $before ) > 16384 || str_contains( $before, '<' ) ) {
			return null;
		}
		if ( strlen( $before ) + substr_count( $before, $find ) * ( strlen( $replacement ) - strlen( $find ) ) > 16384 ) {
			return null;
		}
		return str_replace( $find, $replacement, $before );
	}

	/**
	 * Keyset scan avoids loading the full library.
	 *
	 * @param array  $run Progress.
	 * @param string $token UUID.
	 */
	private static function scan( array &$run, string $token ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Cron-only attachment keyset pagination.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID > %d AND post_type='attachment' AND post_status='inherit' AND post_mime_type LIKE %s ORDER BY ID LIMIT %d", $run['cursor'], 'image/%', self::SIZE ) );
		if ( '' !== $wpdb->last_error ) {
			$run['paused'] = true;
			return;
		}
		$rows = array();
		foreach ( $ids as $id ) {
			$id            = (int) $id;
			$run['cursor'] = $id;
			if ( ! user_can( $run['user'], 'edit_post', $id ) ) {
				continue;
			}
			foreach ( $run['fields'] as $field ) {
				$before = self::read( $id, $field );
				$after  = self::propose( $before, $run['find'], $run['replacement'] );
				if ( null !== $after && $before !== $after ) {
					$rows[] = array(
						'id'     => $id,
						'field'  => $field,
						'before' => $before,
						'after'  => $after,
						'status' => 'pending',
					);
				}
			}
		}
		if ( $rows ) {
			++$run['pages'];
			$run['matches'] += count( $rows );
			$key             = self::chunk( $token, $run['pages'] );
			if ( ! update_option( $key, $rows, false ) && get_option( $key ) !== $rows ) {
				$run['phase'] = 'error';
				return;
			}
		}
		if ( count( $ids ) < self::SIZE ) {
			$run['phase'] = 'preview';
		}
	}

	/**
	 * Journal key for one preview or undo page.
	 *
	 * @param string $token UUID.
	 * @param int    $page Page number.
	 */
	public static function chunk( string $token, int $page ): string {
		return 'mrqseo_images_chunk_' . $token . '_' . $page;
	}

	/**
	 * Recheck permissions and compare each field before applying or undoing.
	 *
	 * @param array  $run Progress.
	 * @param string $token UUID.
	 */
	private static function write( array &$run, string $token ): void {
		$key  = self::chunk( $token, $run['cursor'] + 1 );
		$rows = get_option( $key );
		if ( ! $rows ) {
			$run['phase'] = 'error';
			return;
		}
		$undo = 'undo' === $run['phase'];
		foreach ( $rows as $index => $row ) {
			if ( ! in_array( $row['status'], array( $undo ? 'applied' : 'pending', 'writing' ), true ) ) {
				continue;
			}
			$id       = $row['id'];
			$field    = $row['field'];
			$expected = $row[ $undo ? 'after' : 'before' ];
			$value    = $row[ $undo ? 'before' : 'after' ];
			$status   = $undo ? 'retained' : 'skipped';
			if ( 'writing' === $row['status'] && self::read( $id, $field ) === $value ) {
				// A match alone cannot prove this worker wrote it.
				$status = $undo ? 'undone' : 'skipped';
			} elseif ( 'attachment' === get_post_type( $id ) && ( 'alt' !== $field || metadata_exists( 'post', $id, Templates::ALT ) ) && 'inherit' === get_post_field( 'post_status', $id, 'raw' ) && wp_attachment_is_image( $id ) && user_can( $run['user'], 'edit_post', $id ) && self::read( $id, $field ) === $expected ) {
				if ( 'writing' !== $row['status'] ) {
					$rows[ $index ]['status'] = 'writing';
					if ( ! update_option( $key, $rows, false ) ) {
						$run['paused'] = true;
						return;
					}
				}
				if ( self::commit_field( $id, $field, $expected, $value ) ) {
					$status = $undo ? 'undone' : 'applied';
				}
			}
			$rows[ $index ]['status'] = $status;
			if ( ! update_option( $key, $rows, false ) ) {
				$run['paused'] = true;
				return;
			}
		}
		++$run['cursor'];
		if ( $run['cursor'] === $run['pages'] ) {
			$run['phase'] = $undo ? 'undone' : 'done';
		}
	}
	/**
	 * Compare again after journaling, under a row lock. SQLite already holds
	 * the batch write transaction. Keep WordPress save hooks and cache handling.
	 *
	 * @param int    $id Attachment.
	 * @param string $field Image field.
	 * @param string $expected Reviewed value.
	 * @param string $value Requested value.
	 */
	private static function commit_field( int $id, string $field, string $expected, string $value ): bool {
		global $wpdb;
		$sqlite = defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Lock the current attachment and its alt text before the final comparison.
		if ( ! $sqlite && false === $wpdb->query( 'START TRANSACTION' ) ) {
			return false;
		}
		$commit = false;
		try {
			if ( ! $sqlite ) {
				if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID = %d FOR UPDATE", $id ) ) ) {
					return false;
				}
				if ( 'alt' === $field && 1 !== $wpdb->query( $wpdb->prepare( "SELECT meta_id FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s FOR UPDATE", $id, Templates::ALT ) ) ) {
					return false;
				}
			}
			wp_cache_delete( $id, 'posts' );
			wp_cache_delete( $id, 'post_meta' );
			if ( 'inherit' !== get_post_field( 'post_status', $id, 'raw' ) || 'attachment' !== get_post_type( $id ) || self::read( $id, $field ) !== $expected ) {
				return false;
			}
			if ( 'alt' === $field ) {
				if ( 1 !== count( get_post_meta( $id, Templates::ALT, false ) ) || ! update_post_meta( $id, Templates::ALT, wp_slash( $value ), $expected ) ) {
					return false;
				}
			} else {
				$column = 'title' === $field ? 'post_title' : 'post_excerpt';
				$saved  = wp_update_post(
					wp_slash(
						array(
							'ID'    => $id,
							$column => $value,
						)
					),
					true
				);
				if ( is_wp_error( $saved ) || ! $saved ) {
					return false;
				}
			}
			$commit = $sqlite || false !== $wpdb->query( 'COMMIT' );
			return $commit && self::read( $id, $field ) === $value;
		} finally {
			if ( ! $sqlite && ! $commit ) {
				$wpdb->query( 'ROLLBACK' );
			}
			wp_cache_delete( $id, 'posts' );
			wp_cache_delete( $id, 'post_meta' );
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery
	}
}
