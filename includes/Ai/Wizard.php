<?php
/**
 * AI tools wizard step.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Ai;

use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Wizard as Registry;

/** Ask the three-preset question during setup. */
final class Wizard {

	/** Register the step when the module is enabled. */
	public static function register(): void {
		$settings = Settings::site()->get();
		if ( empty( $settings['modules']['ai-discovery'] ) ) {
			return;
		}
		$copy = Copy::get( 'ai-discovery.wizard' );
		Registry::register_step(
			'ai-discovery',
			95,
			(string) $copy['label'],
			(string) $copy['help'],
			(string) $copy['example'],
			array( self::class, 'render' ),
			array( self::class, 'save' ),
			array( self::class, 'detect' ),
			array( self::class, 'recommended' ),
			true,
			(string) $copy['why'],
			false
		);
	}

	/** Current preset for the step. */
	public static function detect(): array {
		$options = Settings::site()->get()['ai-discovery'] ?? Options::settings( null );
		return array( 'preset' => $options['preset'] ?? Options::DEFAULT_PRESET );
	}

	/** Recommended preset. */
	public static function recommended(): array {
		return array( 'preset' => Options::DEFAULT_PRESET );
	}

	/**
	 * Draw the step controls.
	 *
	 * @param array $values Current answers.
	 */
	public static function render( array $values ): void {
		Field::render(
			'ai-discovery.preset',
			'radio',
			array(
				'id'      => 'mrqseo-wizard-ai-preset',
				'name'    => 'answers[preset]',
				'value'   => isset( $values['preset'] ) ? Options::preset( (string) $values['preset'] ) : Options::DEFAULT_PRESET,
				'record'  => true,
				'choices' => array(
					'search' => Copy::text( 'ai-discovery.choice-search' ),
					'allow'  => Copy::text( 'ai-discovery.choice-allow' ),
					'block'  => Copy::text( 'ai-discovery.choice-block' ),
				),
			)
		);
	}

	/**
	 * Apply a different preset or keep the current custom choices.
	 *
	 * @param array $input Submitted answers.
	 */
	public static function save( array $input ): bool {
		if ( ! $input ) {
			return true;
		}
		$value = isset( $input['preset'] ) && is_string( $input['preset'] ) ? $input['preset'] : '';
		if ( ! in_array( $value, Options::PRESETS, true ) ) {
			return false;
		}
		$current = Settings::site()->get();
		$ai      = Options::merge( $current['ai-discovery'], array( 'preset' => $value ) );
		if ( ( $current['ai-discovery'] ?? array() ) === $ai ) {
			return true;
		}
		$current['ai-discovery'] = $ai;
		return (bool) update_option( Settings::OPTION, $current );
	}
}
