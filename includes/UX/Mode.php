<?php
/**
 * Flagship SEO admin framework.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

/** Preferences are per site and per editor. */
final class Mode {
	/** Site-scoped user metadata key. */
	public static function key(): string {
		global $wpdb;
		return $wpdb->prefix . 'mrqseo_mode';
	}

	/** Simple is the default even for an invalid stored value. */
	public static function advanced(): bool {
		return 'advanced' === get_user_meta( get_current_user_id(), self::key(), true );
	}

	/** Let editors choose a view without giving them site settings access. */
	public static function profile(): void {
		if ( ! current_user_can( 'edit_user', get_current_user_id() ) ) {
			return;
		}
		echo '<div class="mrqseo-ux" id="mrqseo-view"><h2>' . esc_html( Copy::text( 'editor.mode' ) ) . '</h2>';
		wp_nonce_field( 'mrqseo_profile', 'mrqseo_profile_nonce', false );
		Field::render(
			'ui.mode',
			'select',
			array(
				'name'    => 'mrqseo_view',
				'value'   => self::advanced() ? 'advanced' : 'simple',
				'choices' => array(
					'simple'   => Copy::text( 'ui.simple' ),
					'advanced' => Copy::text( 'ui.advanced' ),
				),
			)
		);
		echo '</div>';
	}

	/**
	 * Store only the current account's preference on profile submission.
	 *
	 * @param int $user_id Edited account.
	 */
	public static function save_profile( int $user_id ): void {
		if ( get_current_user_id() !== $user_id || ! current_user_can( 'edit_user', $user_id ) || ! isset( $_POST['mrqseo_profile_nonce'], $_POST['mrqseo_view'] ) || ! is_string( $_POST['mrqseo_view'] ) || ! is_string( $_POST['mrqseo_profile_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mrqseo_profile_nonce'] ) ), 'mrqseo_profile' ) ) {
			return;
		}
		$mode = sanitize_key( wp_unslash( $_POST['mrqseo_view'] ) );
		if ( in_array( $mode, array( 'simple', 'advanced' ), true ) ) {
			update_user_meta( $user_id, self::key(), $mode );
		}
	}

	/** Save a preference without changing any site setting. */
	public static function save(): void {
		check_admin_referer( 'mrqseo_mode' );
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			wp_die( esc_html( Copy::text( 'ui.denied' ) ) );
		}
		$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : '';
		if ( in_array( $mode, array( 'simple', 'advanced' ), true ) ) {
			update_user_meta( get_current_user_id(), self::key(), $mode );
		}
		$referer = wp_get_referer();
		wp_safe_redirect( $referer ? $referer : Navigation::url() );
		exit;
	}
}
