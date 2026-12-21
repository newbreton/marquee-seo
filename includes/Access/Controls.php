<?php
/**
 * Access preset form.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Access;

use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Mode;

/** Show the three presets and per-role choices in Advanced view. */
final class Controls {

	/**
	 * Render the Tools tab for who can change SEO settings.
	 */
	public static function page(): void {
		if ( ! Mode::advanced() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$values = Options::current();
		Field::intro( 'access', true );
		echo '<form class="mrqseo-options" method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
		settings_fields( Settings::OPTION );
		Field::render(
			'access.preset',
			'select',
			array(
				'id'      => 'mrqseo-access-preset',
				'name'    => Settings::OPTION . '[access][preset]',
				'value'   => $values['preset'],
				'choices' => array(
					'admin'   => Copy::text( 'access.preset-admin' ),
					'editors' => Copy::text( 'access.preset-editors' ),
					'custom'  => Copy::text( 'access.preset-custom' ),
				),
			)
		);
		$roles = wp_roles()->roles;
		echo '<div data-access-roles' . ( 'custom' === $values['preset'] ? '' : ' hidden' ) . '><fieldset><legend><strong>' . esc_html( Copy::text( 'access.roles-heading' ) ) . '</strong></legend>';
		foreach ( $roles as $slug => $role ) {
			if ( 'administrator' === $slug ) {
				continue;
			}
			Field::render(
				'access.role',
				'checkbox',
				array(
					'id'      => 'mrqseo-access-role-' . sanitize_key( (string) $slug ),
					'name'    => Settings::OPTION . '[access][roles][' . sanitize_key( (string) $slug ) . ']',
					'value'   => ! empty( $values['roles'][ $slug ] ),
					'subject' => translate_user_role( (string) ( $role['name'] ?? $slug ) ),
				)
			);
		}
		echo '</fieldset><p class="description">' . esc_html( Copy::text( 'access.admin-note' ) ) . '</p></div>';
		submit_button( Copy::text( 'ui.save' ) );
		echo '</form>';
	}
}
