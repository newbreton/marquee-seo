<?php
/**
 * Local business locations.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Local;

use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Wizard;

/** Guided first publication. */
final class Setup {
	/** Keep automatic setup from publishing an address. */
	public static function register(): void {
		Wizard::register_step(
			'local',
			66,
			Copy::text( 'local.wizard' ),
			Copy::text( 'local.intro' ),
			Copy::text( 'local.action' ),
			array( self::class, 'render' ),
			array( self::class, 'save' ),
			static fn() => array( 'exists' => (bool) Locations::published() ),
			static fn() => array( 'visits' => '0' ),
			true,
			Copy::text( 'local.why' ),
			false
		);
	}

	/**
	 * Leave existing locations to the dedicated editor.
	 *
	 * @param array $values Detected state.
	 */
	public static function render( array $values ): void {
		if ( ! empty( $values['exists'] ) ) {
			echo '<p>' . esc_html( Copy::text( 'local.existing' ) ) . '</p>';
			return;
		}
		Field::render(
			'local.visits',
			'checkbox',
			array(
				'name'   => 'answers[visits]',
				'record' => true,
			)
		);
		Form::fields( 'answers', array( 'name' => get_bloginfo( 'name' ) ) );
	}

	/**
	 * The wizard verifies the request nonce before dispatch.
	 *
	 * @param array $input Flat wizard answers.
	 */
	public static function save( array $input ): bool {
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			return false;
		}
		if ( '1' !== ( $input['visits'] ?? '' ) || Locations::published() ) {
			return true;
		}
		$name = is_string( $input['name'] ?? null ) ? sanitize_text_field( $input['name'] ) : '';
		if ( '' === $name ) {
			return false;
		}
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'   => Locations::TYPE,
					'post_status' => 'publish',
					'post_title'  => $name,
					'meta_input'  => array( Locations::META => Form::clean( $input ) ),
				)
			),
			true
		);
		return ! is_wp_error( $id ) && $id > 0;
	}
}
