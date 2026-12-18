<?php
/**
 * Migration wizard step registration.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Migration;

use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Navigation;
use FlagshipSEO\UX\Wizard as Registry;

/** Adds a wizard question only when another SEO plugin is active. */
final class Wizard {

	/** Register the migration wizard step when a source plugin is detected. */
	public static function register(): void {
		$settings = Settings::site()->get();

		if ( empty( $settings['modules']['migration'] ) ) {
			return;
		}

		$active = Sources::active();

		if ( empty( $active ) ) {
			return;
		}

		$labels = array();

		foreach ( $active as $def ) {
			$labels[] = (string) ( $def['label'] ?? '' );
		}

		$copy = Copy::get( 'migration.wizard' );

		Registry::register_step(
			'migration',
			110,
			sprintf( (string) $copy['label'], implode( ', ', $labels ) ),
			(string) $copy['help'],
			(string) $copy['example'],
			array( self::class, 'render' ),
			array( self::class, 'save' ),
			array( self::class, 'detect' ),
			array( self::class, 'recommended' ),
			true,
			(string) $copy['why'],
			true
		);
	}

	/**
	 * Detect active sources and the default choice.
	 *
	 * @return array<string, mixed> Detection payload.
	 */
	public static function detect(): array {
		return array(
			'sources' => array_keys( Sources::active() ),
			'choice'  => 'import',
		);
	}

	/**
	 * Provide the recommended answer.
	 *
	 * @return array<string, string> Recommended answers keyed by field name.
	 */
	public static function recommended(): array {
		return array( 'choice' => 'import' );
	}

	/**
	 * Render the wizard step UI.
	 *
	 * @param array<string, mixed> $values Current answer values.
	 */
	public static function render( array $values ): void {
		$active = Sources::active();
		foreach ( $active as $id => $definition ) {
			$url = add_query_arg(
				array(
					'source' => $id,
					'step'   => 'preview',
				),
				Navigation::url( 'migration', 'tools' )
			);
			echo '<p><a href="' . esc_url( $url ) . '">' . esc_html( $definition['label'] . ' - ' . Copy::text( 'migration.preview' ) ) . '</a></p>';
		}
		if ( count( $active ) > 1 ) {
			echo '<input type="hidden" name="answers[choice]" value="wait" />';
			return;
		}
		Field::register(
			'migration.choice',
			array(
				'recommended' => 'import',
				'level'       => 'basic',
			)
		);

		Field::render(
			'migration.choice',
			'select',
			array(
				'name'    => 'answers[choice]',
				'value'   => isset( $values['choice'] ) ? (string) $values['choice'] : 'import',
				'record'  => true,
				'choices' => array(
					'import' => Copy::text( 'migration.choice-import' ),
					'wait'   => Copy::text( 'migration.choice-wait' ),
				),
			)
		);
	}

	/**
	 * Save the wizard step answers.
	 *
	 * @param array<string, mixed> $input Submitted answer values.
	 * @return bool True when saved successfully or no action needed.
	 */
	public static function save( array $input ): bool {
		$choice = isset( $input['choice'] ) && is_string( $input['choice'] ) ? $input['choice'] : '';

		if ( ! in_array( $choice, array( 'import', 'wait' ), true ) ) {
			return false;
		}

		if ( 'wait' === $choice ) {
			return true;
		}

		$active = Sources::active();

		if ( 1 !== count( $active ) ) {
			return true;
		}

		$source = (string) array_key_first( $active );

		return false !== Importer::start( $source, false );
	}
}
