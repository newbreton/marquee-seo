<?php
/**
 * Page details settings tab. @package FlagshipSEO
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Schema;

use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;

/** Show template names and the advanced reusable entity switch. */
final class Controls {

	/**
	 * Render the advanced Page details tab.
	 *
	 * @param array $options Full plugin settings.
	 */
	public static function render( array $options ): void {
		echo '<h2>' . esc_html( Copy::text( 'schema.templates-page' ) ) . '</h2>';
		echo '<p>' . esc_html( Copy::text( 'schema.templates-intro' ) ) . '</p>';
		echo '<ul class="mrqseo-schema-templates">';
		foreach ( Templates::available() as $template ) {
			echo '<li><strong>' . esc_html( $template['label'] . ': ' ) . '</strong>' . esc_html( $template['desc'] ) . '</li>';
		}
		echo '</ul>';
		echo '<h2>' . esc_html( Copy::text( 'schema.entities-title' ) ) . '</h2>';
		echo '<p>' . esc_html( Copy::text( 'schema.entities-intro' ) ) . '</p>';
		echo '<form class="mrqseo-options" method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
		settings_fields( Settings::OPTION );
		Field::render(
			'schema.entities',
			'checkbox',
			array(
				'id'    => 'mrqseo-schema-entities',
				'name'  => Settings::OPTION . '[schema][entities]',
				'value' => ! empty( $options['schema']['entities'] ),
			)
		);
		submit_button( Copy::text( 'ui.save' ) );
		echo '</form>';
	}
}
