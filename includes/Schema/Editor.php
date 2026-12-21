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
		$auto      = Builder::auto_template( $subject, $settings );
		$current   = '' === $chosen ? $auto : $chosen;
		$advanced  = Mode::advanced();
		$custom    = (string) get_post_meta( $subject->ID, Builder::META_CUSTOM, true );
		$invalid   = '1' === (string) get_post_meta( $subject->ID, Builder::META_INVALID, true );
		echo '<section class="mrqseo-schema-editor" data-auto="' . esc_attr( $auto ) . '">';
		echo '<h3>' . esc_html( Copy::text( 'schema.editor-title' ) ) . '</h3>';
		echo '<p>' . esc_html( Copy::text( 'schema.editor-intro' ) ) . '</p>';
		echo '<p><label for="mrqseo-schema-template"><strong>' . esc_html( Copy::text( 'schema.template' ) ) . '</strong></label><br>';
		echo '<select id="mrqseo-schema-template" name="mrqseo_editor[schema][template]">';
		echo '<option value="" ' . selected( $chosen, '', false ) . '>' . esc_html( Copy::text( 'schema.tpl-auto' ) ) . '</option>';
		echo '<option value="none" ' . selected( $chosen, 'none', false ) . '>' . esc_html( Copy::text( 'schema.tpl-none' ) ) . '</option>';
		if ( ! in_array( $chosen, array( '', 'none' ), true ) && ! isset( $templates[ $chosen ] ) ) {
			echo '<option value="' . esc_attr( $chosen ) . '" selected disabled>' . esc_html( Copy::text( 'schema.tpl-unavailable' ) ) . '</option>';
		}
		foreach ( $templates as $id => $item ) {
			echo '<option value="' . esc_attr( (string) $id ) . '" ' . selected( $chosen, $id, false ) . '>' . esc_html( $item['label'] ) . '</option>';
		}
		echo '</select></p>';
		if ( $auto ) {
			/* translators: %s: template name. */
			echo '<p class="description" data-schema-auto ' . ( '' === $chosen ? '' : 'hidden' ) . '>' . esc_html( sprintf( Copy::text( 'schema.tpl-auto-using' ), $templates[ $auto ]['label'] ) ) . '</p>';
		}
		foreach ( $templates as $template ) {
			$active = $current === $template['id'];
			$own    = Builder::answers( $subject, $template['id'], $current );
			$map    = Builder::mappings( $subject, $template['id'], $current );
			echo '<fieldset data-template="' . esc_attr( $template['id'] ) . '" ' . ( $active ? '' : 'hidden disabled' ) . '>';
			echo '<input type="hidden" name="mrqseo_editor[schema][shown]" value="' . esc_attr( $template['id'] ) . '">';
			echo '<h4>' . esc_html( $template['label'] ) . '</h4><p class="description">' . esc_html( $template['desc'] ) . '</p>';
			foreach ( $template['fields'] as $field ) {
				$id       = (string) $field['id'];
				$raw      = Builder::sanitize_value( (string) $field['type'], $own[ $id ] ?? '' );
				$value    = is_array( $raw ) ? implode( "\n", $raw ) : $raw;
				$field_id = 'mrqseo-schema-value-' . $template['id'] . '-' . sanitize_key( $id );
				$mapped   = isset( $map[ $id ] ) && is_string( $map[ $id ] ) && '' !== $map[ $id ];
				$resolved = Builder::field_value( $subject, $field, $map, $own );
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
				if ( $mapped && $advanced ) {
					echo ' ' . esc_html( sprintf( Copy::text( 'schema.map-using' ), (string) $map[ $id ] ) );
				}
				echo '</p>';
				if ( ! empty( $field['required'] ) && ( '' === $resolved || array() === $resolved ) ) {
					echo '<p class="description mrqseo-schema-needed">' . esc_html( Copy::text( 'schema.required-prompt' ) ) . '</p>';
				}
			}
			if ( $advanced ) {
				echo '<details class="mrqseo-schema-advanced"><summary>' . esc_html( Copy::text( 'schema.advanced' ) ) . '</summary>';
				echo '<p class="description">' . esc_html( Copy::text( 'schema.map-help' ) ) . '</p>';
				foreach ( $template['fields'] as $field ) {
					$id = (string) $field['id'];
					echo '<p><label for="mrqseo-schema-map-' . esc_attr( sanitize_key( $template['id'] . '-' . $id ) ) . '">' . esc_html( $field['label'] . ' - ' . Copy::text( 'schema.map' ) ) . '</label><br>';
					echo '<input id="mrqseo-schema-map-' . esc_attr( sanitize_key( $template['id'] . '-' . $id ) ) . '" type="text" name="mrqseo_editor[schema][map][' . esc_attr( $id ) . ']" value="' . esc_attr( isset( $map[ $id ] ) ? (string) $map[ $id ] : '' ) . '" maxlength="100" list="mrqseo-schema-entities-list"></p>';
				}
				echo '</details>';
			}
			echo '</fieldset>';
		}
		if ( $advanced ) {
			Entities::choices();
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
			$template = $input['template'];
			if ( in_array( $template, array( '', 'none' ), true ) || isset( Templates::available()[ $template ] ) ) {
				Builder::migrate_answers( $subject, $settings );
				if ( '' === $template ) {
					delete_post_meta( $subject->ID, Builder::META_TEMPLATE );
				} else {
					update_post_meta( $subject->ID, Builder::META_TEMPLATE, $template );
				}
			} else {
				return;
			}
		}
		$template = Builder::effective_template( $subject, $settings );
		if ( isset( $input['shown'] ) && ( $template['id'] ?? '' ) !== $input['shown'] ) {
			unset( $input['values'], $input['map'] );
		}
		if ( isset( $input['values'] ) && is_array( $input['values'] ) && $template ) {
			$clean = Builder::answers( $subject, $template['id'] );
			foreach ( $template['fields'] as $field ) {
				if ( ! array_key_exists( $field['id'], $input['values'] ) ) {
					continue;
				}
				unset( $clean[ $field['id'] ] );
				$value = Builder::sanitize_value( (string) $field['type'], $input['values'][ $field['id'] ] );
				if ( '' !== $value && array() !== $value ) {
					$clean[ $field['id'] ] = $value;
				}
			}
			Builder::save_answers( $subject, $template['id'], $clean );
		}
		if ( Mode::advanced() && $template && isset( $input['map'] ) && is_array( $input['map'] ) ) {
			$map = Builder::mappings( $subject, $template['id'] );
			foreach ( $template['fields'] ?? array() as $field ) {
				$id = (string) $field['id'];
				if ( ! array_key_exists( $id, $input['map'] ) ) {
					continue;
				}
				if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) && str_starts_with( (string) ( $map[ $id ] ?? '' ), 'entity:' ) ) {
					continue;
				}
				if ( '' === $input['map'][ $id ] ) {
					unset( $map[ $id ] );
					continue;
				}
				$key = isset( $input['map'][ $id ] ) && is_string( $input['map'][ $id ] ) ? trim( $input['map'][ $id ] ) : '';
				if ( ( 1 === preg_match( '/\A[A-Za-z0-9_-]{1,100}\z/', $key ) && ! is_protected_meta( $key, 'post' ) ) ||
					( current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) && preg_match( '/^entity:([1-9][0-9]*)$/D', $key, $match ) && '' !== Entities::title( (int) $match[1] ) ) ) {
					$map[ $id ] = $key;
				}
			}
			Builder::save_mappings( $subject, $template['id'], $map );
		}
		if ( Mode::advanced() && array_key_exists( 'custom', $input ) && is_string( $input['custom'] ) ) {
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
					update_post_meta( $subject->ID, Builder::META_INVALID, '1' );
				}
			}
		}
	}
}
