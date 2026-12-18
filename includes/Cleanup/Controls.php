<?php
/**
 * Cleanup settings tab.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Cleanup;

use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Copy;

use FlagshipSEO\Settings;

/** Each checkbox has an explicit off value for partial Settings API saves. */
final class Controls {
	/**
	 * Settings API supplies the nonce and requires manage_options.
	 *
	 * @param array $values Cleanup settings.
	 * @param bool  $enabled Module state.
	 */
	public static function render( array $values, bool $enabled ): void {
		Field::intro( 'cleanup', $enabled );
		\FlagshipSEO\UX\Presets::form( $values, true );
		if ( ! \FlagshipSEO\UX\Mode::advanced() ) {
			return;
		}
		$sections = array(
			'addresses' => array( 'replytocom', 'attachments', 'search', 'patterns' ),
			'extras'    => array( 'generator', 'shortlinks', 'rsd', 'wlw', 'emoji' ),
			'feeds'     => array( 'comment_feeds', 'rss', 'footer' ),
			'links'     => array( 'new_tab', 'nofollow', 'nofollow_domains', 'sponsored', 'sponsored_domains', 'ugc', 'ugc_domains', 'full_page' ),
		);
		echo '<form class="mrqseo-options" method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
		settings_fields( Settings::OPTION );
		foreach ( $sections as $section => $keys ) {
			echo '<h2>' . esc_html( Copy::text( 'cleanup.' . $section ) ) . '</h2>';
			if ( 'links' === $section ) {
				echo '<p>' . esc_html( Copy::text( 'cleanup.domains' ) ) . '</p>';
			}
			foreach ( $keys as $key ) {
				$args = array(
					'name'  => Settings::OPTION . '[cleanup][' . $key . ']',
					'value' => $values[ $key ],
				);
				$type = is_bool( $values[ $key ] ) ? 'checkbox' : 'textarea';
				if ( 'attachments' === $key ) {
					$type            = 'select';
					$args['choices'] = array(
						''       => Copy::text( 'cleanup.keep' ),
						'parent' => Copy::text( 'cleanup.parent' ),
						'file'   => Copy::text( 'cleanup.file' ),
					);
				}
				Field::render( 'cleanup.' . $key, $type, $args );
			}
		}
		submit_button( Copy::text( 'ui.save' ) );
		echo '</form>';
	}
}
