<?php
/**
 * Access preset settings.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Access;

use FlagshipSEO\Settings;

/** Normalize the three plain presets and per-role choices. */
final class Options {

	/** Supported preset names. */
	public const PRESETS = array( 'admin', 'editors', 'custom' );

	/** Only administrators can change settings by default. */
	public const DEFAULT_PRESET = 'admin';

	/**
	 * Accept only explicit truthy values.
	 *
	 * @param mixed $value Submitted value.
	 */
	public static function flag( mixed $value ): bool {
		return in_array( $value, array( true, 1, '1' ), true );
	}

	/**
	 * Default role map for a preset.
	 *
	 * @param string $preset Preset name.
	 * @return array<string, bool> Role map.
	 */
	public static function default_roles( string $preset ): array {
		return 'editors' === $preset
			? array(
				'administrator' => true,
				'editor'        => true,
			)
			: array( 'administrator' => true );
	}

	/**
	 * Normalize a stored or submitted group.
	 *
	 * @param mixed $raw Saved values.
	 * @return array{preset: string, roles: array<string, bool>} Settings.
	 */
	public static function settings( mixed $raw ): array {
		$raw    = is_array( $raw ) ? $raw : array();
		$preset = is_string( $raw['preset'] ?? null ) && in_array( $raw['preset'], self::PRESETS, true ) ? $raw['preset'] : self::DEFAULT_PRESET;
		if ( 'custom' !== $preset ) {
			return array(
				'preset' => $preset,
				'roles'  => self::default_roles( $preset ),
			);
		}
		$roles = array( 'administrator' => true );
		$input = is_array( $raw['roles'] ?? null ) ? $raw['roles'] : array();
		foreach ( $input as $role => $allowed ) {
			if ( is_string( $role ) && 'administrator' !== $role && preg_match( '/^[a-z0-9_-]{1,64}$/i', $role ) ) {
				$roles[ $role ] = self::flag( $allowed );
			}
		}
		return array(
			'preset' => $preset,
			'roles'  => $roles,
		);
	}

	/**
	 * Read the current site settings.
	 *
	 * @return array{preset: string, roles: array<string, bool>} Settings.
	 */
	public static function current(): array {
		return Settings::site()->get()['access'] ?? self::settings( null );
	}
}
