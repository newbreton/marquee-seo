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
use FlagshipSEO\UX\Navigation;

/** Render the advanced-only switches and one plain status card. */
final class Controls {

	/**
	 * Advanced settings form for the automatic helpers.
	 *
	 * @param array $settings Full plugin settings.
	 */
	public static function page( array $settings ): void {
		Field::intro( 'woocommerce', ! empty( $settings['modules']['woocommerce'] ) );
		if ( ! Options::active() ) {
			echo '<p>' . esc_html( Copy::text( 'woocommerce.card-off' ) ) . '</p>';
			return;
		}
		$items = array(
			'hide-pages'          => 'woocommerce.hide-pages',
			'sitemap-products'    => 'woocommerce.sitemap-products',
			'product-identifiers' => 'woocommerce.product-identifiers',
		);
		echo '<form class="mrqseo-options" method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
		settings_fields( Settings::OPTION );
		foreach ( $items as $key => $copy ) {
			Field::render(
				$copy,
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
		echo '<section class="mrqseo-woo-card">';
		echo '<h2>' . esc_html( Copy::text( 'woocommerce.card' ) ) . '</h2>';
		if ( ! Options::active() ) {
			echo '<p>' . esc_html( Copy::text( 'woocommerce.card-off' ) ) . '</p></section>';
			return;
		}
		if ( empty( $settings['modules']['woocommerce'] ) ) {
			echo '<p><a href="' . esc_url( Navigation::url( 'modules' ) ) . '">' . esc_html( Copy::text( 'ui.paused' ) ) . '</a></p></section>';
			return;
		}
		echo '<p>' . esc_html( Copy::text( 'woocommerce.card-intro' ) ) . '</p>';
		echo '<p><a class="button" href="' . esc_url( Navigation::url( 'woocommerce' ) ) . '">' . esc_html( Copy::text( 'ui.review' ) ) . '</a></p>';
		echo '<p class="description">' . esc_html( Copy::text( 'woocommerce.card-note' ) ) . '</p></section>';
	}
}
