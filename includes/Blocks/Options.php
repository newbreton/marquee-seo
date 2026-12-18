<?php
/**
 * Block module settings.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Blocks;

/** Normalize the blocks settings group. */
final class Options {

	/** Recommended value: extra labels off. */
	public const DEFAULT_SCHEMA = false;

	/**
	 * Normalize a stored or submitted blocks group.
	 *
	 * @param mixed $raw Saved values.
	 * @return array Normalized values.
	 */
	public static function settings( mixed $raw ): array {
		$raw = is_array( $raw ) ? $raw : array();

		return array(
			'schema' => self::schema( $raw['schema'] ?? null ),
		);
	}

	/**
	 * Accept only explicit truthy values.
	 *
	 * @param mixed $value Submitted schema switch.
	 */
	public static function schema( mixed $value ): bool {
		return in_array( $value, array( true, 1, '1' ), true );
	}
}
