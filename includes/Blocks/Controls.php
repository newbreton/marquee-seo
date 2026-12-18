<?php
/**
 * Blocks settings tab.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Blocks;

use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;

/** Render the optional extra labels setting and shortcode examples. */
final class Controls {

	/**
	 * Render the blocks settings form and shortcode examples.
	 *
	 * @param array $options Saved blocks group.
	 * @param bool  $enabled Module state.
	 */
	public static function render( array $options, bool $enabled ): void {
		Field::intro( 'blocks', $enabled );
		echo '<form class="mrqseo-options" method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
		settings_fields( Settings::OPTION );
		Field::render(
			'blocks.schema',
			'checkbox',
			array(
				'id'    => 'mrqseo-blocks-schema',
				'name'  => Settings::OPTION . '[blocks][schema]',
				'value' => ! empty( $options['schema'] ),
			)
		);
		submit_button( Copy::text( 'ui.save' ) );
		echo '</form>';
		echo '<h2>' . esc_html( Copy::text( 'blocks.shortcodes-title' ) ) . '</h2>';
		echo '<p>' . esc_html( Copy::text( 'blocks.shortcodes-intro' ) ) . '</p>';
		echo '<p><code>[mrqseo_toc]</code></p><p><code>[mrqseo_nosnippet]&hellip;[/mrqseo_nosnippet]</code></p>';
	}
}
