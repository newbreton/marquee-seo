<?php
/**
 * AI tools settings tab.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Ai;

use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Mode;

/** Render the three presets, advanced bot choices, preview and guide switch. */
final class Controls {

	/**
	 * Render the AI tools settings form.
	 *
	 * @param array $options Saved options.
	 * @param bool  $enabled Module state.
	 */
	public static function render( array $options, bool $enabled ): void {
		Field::intro( 'ai-discovery', $enabled );
		if ( Robots::physical() ) {
			echo '<p role="alert">' . esc_html( Copy::text( 'ai-discovery.physical' ) ) . '</p>';
		}
		echo '<form class="mrqseo-options" method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
		settings_fields( Settings::OPTION );
		Field::render(
			'ai-discovery.preset',
			'radio',
			array(
				'id'      => 'mrqseo-ai-preset',
				'name'    => Settings::OPTION . '[ai-discovery][preset]',
				'value'   => $options['preset'] ?? Options::DEFAULT_PRESET,
				'choices' => array(
					'search' => Copy::text( 'ai-discovery.choice-search' ),
					'allow'  => Copy::text( 'ai-discovery.choice-allow' ),
					'block'  => Copy::text( 'ai-discovery.choice-block' ),
				),
			)
		);
		if ( Mode::advanced() ) {
			echo '<h2>' . esc_html( Copy::text( 'ai-discovery.bots-title' ) ) . '</h2><p>' . esc_html( Copy::text( 'ai-discovery.bots-intro' ) ) . '</p>';
			foreach ( Options::bots() as $id => $bot ) {
				Field::render(
					'ai-discovery.bot-' . $id,
					'checkbox',
					array(
						'id'    => 'mrqseo-ai-bot-' . $id,
						'name'  => Settings::OPTION . '[ai-discovery][bots][' . $id . ']',
						'value' => ! empty( $options['bots'][ $id ] ),
					)
				);
			}
			Field::render(
				'ai-discovery.llms',
				'checkbox',
				array(
					'id'    => 'mrqseo-ai-llms',
					'name'  => Settings::OPTION . '[ai-discovery][llms]',
					'value' => ! empty( $options['llms'] ),
				)
			);
			echo '<h2>' . esc_html( Copy::text( 'ai-discovery.robots-preview' ) ) . '</h2><p>' . esc_html( Copy::text( 'ai-discovery.robots-preview-note' ) ) . '</p>';
			$base    = Robots::base();
			$public  = $enabled && get_option( 'blog_public' );
			$preview = $public ? Robots::filter( $base ) : $base;
			echo '<pre class="mrqseo-ai-preview" data-mrqseo-robots-preview data-base="' . esc_attr( $base ) . '" data-enabled="' . ( $public ? '1' : '0' ) . '">' . esc_html( $preview ) . '</pre>';
		}
		submit_button( Copy::text( 'ui.save' ) );
		echo '</form>';
	}
}
