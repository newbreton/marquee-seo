<?php
/**
 * What do you publish wizard step. @package FlagshipSEO
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Schema;

use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Wizard as Registry;

/** Ask which content kinds exist and enable matching templates. */
final class Wizard {

	/** Register the step during guided setup. */
	public static function register(): void {
		$settings = Settings::site()->get();
		if ( empty( $settings['modules']['schema'] ) ) {
			return;
		}
		$copy = Copy::get( 'schema.wizard' );
		Registry::register_step(
			'schema-publish',
			65,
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

	/** Current topic choices. */
	public static function detect(): array {
		$options = Options::settings( Settings::site()->get()['schema'] ?? array() );
		return array( 'publish' => $options['publish'] );
	}

	/** Recommended topic choices. */
	public static function recommended(): array {
		return array( 'publish' => Options::topics() );
	}

	/**
	 * Render the checkboxes.
	 *
	 * @param array $values Current answers.
	 */
	public static function render( array $values ): void {
		$publish = isset( $values['publish'] ) && is_array( $values['publish'] ) ? $values['publish'] : Options::topics();
		foreach ( Options::TOPICS as $topic ) {
			Field::render(
				'schema.publish-' . $topic,
				'checkbox',
				array(
					'id'     => 'mrqseo-schema-publish-' . $topic,
					'name'   => 'answers[publish][' . $topic . ']',
					'value'  => ! empty( $publish[ $topic ] ),
					'record' => true,
				)
			);
		}
		echo '<p class="description">' . esc_html( Copy::text( 'schema.wizard-extra' ) ) . '</p>';
	}

	/**
	 * Save topic choices.
	 *
	 * @param array $input Submitted answers.
	 */
	public static function save( array $input ): bool {
		if ( ! isset( $input['publish'] ) ) {
			return true;
		}
		if ( ! is_array( $input['publish'] ) ) {
			return false;
		}
		$current = Settings::site()->get();
		$publish = array();
		foreach ( Options::TOPICS as $topic ) {
			$publish[ $topic ] = Options::flag( $input['publish'][ $topic ] ?? false );
		}
		$schema = Options::settings(
			array(
				'entities' => $current['schema']['entities'] ?? false,
				'publish'  => $publish,
			)
		);
		if ( ( $current['schema'] ?? array() ) === $schema ) {
			return true;
		}
		$current['schema'] = $schema;
		return (bool) update_option( Settings::OPTION, $current );
	}
}
