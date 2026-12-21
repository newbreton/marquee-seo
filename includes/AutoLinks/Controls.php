<?php
/**
 * Auto-link settings tab and page preview.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\AutoLinks;

use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Mode;

/** Render the advanced rule form and a read-only match preview. */
final class Controls {

	/**
	 * Settings form and preview for the saved rules.
	 *
	 * @param array $settings Full plugin settings.
	 */
	public static function page( array $settings ): void {
		if ( ! Mode::advanced() ) {
			return;
		}
		$values  = Options::settings( $settings['auto-links'] ?? array() );
		$enabled = ! empty( $settings['modules']['auto-links'] );
		Field::intro( 'auto-links', $enabled );
		echo '<p class="description mrqseo-warning">' . esc_html( Copy::text( 'auto-links.warning' ) ) . '</p>';
		echo '<form class="mrqseo-options" method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
		settings_fields( Settings::OPTION );
		Field::render(
			'auto-links.switch',
			'checkbox',
			array(
				'id'    => 'mrqseo-auto-links-enabled',
				'name'  => Settings::OPTION . '[modules][auto-links]',
				'value' => $enabled,
			)
		);
		Field::render(
			'auto-links.rules',
			'textarea',
			array(
				'id'    => 'mrqseo-auto-links-rules',
				'name'  => Settings::OPTION . '[auto-links][rules]',
				'value' => Options::rules_text( $values['rules'] ),
				'rows'  => 6,
			)
		);
		Field::render(
			'auto-links.page-limit',
			'number',
			array(
				'id'    => 'mrqseo-auto-links-page-limit',
				'name'  => Settings::OPTION . '[auto-links][page-limit]',
				'value' => $values['page-limit'],
			)
		);
		Field::render(
			'auto-links.phrase-limit',
			'number',
			array(
				'id'    => 'mrqseo-auto-links-phrase-limit',
				'name'  => Settings::OPTION . '[auto-links][phrase-limit]',
				'value' => $values['phrase-limit'],
			)
		);
		Field::render(
			'auto-links.exclude',
			'textarea',
			array(
				'id'    => 'mrqseo-auto-links-exclude',
				'name'  => Settings::OPTION . '[auto-links][exclude]',
				'value' => implode( "\n", $values['exclude'] ),
				'rows'  => 4,
			)
		);
		submit_button( Copy::text( 'ui.save' ) );
		echo '</form>';
		self::preview( $values );
	}

	/**
	 * Read-only preview form and results for the saved rules.
	 *
	 * @param array $settings Normalized auto-link settings.
	 */
	private static function preview( array $settings ): void {
		echo '<h2>' . esc_html( Copy::text( 'auto-links.preview-title' ) ) . '</h2>';
		echo '<p>' . esc_html( Copy::text( 'auto-links.preview-intro' ) ) . '</p>';
		echo '<form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '">';
		echo '<input type="hidden" name="page" value="flagship-seo-technical"><input type="hidden" name="tab" value="auto-links">';
		wp_nonce_field( 'mrqseo_auto_links_preview', 'mrqseo_preview_nonce', false );
		$chosen = 0;
		if ( isset( $_GET['mrqseo_preview_page'] ) ) {
			check_admin_referer( 'mrqseo_auto_links_preview', 'mrqseo_preview_nonce' );
			if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
				wp_die( esc_html( Copy::text( 'ui.denied' ) ) );
			}
			$chosen = is_string( $_GET['mrqseo_preview_page'] ) || is_int( $_GET['mrqseo_preview_page'] ) ? absint( $_GET['mrqseo_preview_page'] ) : 0;
		}
		$posts = get_posts(
			array(
				'post_type'              => array_values( get_post_types( array( 'public' => true ) ) ),
				'post_status'            => 'publish',
				'has_password'           => false,
				'posts_per_page'         => 50,
				'orderby'                => 'title',
				'order'                  => 'ASC',
				'update_post_term_cache' => false,
			)
		);
		echo '<p><label for="mrqseo-preview-page"><strong>' . esc_html( Copy::text( 'auto-links.preview-page' ) ) . '</strong></label><br><select id="mrqseo-preview-page" name="mrqseo_preview_page">';
		foreach ( $posts as $post ) {
			echo '<option value="' . absint( $post->ID ) . '"' . selected( $chosen, $post->ID, false ) . '>' . esc_html( wp_strip_all_tags( $post->post_title ) ) . '</option>';
		}
		echo '</select> <button class="button">' . esc_html( Copy::text( 'auto-links.preview-button' ) ) . '</button></p></form>';
		if ( ! $chosen ) {
			return;
		}
		$matches = Applier::preview( $chosen, $settings );
		if ( null === $matches ) {
			echo '<p>' . esc_html( Copy::text( 'auto-links.preview-unavailable' ) ) . '</p>';
			return;
		}
		if ( ! $matches ) {
			echo '<p>' . esc_html( Copy::text( 'auto-links.preview-none' ) ) . '</p>';
			return;
		}
		echo '<table class="widefat striped"><thead><tr>';
		foreach ( array( 'auto-links.preview-rule', 'auto-links.preview-where', 'auto-links.preview-target' ) as $heading ) {
			echo '<th scope="col">' . esc_html( Copy::text( $heading ) ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $matches as $match ) {
			echo '<tr><td>' . esc_html( $match['phrase'] ) . '</td><td>' . esc_html( $match['context'] ) . '</td><td><a href="' . esc_url( $match['url'] ) . '">' . esc_html( $match['url'] ) . '</a></td></tr>';
		}
		echo '</tbody></table>';
	}
}
