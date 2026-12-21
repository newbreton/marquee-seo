<?php
/**
 * WooCommerce settings tab and dashboard card.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Woo;

use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Mode;
use FlagshipSEO\UX\Navigation;

/** Render the advanced-only switches and one plain status card. */
final class Controls {

	/**
	 * Advanced settings form for the automatic helpers.
	 *
	 * @param array $settings Full plugin settings.
	 */
	public static function page( array $settings ): void {
		if ( ! Options::active() || ! Mode::advanced() ) {
			return;
		}
		Field::intro( 'woocommerce', ! empty( $settings['modules']['woocommerce'] ) );
		echo '<form class="mrqseo-options" method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
		settings_fields( Settings::OPTION );
		foreach ( array_keys( Options::DEFAULTS ) as $key ) {
			Field::render(
				'woocommerce.' . $key,
				'checkbox',
				array(
					'id'    => 'mrqseo-woo-' . $key,
					'name'  => Settings::OPTION . '[woocommerce][' . $key . ']',
					'value' => ! empty( $settings['woocommerce'][ $key ] ),
				)
			);
		}
		submit_button( Copy::text( 'ui.save' ) );
		echo '</form>';
	}

	/**
	 * One dashboard card describing the current WooCommerce helpers.
	 *
	 * @param array $settings Full plugin settings.
	 */
	public static function dashboard( array $settings ): void {
		if ( ! Options::active() ) {
			return;
		}
		echo '<section class="mrqseo-health-card mrqseo-woo-card">';
		echo '<h2>' . esc_html( Copy::text( 'woocommerce.card' ) ) . '</h2>';
		if ( empty( $settings['modules']['woocommerce'] ) ) {
			echo '<p>' . esc_html( Copy::text( 'woocommerce.paused' ) ) . '</p>';
			if ( Mode::advanced() ) {
				echo '<p><a href="' . esc_url( Navigation::url( 'modules' ) ) . '">' . esc_html( Copy::text( 'ui.paused' ) ) . '</a></p>';
			}
		} else {
			echo '<p>' . esc_html( Copy::text( 'woocommerce.card-intro' ) ) . '</p>';
			$enabled = array_filter( Options::settings( $settings['woocommerce'] ?? null ) );
			if ( $enabled ) {
				echo '<ul>';
				foreach ( array_keys( $enabled ) as $key ) {
					echo '<li>' . esc_html( Copy::text( 'woocommerce.' . $key ) ) . '</li>';
				}
				echo '</ul>';
			}
			if ( Mode::advanced() ) {
				echo '<p><a class="button" href="' . esc_url( Navigation::url( 'woocommerce' ) ) . '">' . esc_html( Copy::text( 'ui.review' ) ) . '</a></p>';
			}
		}
		echo '</section>';
	}
}
