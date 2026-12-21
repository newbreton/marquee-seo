<?php
/**
 * Local business locations.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Local;

use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Mode;

/** Shared record fields for setup and the location editor. */
final class Form {
	/** Add the location editor panel. */
	public static function box(): void {
		add_meta_box( 'mrqseo-local', Copy::text( 'local.details' ), array( self::class, 'render' ), Locations::TYPE, 'normal', 'high' );
	}

	/**
	 * Render plain contact questions.
	 *
	 * @param string $group Form group.
	 * @param array  $data Existing record.
	 */
	public static function fields( string $group, array $data ): void {
		$spec = require dirname( __DIR__, 2 ) . '/data/local.php';
		$keys = array_merge( array_keys( $spec['address'] ), array_keys( $spec['contact'] ), array( 'latitude', 'longitude' ) );
		if ( 'answers' === $group ) {
			array_unshift( $keys, 'name' );
		}
		foreach ( $keys as $key ) {
			Field::render(
				'local.' . $key,
				'email' === $key ? 'email' : 'text',
				array(
					'name'   => $group . '[' . $key . ']',
					'value'  => $data[ $key ] ?? '',
					'record' => true,
				)
			);
		}
	}

	/**
	 * Include blank rows so additional dates require no script.
	 *
	 * @param \WP_Post $post Location.
	 */
	public static function render( \WP_Post $post ): void {
		global $wp_locale;
		$data = Locations::details( $post->ID );
		wp_nonce_field( 'mrqseo_local_' . $post->ID, 'mrqseo_local_nonce' );
		if ( get_option( 'mrqseo_local_started' ) && ! \FlagshipSEO\Settings::site()->get()['modules']['local'] ) {
			echo '<p>' . esc_html( Copy::text( 'local.paused' ) ) . '</p>';
		}
		echo '<p>' . esc_html( Copy::text( 'local.intro' ) . ' ' . Copy::text( 'local.display' ) ) . '</p>';
		self::fields( 'mrqseo_local', $data );
		echo '<h3>' . esc_html( Copy::text( 'local.hours' ) ) . '</h3><p>' . esc_html( Copy::text( 'local.guide' ) ) . '</p>';
		for ( $day = 0; $day < 7; ++$day ) {
			self::row( 'weekly', $day, $wp_locale->get_weekday( ( $day + 1 ) % 7 ), $data['weekly'][ $day ] ?? array() );
		}
		echo '<h3>' . esc_html( Copy::text( 'local.special' ) ) . '</h3><p>' . esc_html( Copy::text( 'local.override' ) ) . '</p>';
		$i = 0;
		foreach ( $data['special'] ?? array() as $date => $row ) {
			self::row( 'special', $i++, (string) $date, $row );
		}
		for ( $extra = 0; $extra < 3; ++$extra ) {
			self::row( 'special', $i++, '', array() );
		}
		echo '<input type="hidden" name="mrqseo_local[complete]" value="1">';
	}

	/**
	 * One weekday or dated exception.
	 *
	 * @param string $group Schedule.
	 * @param int    $index Row number.
	 * @param string $label Day or date.
	 * @param array  $row Existing hours.
	 */
	private static function row( string $group, int $index, string $label, array $row ): void {
		$name = 'mrqseo_local[' . $group . '][' . $index . ']';
		echo '<fieldset><legend><strong>' . esc_html( 'weekly' === $group ? $label : Copy::text( 'local.date' ) . ' ' . ( $index + 1 ) ) . '</strong></legend>';
		if ( 'special' === $group ) {
			echo '<label>' . esc_html( Copy::text( 'local.date' ) ) . ' <input type="date" name="' . esc_attr( $name . '[date]' ) . '" value="' . esc_attr( $label ) . '"></label> ';
		}
		foreach ( array( 'opens', 'closes' ) as $key ) {
			echo '<label>' . esc_html( Copy::text( 'local.' . $key ) ) . ' <input type="time" name="' . esc_attr( $name . '[' . $key . ']' ) . '" value="' . esc_attr( $row[ $key ] ?? '' ) . '"></label> ';
		}
		echo '<label><input type="checkbox" name="' . esc_attr( $name . '[closed]' ) . '" value="1" ' . checked( ! empty( $row['closed'] ), true, false ) . '> ' . esc_html( Copy::text( 'local.closed' ) ) . '</label></fieldset>';
	}

	/**
	 * Validate the public fields, preserving hidden coordinates in Simple mode.
	 *
	 * @param array $input Submitted details.
	 * @param array $old Saved details.
	 */
	public static function clean( array $input, array $old = array() ): array {
		$spec = require dirname( __DIR__, 2 ) . '/data/local.php';
		$data = array();
		foreach ( $spec['contact'] + $spec['address'] as $key => $property ) {
			$value = $input[ $key ] ?? '';
			if ( is_string( $value ) && '' !== trim( $value ) ) {
				$data[ $key ] = 'email' === $key ? sanitize_email( $value ) : sanitize_text_field( $value );
			}
		}
		if ( ! Mode::advanced() ) {
			$data += array_intersect_key( $old, array_flip( array( 'latitude', 'longitude' ) ) );
		} else {
			foreach ( array(
				'latitude'  => 90,
				'longitude' => 180,
			) as $key => $limit ) {
				$value = $input[ $key ] ?? '';
				if ( is_string( $value ) && preg_match( '/^-?\d+(?:\.\d+)?$/D', $value ) && abs( (float) $value ) <= $limit ) {
					$data[ $key ] = $value;
				}
			}
		}
		$data['weekly']  = Schedule::clean( $input['weekly'] ?? array() );
		$data['special'] = Schedule::clean( $input['special'] ?? array(), true );
		return $data;
	}

	/**
	 * Save only complete administrator submissions for this record.
	 *
	 * @param int      $id Location ID.
	 * @param \WP_Post $post Location.
	 */
	public static function save( int $id, \WP_Post $post ): void {
		if ( Locations::TYPE !== $post->post_type || ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
			return;
		}
		if ( ! isset( $_POST['mrqseo_local_nonce'] ) || ! is_string( $_POST['mrqseo_local_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mrqseo_local_nonce'] ) ), 'mrqseo_local_' . $id ) || ! isset( $_POST['mrqseo_local']['complete'] ) || ! is_array( $_POST['mrqseo_local'] ) || '1' !== sanitize_text_field( wp_unslash( $_POST['mrqseo_local']['complete'] ) ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean validates the nested schedule and contact fields.
		$data = self::clean( wp_unslash( $_POST['mrqseo_local'] ), Locations::details( $id ) );
		update_post_meta( $id, Locations::META, wp_slash( $data ) );
	}
}
