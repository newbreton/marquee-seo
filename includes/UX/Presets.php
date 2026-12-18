<?php
/**
 * Guided setup and reversible recommendations.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

use FlagshipSEO\Appearance\Rules;

/** Expand shortcuts before normal validation. No separate preset state can drift. */
final class Presets {
	public const CLEAN = array(
		'generator'  => true,
		'shortlinks' => true,
	);

	/** Preview limits, independent of image search permissions. */
	public static function choices(): array {
		$all = Rules::SNIPPETS;
		unset( $all['noimageindex'] );
		return array(
			'all'   => $all,
			'short' => array(
				'max-snippet'       => '100',
				'max-video-preview' => '5',
				'max-image-preview' => 'standard',
			) + $all,
			'none'  => array(
				'nosnippet'         => '1',
				'max-image-preview' => 'none',
				'max-video-preview' => '0',
			) + $all,
		);
	}

	/**
	 * Find a matching preset without rounding custom settings.
	 *
	 * @param array $values Current preview settings.
	 */
	public static function selected( array $values ): string {
		foreach ( self::choices() as $name => $choice ) {
			if ( ! array_diff_assoc( $choice, $values ) ) {
				return $name;
			}
		}
		return 'custom';
	}

	/**
	 * Expand only the selected group. Advanced inputs take precedence.
	 *
	 * @param array $input Submitted fields.
	 * @param array $current Saved settings.
	 */
	public static function apply( array $input, array $current ): array {
		$name  = $input['preview_preset'] ?? '';
		$clean = $input['cleanup_preset'] ?? '';
		unset( $input['preview_preset'], $input['cleanup_preset'] );
		if ( is_string( $name ) && isset( self::choices()[ $name ] ) && ! isset( $input['appearance'] ) ) {
			$input['appearance']['snippets'] = self::choices()[ $name ] + $current['appearance']['snippets'];
		}
		if ( in_array( $clean, array( '1', '0' ), true ) && ! isset( $input['cleanup'] ) ) {
			$input['cleanup'] = array_fill_keys( array_keys( self::CLEAN ), '1' === $clean );
		}
		return $input;
	}

	/**
	 * Render a separate form so preset and individual values cannot conflict.
	 *
	 * @param array $values Saved values.
	 * @param bool  $cleanup Show cleanup instead of preview settings.
	 */
	public static function form( array $values, bool $cleanup = false ): void {
		echo '<form class="mrqseo-options" method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
		echo '<input type="hidden" name="option_page" value="mrqseo_settings"><input type="hidden" name="action" value="update">';
		echo '<input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( \FlagshipSEO\Settings::OPTION . '-options' ) ) . '">';
		wp_referer_field();
		if ( $cleanup ) {
			Field::render(
				'cleanup.recommended',
				'checkbox',
				array(
					'name'  => 'mrqseo_settings[cleanup_preset]',
					'value' => ! array_diff_assoc( self::CLEAN, $values ),
				)
			);
		} else {
			$selected = self::selected( $values );
			$choices  = array();
			foreach ( array_keys( self::choices() ) as $name ) {
				$choices[ $name ] = Copy::text( 'search-appearance.preset-' . $name );
			}
			if ( 'custom' === $selected ) {
				$choices['custom'] = Copy::text( 'search-appearance.preset-custom' );
			}
			Field::render(
				'search-appearance.preset',
				'select',
				array(
					'name'    => 'mrqseo_settings[preview_preset]',
					'value'   => $selected,
					'choices' => $choices,
				)
			);
			foreach ( array_keys( self::choices() ) as $name ) {
				echo '<p><strong>' . esc_html( $choices[ $name ] ) . '</strong> ' . esc_html( Copy::get( 'search-appearance.preset-' . $name )['help'] ) . '</p>';
			}
		}
		submit_button( Copy::text( 'ui.save' ) );
		echo '</form>';
	}
}
