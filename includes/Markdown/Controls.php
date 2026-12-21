<?php
/**
 * Markdown settings tab.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Markdown;

use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;

/** Render the advanced-only content negotiation switch. */
final class Controls {

	/**
	 * Advanced settings form for the optional module.
	 *
	 * @param array $settings Full plugin settings.
	 */
	public static function page( array $settings ): void {
		Field::intro( 'markdown', ! empty( $settings['modules']['markdown'] ) );
		echo '<form class="mrqseo-options" method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
		settings_fields( Settings::OPTION );
		Field::render(
			'markdown.switch',
			'checkbox',
			array(
				'id'    => 'mrqseo-markdown-enabled',
				'name'  => Settings::OPTION . '[modules][markdown]',
				'value' => ! empty( $settings['modules']['markdown'] ),
			)
		);
		Field::render(
			'markdown.accept',
			'checkbox',
			array(
				'id'    => 'mrqseo-markdown-accept',
				'name'  => Settings::OPTION . '[markdown][accept]',
				'value' => ! empty( $settings['markdown']['accept'] ),
			)
		);
		submit_button( Copy::text( 'ui.save' ) );
		echo '</form>';
	}
}
