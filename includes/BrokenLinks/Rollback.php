<?php
/**
 * Exact link replacements with per-change and per-batch undo.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\BrokenLinks;

use FlagshipSEO\Redirects\Rules;
use FlagshipSEO\Settings;
use FlagshipSEO\UX\Activity;
use FlagshipSEO\UX\Copy;
use WP_Post;

/** Apply content replacements, record revisions and register undo handlers. */
final class Rollback {

	/**
	 * Replace exact occurrences in text.
	 *
	 * @param string $content     Original text.
	 * @param string $original    Text to find.
	 * @param string $replacement Replacement text.
	 */
	public static function replace( string $content, string $original, string $replacement ): string {
		return str_replace( $original, $replacement, $content );
	}

	/** Register undo handlers with the activity log. */
	public static function register(): void {
		Activity::register_handler( 'broken_replace', array( self::class, 'undo_single' ) );
		Activity::register_handler( 'broken_batch', array( self::class, 'undo_batch' ) );
		Activity::register_handler( 'broken_redirect', array( self::class, 'undo_redirect' ) );
	}

	/**
	 * Apply replacements to editable post content and log every change.
	 *
	 * @param array $changes Rows with post_id, original and replacement.
	 * @return list<array<string, mixed>> Applied change records.
	 */
	public static function apply( array $changes ): array {
		$records = array();
		foreach ( $changes as $change ) {
			$post = get_post( (int) ( $change['post_id'] ?? 0 ) );
			if ( ! $post instanceof WP_Post || ! current_user_can( 'edit_post', $post->ID ) ) {
				continue;
			}
			$original    = trim( (string) ( $change['original'] ?? '' ) );
			$replacement = trim( (string) ( $change['replacement'] ?? '' ) );
			if ( '' === $original || '' === $replacement || $original === $replacement ) {
				continue;
			}
			$content = (string) $post->post_content;
			if ( false === strpos( $content, $original ) ) {
				continue;
			}
			$updated = self::replace( $content, $original, $replacement );
			$before  = hash( 'sha256', $content );
			$after   = hash( 'sha256', $updated );
			$id      = function_exists( 'wp_save_post_revision' ) ? (int) wp_save_post_revision( $post->ID ) : 0;
			wp_update_post(
				wp_slash(
					array(
						'ID'           => $post->ID,
						'post_content' => $updated,
					)
				)
			);
			$current = get_post( $post->ID );
			if ( ! $current instanceof WP_Post || ! hash_equals( $after, hash( 'sha256', (string) $current->post_content ) ) ) {
				continue;
			}
			$record    = array(
				'post_id'     => (int) $post->ID,
				'original'    => $original,
				'replacement' => $replacement,
				'revision_id' => $id,
				'before_hash' => $before,
				'after_hash'  => $after,
			);
			$records[] = $record;
			Activity::log( 'broken-links', Copy::text( 'broken-links.replaced' ), 'broken_replace', $record );
		}
		if ( count( $records ) > 1 ) {
			Activity::log( 'broken-links', sprintf( Copy::text( 'broken-links.replaced-many' ), count( $records ) ), 'broken_batch', array( 'changes' => $records ) );
		}
		return $records;
	}

	/**
	 * Undo one recorded replacement.
	 *
	 * @param array $context Change record.
	 */
	public static function undo_single( array $context ): bool {
		if ( ! self::valid_change( $context ) ) {
			return false;
		}
		$post = get_post( (int) $context['post_id'] );
		if ( ! $post instanceof WP_Post || ! current_user_can( 'edit_post', $post->ID ) ) {
			return false;
		}
		$content = (string) $post->post_content;
		if ( ! hash_equals( (string) $context['after_hash'], hash( 'sha256', $content ) ) ) {
			return false;
		}
		$restored = self::replace( $content, (string) $context['replacement'], (string) $context['original'] );
		if ( ! hash_equals( (string) $context['before_hash'], hash( 'sha256', $restored ) ) ) {
			return false;
		}
		wp_update_post(
			wp_slash(
				array(
					'ID'           => $post->ID,
					'post_content' => $restored,
				)
			)
		);
		$current = get_post( $post->ID );
		return $current instanceof WP_Post && hash_equals( (string) $context['before_hash'], hash( 'sha256', (string) $current->post_content ) );
	}

	/**
	 * Undo every change in a batch only when all are still unchanged.
	 *
	 * @param array $context Batch context with changes list.
	 */
	public static function undo_batch( array $context ): bool {
		$changes = isset( $context['changes'] ) && is_array( $context['changes'] ) ? $context['changes'] : array();
		if ( ! $changes ) {
			return false;
		}
		foreach ( $changes as $change ) {
			if ( ! self::valid_change( $change ) ) {
				return false;
			}
			$post = get_post( (int) $change['post_id'] );
			if ( ! $post instanceof WP_Post || ! current_user_can( 'edit_post', $post->ID ) ) {
				return false;
			}
			$content = (string) $post->post_content;
			if ( ! hash_equals( (string) $change['after_hash'], hash( 'sha256', $content ) ) ) {
				return false;
			}
			$restored = self::replace( $content, (string) $change['replacement'], (string) $change['original'] );
			if ( ! hash_equals( (string) $change['before_hash'], hash( 'sha256', $restored ) ) ) {
				return false;
			}
		}
		foreach ( $changes as $change ) {
			$post = get_post( (int) $change['post_id'] );
			if ( ! $post instanceof WP_Post ) {
				return false;
			}
			wp_update_post(
				wp_slash(
					array(
						'ID'           => $post->ID,
						'post_content' => self::replace( (string) $post->post_content, (string) $change['replacement'], (string) $change['original'] ),
					)
				)
			);
		}
		foreach ( $changes as $change ) {
			$current = get_post( (int) $change['post_id'] );
			if ( ! $current instanceof WP_Post || ! hash_equals( (string) $change['before_hash'], hash( 'sha256', (string) $current->post_content ) ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Undo one forwarding rule change.
	 *
	 * @param array $context Source, before and after rules.
	 */
	public static function undo_redirect( array $context ): bool {
		$source = (string) ( $context['source'] ?? '' );
		$after  = $context['after'] ?? null;
		$before = $context['before'] ?? null;
		if ( '' === $source || ! is_array( $after ) ) {
			return false;
		}
		$raw = get_option( Settings::OPTION );
		if ( ! is_array( $raw ) ) {
			return false;
		}
		$rules = Rules::normalize( $raw['redirects'] ?? array() );
		if ( ! isset( $rules[ $source ] ) || $rules[ $source ] !== $after ) {
			return false;
		}
		if ( is_array( $before ) ) {
			$rules[ $source ] = $before;
		} else {
			unset( $rules[ $source ] );
		}
		$raw['redirects'] = $rules;
		update_option( Settings::OPTION, $raw );
		$check  = get_option( Settings::OPTION );
		$stored = Rules::normalize( is_array( $check ) ? ( $check['redirects'] ?? array() ) : array() );
		return is_array( $before ) ? ( isset( $stored[ $source ] ) && $stored[ $source ] === $before ) : ! isset( $stored[ $source ] );
	}

	/**
	 * Validate a stored change record shape.
	 *
	 * @param mixed $change Candidate record.
	 */
	private static function valid_change( mixed $change ): bool {
		if ( ! is_array( $change ) ) {
			return false;
		}
		$post_id = $change['post_id'] ?? null;
		if ( ! is_int( $post_id ) && ! ctype_digit( (string) $post_id ) ) {
			return false;
		}
		foreach ( array( 'original', 'replacement' ) as $key ) {
			if ( ! isset( $change[ $key ] ) || ! is_string( $change[ $key ] ) || '' === $change[ $key ] ) {
				return false;
			}
		}
		foreach ( array( 'before_hash', 'after_hash' ) as $key ) {
			if ( ! isset( $change[ $key ] ) || ! is_string( $change[ $key ] ) || 1 !== preg_match( '/\A[a-f0-9]{64}\z/', $change[ $key ] ) ) {
				return false;
			}
		}
		return true;
	}
}
