<?php
/**
 * Per-post migration planner.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Migration;

use FlagshipSEO\Editor\Focus;
use FlagshipSEO\Meta\Fields;
use FlagshipSEO\Social\Options;
use WP_Post;

/** Plans per-post meta migration from another plugin's data. */
final class Planner {

	/**
	 * Build a migration plan for a single post.
	 *
	 * @param string      $source_id Source identifier.
	 * @param int         $post_id   Post ID.
	 * @param bool        $replace   Whether to replace existing non-empty values.
	 * @param object|null $row       Optional raw row from the source table.
	 * @return array Plan with writes, fields, items, and flags.
	 */
	public static function plan( string $source_id, int $post_id, bool $replace, ?object $row = null ): array {
		$post = get_post( $post_id );

		if ( ! $post instanceof WP_Post ) {
			return array(
				'writes' => array(),
				'fields' => array(),
				'items'  => array(),
				'flags'  => array(),
			);
		}

		$raw  = Sources::raw( $source_id, $post_id, $row );
		$defs = Sources::fields( $source_id );

		$writes = array();
		$fields = array();
		$items  = array();
		$flags  = array();

		$social_loaded  = false;
		$current_social = array();
		$merged_social  = array();
		$social_changed = false;

		foreach ( $raw as $field => $field_data ) {
			if ( ! isset( $defs[ $field ] ) ) {
				continue;
			}

			$raw_display = is_scalar( $field_data['value'] ) ? (string) $field_data['value'] : '';

			if ( in_array( $field, array( 'title', 'description' ), true ) ) {
				$conv = Mapper::tokens( $source_id, $raw_display );

				if ( ! empty( $conv['flagged'] ) ) {
					self::flag( $fields, $items, $flags, $field, $raw_display, $conv['value'], 'migration.reason-token', implode( ', ', $conv['flagged'] ) );
					continue;
				}

				$new = Fields::text( Mapper::expand( $conv['value'], $post_id ) );

				if ( '' === $new ) {
					self::flag( $fields, $items, $flags, $field, $raw_display, '', 'migration.reason-value', '' );
					continue;
				}

				$key      = '_mrqseo_' . $field;
				$existing = (string) get_post_meta( $post_id, $key, true );
				$outcome  = self::decide( $existing, $new, $replace );

				if ( 'import' === $outcome || 'replace' === $outcome ) {
					$writes[ $key ] = $new;
				}

				$fields[ $field ] = $outcome;
				$items[]          = self::item( $field, $raw_display, $new, $outcome );
				continue;
			}

			if ( 'canonical' === $field ) {
				$new = Fields::url( $raw_display );

				if ( '' === $new ) {
					self::flag( $fields, $items, $flags, $field, $raw_display, '', 'migration.reason-canonical', '' );
					continue;
				}

				$key      = '_mrqseo_canonical';
				$existing = (string) get_post_meta( $post_id, $key, true );
				$outcome  = self::decide( $existing, $new, $replace );

				if ( 'import' === $outcome || 'replace' === $outcome ) {
					$writes[ $key ] = $new;
				}

				$fields[ $field ] = $outcome;
				$items[]          = self::item( $field, $raw_display, $new, $outcome );
				continue;
			}

			if ( in_array( $field, array( 'noindex', 'nofollow' ), true ) ) {
				if ( true !== Mapper::flag( $defs[ $field ], $field_data['value'] ) ) {
					continue;
				}

				$key      = '_mrqseo_' . $field;
				$existing = (string) get_post_meta( $post_id, $key, true );
				$is_set   = in_array( strtolower( trim( $existing ) ), array( '1', 'true', 'on', 'yes' ), true );

				if ( $is_set ) {
					$fields[ $field ] = 'same';
					$items[]          = self::item( $field, $raw_display, '1', 'same' );
				} else {
					$writes[ $key ]   = '1';
					$fields[ $field ] = 'import';
					$items[]          = self::item( $field, $raw_display, '1', 'import' );
				}
				continue;
			}

			if ( in_array( $field, array( 'social_title', 'social_description', 'social_image' ), true ) ) {
				if ( ! $social_loaded ) {
					$current_social = Options::overrides( $post_id );
					$merged_social  = $current_social;
					$social_loaded  = true;
				}

				if ( 'social_image' === $field ) {
					$id = Mapper::image( $field_data['value'] );

					if ( null === $id ) {
						self::flag( $fields, $items, $flags, $field, $raw_display, '', 'migration.reason-image', '' );
						continue;
					}

					$existing_id = (int) $current_social['image'];

					if ( $existing_id === $id ) {
						$outcome = 'same';
					} elseif ( $existing_id > 0 && ! $replace ) {
						$outcome = 'kept';
					} else {
						$outcome = $existing_id > 0 ? 'replace' : 'import';
					}

					if ( 'import' === $outcome || 'replace' === $outcome ) {
						$merged_social['image'] = $id;
						$social_changed         = true;
					}

					$fields[ $field ] = $outcome;
					$items[]          = self::item( $field, $raw_display, (string) $id, $outcome );
					continue;
				}

				$sub  = 'social_title' === $field ? 'title' : 'description';
				$conv = Mapper::tokens( $source_id, $raw_display );

				if ( ! empty( $conv['flagged'] ) ) {
					self::flag( $fields, $items, $flags, $field, $raw_display, $conv['value'], 'migration.reason-token', implode( ', ', $conv['flagged'] ) );
					continue;
				}

				$new = Fields::text( Mapper::expand( $conv['value'], $post_id ) );

				if ( '' === $new ) {
					self::flag( $fields, $items, $flags, $field, $raw_display, '', 'migration.reason-value', '' );
					continue;
				}

				$existing = (string) $current_social[ $sub ];
				$outcome  = self::decide( $existing, $new, $replace );

				if ( 'import' === $outcome || 'replace' === $outcome ) {
					$merged_social[ $sub ] = $new;
					$social_changed        = true;
				}

				$fields[ $field ] = $outcome;
				$items[]          = self::item( $field, $raw_display, $new, $outcome );
				continue;
			}

			if ( 'keyphrase' === $field ) {
				$selection = Mapper::keyphrases( $source_id, $field_data['value'], $field_data['extra'] ?? null );

				if ( empty( $selection['phrases'] ) ) {
					self::flag( $fields, $items, $flags, $field, $raw_display, '', 'migration.reason-value', '' );
					continue;
				}

				$existing    = Focus::get( $post );
				$new_display = implode( ', ', $selection['phrases'] );

				if ( $existing['phrases'] === $selection['phrases'] && $existing['primary'] === $selection['primary'] ) {
					$outcome = 'same';
				} elseif ( ! empty( $existing['phrases'] ) && ! $replace ) {
					$outcome = 'kept';
				} elseif ( ! empty( $existing['phrases'] ) ) {
					$outcome = 'replace';
				} else {
					$outcome = 'import';
				}

				if ( 'import' === $outcome || 'replace' === $outcome ) {
					$writes[ Focus::KEYPHRASES ] = $selection;
				}

				$fields[ $field ] = $outcome;
				$items[]          = self::item( $field, $raw_display, $new_display, $outcome );
			}
		}

		if ( $social_changed ) {
			$writes[ Options::META ] = $merged_social;
		}

		return array(
			'writes' => $writes,
			'fields' => $fields,
			'items'  => $items,
			'flags'  => $flags,
		);
	}

	/**
	 * Build a dry-run row.
	 *
	 * @param string $field    Field name.
	 * @param string $old      Source display value.
	 * @param string $proposed Proposed display value.
	 * @param string $outcome  Outcome key.
	 */
	private static function item( string $field, string $old, string $proposed, string $outcome ): array {
		return array(
			'field'   => $field,
			'old'     => $old,
			'new'     => $proposed,
			'outcome' => $outcome,
			'reason'  => '',
			'detail'  => '',
		);
	}

	/**
	 * Record a flagged value in the plan.
	 *
	 * @param array  $fields   Field outcomes.
	 * @param array  $items    Dry-run rows.
	 * @param array  $flags    Flag summary.
	 * @param string $field    Field name.
	 * @param string $old      Source display value.
	 * @param string $proposed Proposed display value.
	 * @param string $reason   Reason copy key.
	 * @param string $detail   Reason detail.
	 */
	private static function flag( array &$fields, array &$items, array &$flags, string $field, string $old, string $proposed, string $reason, string $detail ): void {
		$fields[ $field ] = 'flagged';
		$items[]          = array(
			'field'   => $field,
			'old'     => $old,
			'new'     => $proposed,
			'outcome' => 'flagged',
			'reason'  => $reason,
			'detail'  => $detail,
		);
		$flags[]          = array(
			'field'  => $field,
			'reason' => $reason,
			'detail' => $detail,
		);
	}

	/**
	 * Decide outcome for a single text-ish value.
	 *
	 * @param string $old_existing Current stored value.
	 * @param string $proposed     Proposed new value.
	 * @param bool   $replace      Whether to replace existing values.
	 * @return string Outcome string.
	 */
	private static function decide( string $old_existing, string $proposed, bool $replace ): string {
		if ( '' !== trim( $old_existing ) ) {
			if ( trim( $old_existing ) === trim( $proposed ) ) {
				return 'same';
			}

			return ! $replace ? 'kept' : 'replace';
		}

		return 'import';
	}
}
