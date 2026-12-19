<?php
/**
 * Schema questions in the existing SEO editor. @package FlagshipSEO
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Schema;

use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Mode;
use WP_Post;

/** Add plain template questions, advanced mapping and custom JSON-LD fields. */
final class Editor {

	/**
	 * Render schema fields for an edited page.
	 *
	 * @param mixed $subject Edited item.
	 */
	public static function render( $subject ): void {
		if ( ! $subject instanceof WP_Post || ! current_user_can( 'edit_post', $subject->ID ) ) {
			return;
		}
		$type = get_post_type_object( $subject->post_type );
		if ( ! $type || empty( $type->public ) ) {
			return;
		}
		$settings  = Settings::site()->get();
		$templates = Templates::available();
		$chosen    = (string) get_post_meta( $subject->ID, Builder::META_TEMPLATE, true );
		if ( ! in_array( $chosen, array( '', 'none' ), true ) && ! isset( $templates[ $chosen ] ) ) {
			$chosen = '';
		}
		$effective = Builder::effective_template( $subject, $settings );
		$own       = Builder::stored_values( $subject );
		$map       = get_post_meta( $subject->ID, Builder::META_MAP, true );
		$map       = is_array( $map ) ? $map : array();
		$custom    = (string) get_post_meta( $subject->ID, Builder::META_CUSTOM, true );
		$invalid   = '1' === (string) get_post_meta( $subject->ID, Builder::META_INVALID, true );
		$default   = '';
		$template  = null;
		if ( '' !== $chosen && 'none' !== $chosen && isset( $templates[ $chosen ] ) ) {
			$default  = $chosen;
			$template = $templates[ $chosen ];
		} elseif ( '' === $chosen && $effective ) {
			$default  = $effective['id'];
			$template = $effective;
		}
		echo '<section class="mrqseo-schema-editor">';
		echo '<h3>' . esc_html( Copy::text( 'schema.editor-title' ) ) . '</h3>';
		echo '<p>' . esc_html( Copy::text( 'schema.editor-intro' ) ) . '</p>';
		echo '<p><label for="mrqseo-schema-template"><strong>' . esc_html( Copy::text( 'schema.template' ) ) . '</strong></label><br>';
		echo '<select id="mrqseo-schema-template" name="mrqseo_editor[schema][template]">';
		echo '<option value="" ' . selected( $chosen, '', false ) . '>' . esc_html( Copy::text( 'schema.tpl-auto' ) ) . '</option>';
		echo '<option value="none" ' . selected( $chosen, 'none', false ) . '>' . esc_html( Copy::text( 'schema.tpl-none' ) ) . '</option>';
		foreach ( $templates as $id => $item ) {
			echo '<option value="' . esc_attr( (string) $id ) . '" ' . selected( $chosen, $id, false ) . '>' . esc_html( $item['label'] ) . '</option>';
		}
		echo '</select></p>';
		if ( '' === $chosen && $effective ) {
			/* translators: %s: template name. */
			echo '<p class="description">' . esc_html( sprintf( Copy::text( 'schema.tpl-auto-using' ), $effective['label'] ) ) . '</p>';
		}
		if ( $template ) {
			echo '<h4>' . esc_html( $template['label'] ) . '</h4><p class="description">' . esc_html( $template['desc'] ) . '</p>';
			foreach ( $template['fields'] as $field ) {
				$id           = (string) $field['id'];
				$raw          = Builder::sanitize_value( (string) $field['type'], $own[ $id ] ?? '' );
				$value        = is_array( $raw ) ? implode( "\n", $raw ) : $raw;
				$field_id     = 'mrqseo-schema-value-' . sanitize_key( $id );
				$mapped       = isset( $map[ $id ] ) && is_string( $map[ $id ] ) && '' !== $map[ $id ];
				$mapped_value = $mapped ? get_post_meta( $subject->ID, (string) $map[ $id ], true ) : '';
				$mapped_ok    = $mapped && ( is_array( $mapped_value ) ? (bool) $mapped_value : '' !== trim( (string) $mapped_value ) );
				echo '<p><label for="' . esc_attr( $field_id ) . '"><strong>' . esc_html( $field['label'] ) . '</strong></label>';
				if ( 'textarea' === $field['type'] || 'list' === $field['type'] ) {
					echo '<textarea id="' . esc_attr( $field_id ) . '" rows="' . ( 'list' === $field['type'] ? '4' : '3' ) . '" name="mrqseo_editor[schema][values][' . esc_attr( $id ) . ']" aria-describedby="' . esc_attr( $field_id . '-help' ) . '">' . esc_textarea( $value ) . '</textarea>';
				} else {
					$type_attr = match ( $field['type'] ) {
						'url'      => 'url',
						'date'     => 'date',
						'datetime' => 'datetime-local',
						default    => 'text',
					};
					echo '<input id="' . esc_attr( $field_id ) . '" type="' . esc_attr( $type_attr ) . '" name="mrqseo_editor[schema][values][' . esc_attr( $id ) . ']" value="' . esc_attr( $value ) . '" aria-describedby="' . esc_attr( $field_id . '-help' ) . '">';
				}
				echo '</p><p class="description" id="' . esc_attr( $field_id . '-help' ) . '">' . esc_html( $field['help'] ) . '';
				if ( $mapped ) {
					echo ' ' . esc_html( sprintf( Copy::text( 'schema.map-using' ), (string) $map[ $id ] ) );
				}
				echo '</p>';
				if ( ! empty( $field['required'] ) && ( '' === $value || array() === $raw ) && ! $mapped_ok ) {
					echo '<p class="description mrqseo-schema-needed">' . esc_html( Copy::text( 'schema.required-prompt' ) ) . '</p>';
				}
			}
		}
		if ( Mode::advanced() && $template ) {
			echo '<details class="mrqseo-schema-advanced"><summary>' . esc_html( Copy::text( 'schema.advanced' ) ) . '</summary>';
			echo '<p class="description">' . esc_html( Copy::text( 'schema.map-help' ) ) . '</p>';
			foreach ( $template['fields'] as $field ) {
				$id = (string) $field['id'];
				echo '<p><label for="mrqseo-schema-map-' . esc_attr( sanitize_key( $id ) ) . '">' . esc_html( $field['label'] . ' - ' . Copy::text( 'schema.map' ) ) . '</label><br>';
				echo '<input id="mrqseo-schema-map-' . esc_attr( sanitize_key( $id ) ) . '" type="text" name="mrqseo_editor[schema][map][' . esc_attr( $id ) . ']" value="' . esc_attr( isset( $map[ $id ] ) ? (string) $map[ $id ] : '' ) . '" maxlength="100"></p>';
			}
			echo '</details>';
		}
		if ( Mode::advanced() ) {
			echo '<p><label for="mrqseo-schema-custom"><strong>' . esc_html( Copy::text( 'schema.custom' ) ) . '</strong></label><br>';
			echo '<textarea id="mrqseo-schema-custom" rows="5" class="large-text code" name="mrqseo_editor[schema][custom]" aria-describedby="mrqseo-schema-custom-help">' . esc_textarea( $custom ) . '</textarea></p>';
			echo '<p class="description" id="mrqseo-schema-custom-help">' . esc_html( Copy::text( 'schema.custom-help' ) ) . '</p>';
			if ( $invalid ) {
				echo '<p role="alert">' . esc_html( Copy::text( 'schema.custom-invalid' ) ) . '</p>';
			}
			$duplicates = Builder::duplicates( $subject );
			if ( $duplicates ) {
				/* translators: %s: repeated entry kinds. */
				echo '<p role="alert">' . esc_html( sprintf( Copy::text( 'schema.duplicate' ), implode( ', ', $duplicates ) ) ) . '</p>';
			}
		}
		echo '</section>';
	}

	/**
	 * Save submitted schema fields through the verified editor save hook.
	 *
	 * @param mixed $subject Edited item.
	 * @param array $values  Unslashed editor values.
	 */
	public static function save( $subject, array $values ): void {
		if ( ! $subject instanceof WP_Post || ! current_user_can( 'edit_post', $subject->ID ) || ! isset( $values['schema'] ) || ! is_array( $values['schema'] ) ) {
			return;
		}
		$input    = $values['schema'];
		$settings = Settings::site()->get();
		if ( isset( $input['template'] ) && is_string( $input['template'] ) ) {
			$template = sanitize_key( $input['template'] );
			if ( in_array( $template, array( '', 'none' ), true ) || Templates::get( $template ) ) {
				if ( '' === $template ) {
					delete_post_meta( $subject->ID, Builder::META_TEMPLATE );
				} else {
					update_post_meta( $subject->ID, Builder::META_TEMPLATE, $template );
				}
			}
		}
		$chosen   = (string) get_post_meta( $subject->ID, Builder::META_TEMPLATE, true );
		$template = 'none' === $chosen ? null : ( '' !== $chosen ? Templates::get( $chosen ) : null );
		if ( null === $template && '' === $chosen ) {
			$template = Builder::effective_template( $subject, $settings );
		}
		if ( isset( $input['values'] ) && is_array( $input['values'] ) && $template ) {
			$clean = array();
			foreach ( $template['fields'] as $field ) {
				if ( ! array_key_exists( $field['id'], $input['values'] ) ) {
					continue;
				}
				$value = Builder::sanitize_value( (string) $field['type'], $input['values'][ $field['id'] ] );
				if ( '' !== $value && array() !== $value ) {
					$clean[ $field['id'] ] = $value;
				}
			}
			if ( $clean ) {
				update_post_meta( $subject->ID, Builder::META_VALUES, wp_slash( $clean ) );
			} else {
				delete_post_meta( $subject->ID, Builder::META_VALUES );
			}
		}
		if ( isset( $input['map'] ) && is_array( $input['map'] ) ) {
			$map = array();
			foreach ( $template['fields'] ?? array() as $field ) {
				$id  = (string) $field['id'];
				$key = isset( $input['map'][ $id ] ) && is_string( $input['map'][ $id ] ) ? trim( $input['map'][ $id ] ) : '';
				if ( '' !== $key && 1 === preg_match( '/\A[A-Za-z0-9_-]{1,100}\z/', $key ) ) {
					$map[ $id ] = $key;
				}
			}
			if ( $map ) {
				update_post_meta( $subject->ID, Builder::META_MAP, wp_slash( $map ) );
			} else {
				delete_post_meta( $subject->ID, Builder::META_MAP );
			}
		}
		if ( array_key_exists( 'custom', $input ) && is_string( $input['custom'] ) ) {
			$raw = trim( $input['custom'] );
			if ( '' === $raw ) {
				delete_post_meta( $subject->ID, Builder::META_CUSTOM );
				delete_post_meta( $subject->ID, Builder::META_INVALID );
			} else {
				$canonical = Builder::canonical_custom( $raw );
				if ( null !== $canonical ) {
					update_post_meta( $subject->ID, Builder::META_CUSTOM, wp_slash( $canonical ) );
					delete_post_meta( $subject->ID, Builder::META_INVALID );
				} else {
					delete_post_meta( $subject->ID, Builder::META_CUSTOM );
					update_post_meta( $subject->ID, Builder::META_INVALID, '1' );
				}
			}
		}
	}
}
