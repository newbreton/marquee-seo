<?php
/**
 * Broken links settings.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\BrokenLinks;

/** Normalize the optional external checking switch. */
final class Options {

	/** External checks are off by default. */
	public const DEFAULT_EXTERNAL = false;

	/**
	 * Accept only explicit truthy values.
	 *
	 * @param mixed $value Submitted switch.
	 */
	public static function flag( mixed $value ): bool {
		return in_array( $value, array( true, 1, '1' ), true );
	}

	/**
	 * Normalize a stored or submitted group.
	 *
	 * @param mixed $raw Saved values.
	 * @return array{external: bool} Settings.
	 */
	public static function settings( mixed $raw ): array {
		$raw = is_array( $raw ) ? $raw : array();
		return array( 'external' => self::flag( $raw['external'] ?? null ) );
	}
}
