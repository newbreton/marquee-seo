<?php
/**
 * Markdown delivery settings.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Markdown;

use FlagshipSEO\Settings;

/** Normalize the optional content negotiation switch. */
final class Options {

	/** Accept-header support is off by default. */
	public const DEFAULT_ACCEPT = false;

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
	 * @return array{accept: bool} Settings.
	 */
	public static function settings( mixed $raw ): array {
		$raw = is_array( $raw ) ? $raw : array();
		return array( 'accept' => self::flag( $raw['accept'] ?? null ) );
	}

	/**
	 * Read the current site settings.
	 *
	 * @return array{accept: bool} Settings.
	 */
	public static function current(): array {
		return Settings::site()->get()['markdown'] ?? self::settings( null );
	}

	/** Whether the Markdown module is enabled. */
	public static function enabled(): bool {
		return ! empty( Settings::site()->get()['modules']['markdown'] );
	}
}
