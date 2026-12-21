<?php
/**
 * Map the site's access choice to one plugin capability.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Access;

use FlagshipSEO\Settings;
use WP_User;

/** Grant the plugin capability dynamically without changing stored roles. */
final class Roles {

	/** Capability that protects plugin screens and actions. */
	public const CAPABILITY = 'mrqseo_manage';

	/** Register capability checks and the Settings API capability filter. */
	public static function register(): void {
		add_filter( 'user_has_cap', array( self::class, 'grant' ), 10, 4 );
		add_filter(
			'option_page_capability_' . Settings::OPTION,
			static fn(): string => self::CAPABILITY
		);
	}

	/**
	 * Allow a role when the site includes it or when it is an administrator.
	 *
	 * @param array   $allcaps All capabilities.
	 * @param array   $caps    Requested capability names.
	 * @param array   $args    Arguments passed to the capability check.
	 * @param WP_User $user    User being checked.
	 * @return array Capability map.
	 */
	public static function grant( array $allcaps, array $caps, array $args, WP_User $user ): array {
		unset( $args );
		if ( ! in_array( self::CAPABILITY, $caps, true ) ) {
			return $allcaps;
		}
		$allowed = ( is_multisite() && is_super_admin( $user->ID ) ) || in_array( 'administrator', (array) $user->roles, true );
		if ( ! $allowed ) {
			$raw     = get_option( Settings::OPTION );
			$access  = is_array( $raw ) && is_array( $raw['access'] ?? null ) ? $raw['access'] : null;
			$roles   = array_keys( array_filter( Options::settings( $access )['roles'] ) );
			$allowed = (bool) array_intersect( (array) $user->roles, $roles );
		}
		$allcaps[ self::CAPABILITY ] = $allowed;
		return $allcaps;
	}

	/**
	 * Whether a user may change plugin settings.
	 *
	 * @param int|null $user_id User ID or current user.
	 */
	public static function can_manage( ?int $user_id = null ): bool {
		$user_id = null === $user_id ? get_current_user_id() : $user_id;
		return $user_id > 0 && user_can( $user_id, self::CAPABILITY );
	}
}
