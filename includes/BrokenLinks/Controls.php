<?php
/**
 * Broken links dashboard card, report and fix forms.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\BrokenLinks;

use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Mode;
use FlagshipSEO\UX\Navigation;

/** Render reports, previews and signed fix requests. */
final class Controls {

	/**
	 * Dashboard card with the broken link count.
	 *
	 * @param array $settings Full plugin settings.
	 */
	public static function dashboard( array $settings ): void {
		if ( empty( $settings['modules']['broken-links'] ) ) {
			echo '<p><a href="' . esc_url( Navigation::url( 'modules' ) ) . '">' . esc_html( Copy::text( 'ui.paused' ) ) . '</a></p>';
			return;
		}
		$report = Checker::report();
		echo '<section class="mrqseo-broken-card">';
		echo '<h2>' . esc_html( Copy::text( 'broken-links.card' ) ) . '</h2>';
		echo '<p class="mrqseo-broken-count">' . esc_html( $report['done'] ? sprintf( Copy::text( 'broken-links.card-count' ), count( $report['entries'] ) ) : Copy::text( 'broken-links.pending' ) ) . '</p>';
		echo '<p><a class="button" href="' . esc_url( Navigation::url( 'broken-links' ) ) . '">' . esc_html( Copy::text( 'broken-links.card-link' ) ) . '</a></p>';
		echo '<p class="description">' . esc_html( Copy::text( 'broken-links.card-note' ) ) . '</p></section>';
	}

	/**
	 * Report page with optional fix preview.
	 *
	 * @param array $settings Full plugin settings.
	 */
	public static function page( array $settings ): void {
		if ( empty( $settings['modules']['broken-links'] ) ) {
			echo '<p><a href="' . esc_url( Navigation::url( 'modules' ) ) . '">' . esc_html( Copy::text( 'ui.paused' ) ) . '</a></p>';
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview selection.
		$fix = isset( $_GET['mrqseo_fix'] ) && is_string( $_GET['mrqseo_fix'] ) ? esc_url_raw( wp_unslash( $_GET['mrqseo_fix'] ) ) : '';
		if ( '' !== $fix ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview selection.
			self::preview( $fix, isset( $_GET['mrqseo_source'] ) ? absint( $_GET['mrqseo_source'] ) : 0 );
		}
		self::offers();
		if ( Mode::advanced() ) {
			echo '<form class="mrqseo-options" method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
			settings_fields( Settings::OPTION );
			Field::render(
				'broken-links.external',
				'checkbox',
				array(
					'id'    => 'mrqseo-broken-external',
					'name'  => Settings::OPTION . '[broken-links][external]',
					'value' => ! empty( $settings['broken-links']['external'] ),
				)
			);
			submit_button( Copy::text( 'ui.save' ) );
			echo '</form>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'mrqseo_broken_check' );
		echo '<input type="hidden" name="action" value="mrqseo_broken_check"><button class="button">' . esc_html( Copy::text( 'broken-links.check-now' ) ) . '</button></form>';
		echo '<h2>' . esc_html( Copy::text( 'broken-links.page' ) ) . '</h2>';
		echo '<p>' . esc_html( Copy::text( 'broken-links.intro' ) ) . '</p>';
		$report = Checker::report();
		if ( empty( $report['done'] ) ) {
			echo '<p role="status">' . esc_html( Copy::text( false === get_option( Checker::REPORT ) ? 'broken-links.never' : 'broken-links.pending' ) ) . '</p>';
			return;
		}
		if ( empty( $report['entries'] ) ) {
			echo '<p>' . esc_html( Copy::text( 'broken-links.empty' ) ) . '</p>';
			return;
		}
		echo '<table class="widefat striped"><thead><tr>';
		foreach ( array( 'broken-links.preview-page', 'broken-links.preview-link', 'broken-links.new-address', 'broken-links.fix' ) as $heading ) {
			echo '<th scope="col">' . esc_html( Copy::text( $heading ) ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $report['entries'] as $entry ) {
			$source = '' !== (string) ( $entry['source_edit'] ?? '' ) ? $entry['source_edit'] : (string) ( $entry['source_url'] ?? '' );
			$type   = ! empty( $entry['external'] ) ? 'broken-links.external-entry' : 'broken-links.internal-entry';
			$link   = add_query_arg(
				array(
					'page'          => 'flagship-seo-links',
					'tab'           => 'broken-links',
					'mrqseo_fix'    => rawurlencode( (string) $entry['url'] ),
					'mrqseo_source' => absint( $entry['source_id'] ?? 0 ),
				),
				admin_url( 'admin.php' )
			);
			echo '<tr><td><a href="' . esc_url( $source ) . '">' . esc_html( (string) ( $entry['source_title'] ?? '' ) ) . '</a></td>';
			echo '<td>' . esc_html( (string) ( $entry['text'] ?? '' ) ) . ' <span class="description">' . esc_html( Copy::text( $type ) ) . '</span></td>';
			echo '<td><code>' . esc_html( (string) ( $entry['url'] ?? '' ) ) . '</code></td>';
			echo '<td><a class="button" href="' . esc_url( $link ) . '">' . esc_html( Copy::text( 'broken-links.fix' ) ) . '</a></td></tr>';
		}
		echo '</tbody></table>';
	}

	/** Show pending offers after a page address changed. */
	private static function offers(): void {
		$offers = array_filter( Slug::offers(), static fn( $offer ) => ! empty( $offer['sources'] ) );
		if ( ! $offers ) {
			return;
		}
		echo '<h2>' . esc_html( Copy::text( 'broken-links.slug-title' ) ) . '</h2>';
		foreach ( $offers as $key => $offer ) {
			echo '<p><code>' . esc_html( $offer['old'] ) . '</code> &rarr; <code>' . esc_html( $offer['new'] ) . '</code></p>';
			echo '<section class="mrqseo-broken-offer"><p>' . esc_html( sprintf( Copy::text( 'broken-links.slug-intro' ), (string) ( $offer['title'] ?? '' ) ) ) . '</p>';
			echo '<p>' . esc_html( sprintf( Copy::text( 'broken-links.slug-sources' ), count( (array) $offer['sources'] ) ) ) . '</p>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'mrqseo_broken_slug_' . $key . md5( wp_json_encode( $offer ) ) );
			echo '<input type="hidden" name="action" value="mrqseo_broken_slug_update"><input type="hidden" name="key" value="' . esc_attr( (string) $key ) . '"><button class="button button-primary">' . esc_html( Copy::text( 'broken-links.slug-update' ) ) . '</button></form>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'mrqseo_broken_slug_' . $key . md5( wp_json_encode( $offer ) ) );
			echo '<input type="hidden" name="action" value="mrqseo_broken_slug_dismiss"><input type="hidden" name="key" value="' . esc_attr( (string) $key ) . '"><button class="button-link">' . esc_html( Copy::text( 'broken-links.slug-ignore' ) ) . '</button></form></section>';
		}
	}

	/**
	 * Preview what a fix would change for one broken URL.
	 *
	 * @param string $url       Broken address.
	 * @param int    $source_id Optional single page.
	 */
	private static function preview( string $url, int $source_id ): void {
		$rows     = Fixes::preview( $url );
		$editable = array_column( array_filter( $rows, static fn( $row ) => $row['editable'] ), 'post_id' );
		$action   = 'mrqseo_broken_fix_' . md5( $url . wp_json_encode( $rows ) );
		echo '<section class="mrqseo-broken-fix">';
		echo '<h2>' . esc_html( Copy::text( 'broken-links.fix-title' ) ) . '</h2>';
		echo '<p>' . esc_html( Copy::text( 'broken-links.fix-intro' ) ) . '</p>';
		echo '<h3>' . esc_html( Copy::text( 'broken-links.preview-title' ) ) . '</h3>';
		if ( ! $rows ) {
			echo '<p>' . esc_html( Copy::text( 'broken-links.preview-none' ) ) . '</p></section>';
			return;
		} else {
			echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html( Copy::text( 'broken-links.preview-page' ) ) . '</th><th scope="col">' . esc_html( Copy::text( 'broken-links.preview-link' ) ) . '</th><th scope="col">' . esc_html( Copy::text( 'broken-links.preview-title' ) ) . '</th></tr></thead><tbody>';
			foreach ( $rows as $row ) {
				$target = '' !== (string) ( $row['edit'] ?? '' ) ? $row['edit'] : (string) ( $row['url'] ?? '' );
				$note   = $row['editable']
					/* translators: %d: number of places on the page. */
					? sprintf( Copy::text( 'broken-links.preview-count' ), (int) $row['occurrences'] )
					: Copy::text( 'broken-links.preview-report-only' );
				echo '<tr><td><a href="' . esc_url( $target ) . '">' . esc_html( (string) $row['title'] ) . '</a></td><td><code>' . esc_html( $url ) . '</code></td><td>' . esc_html( $note ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		if ( Fixes::redirect_allowed( $url ) ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( $action );
			echo '<input type="hidden" name="action" value="mrqseo_broken_fix"><input type="hidden" name="mode" value="redirect"><input type="hidden" name="original" value="' . esc_attr( $url ) . '">';
			echo '<p><label for="mrqseo-broken-target"><strong>' . esc_html( Copy::text( 'broken-links.new-address' ) ) . '</strong></label><br><input id="mrqseo-broken-target" type="text" name="target" required></p>';
			echo '<p>' . esc_html( Copy::text( 'broken-links.redirect-help' ) ) . '</p>';
			echo '<button class="button button-primary">' . esc_html( Copy::text( 'broken-links.add-redirect' ) ) . '</button></form>';
		}
		if ( ! $editable ) {
			echo '</section>';
			return;
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( $action );
		echo '<input type="hidden" name="action" value="mrqseo_broken_fix"><input type="hidden" name="mode" value="replace"><input type="hidden" name="original" value="' . esc_attr( $url ) . '"><input type="hidden" name="source_id" value="' . absint( $source_id ) . '">';
		echo '<p><label for="mrqseo-broken-replacement"><strong>' . esc_html( Copy::text( 'broken-links.replacement' ) ) . '</strong></label><br><input id="mrqseo-broken-replacement" type="text" name="replacement" required></p>';
		echo '<p>' . esc_html( Copy::text( 'broken-links.replace-help' ) ) . '</p>';
		if ( in_array( $source_id, $editable, true ) ) {
			echo '<button class="button" name="scope" value="single">' . esc_html( Copy::text( 'broken-links.replace-this' ) ) . '</button> ';
		}
		echo '<button class="button button-primary" name="scope" value="all">' . esc_html( Copy::text( 'broken-links.replace-all' ) ) . '</button></form>';
		echo '</section>';
	}

	/** Schedule a fresh background check. */
	public static function check_request(): void {
		check_admin_referer( 'mrqseo_broken_check' );
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			wp_die( esc_html( Copy::text( 'ui.denied' ) ) );
		}
		Checker::invalidate();
		wp_safe_redirect( Navigation::url( 'broken-links' ) );
		exit;
	}

	/** Apply one confirmed forwarding rule or replacement. */
	public static function fix_request(): void {

		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			wp_die( esc_html( Copy::text( 'ui.denied' ) ) );
		}
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Values are validated by url_field() before use.
		$original = self::url_field( isset( $_POST['original'] ) && is_string( $_POST['original'] ) ? wp_unslash( $_POST['original'] ) : '' );
		$mode     = isset( $_POST['mode'] ) && is_string( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : '';
		$scope    = isset( $_POST['scope'] ) && is_string( $_POST['scope'] ) ? sanitize_key( wp_unslash( $_POST['scope'] ) ) : '';
		$source   = isset( $_POST['source_id'] ) ? absint( $_POST['source_id'] ) : 0;
		$field    = 'redirect' === $mode ? 'target' : 'replacement';
		$value    = self::url_field( isset( $_POST[ $field ] ) && is_string( $_POST[ $field ] ) ? wp_unslash( $_POST[ $field ] ) : '' );
		// phpcs:enable
		$rows = Fixes::preview( $original );
		check_admin_referer( 'mrqseo_broken_fix_' . md5( $original . wp_json_encode( $rows ) ) );
		if ( ! $rows || '' === $original || '' === $value || ( 'replace' === $mode && 'all' !== $scope && ( 'single' !== $scope || ! $source ) ) ) {
			wp_die( esc_html( Copy::text( 'broken-links.invalid' ) ) );
		}
		if ( 'redirect' === $mode ) {
			if ( ! Fixes::redirect( $original, $value ) ) {
				wp_die( esc_html( Copy::text( 'broken-links.invalid' ) ) );
			}
		} elseif ( 'replace' === $mode ) {
			$ids     = 'all' === $scope ? array() : array( $source );
			$records = Fixes::replace( $original, $value, $ids );
			if ( ! $records ) {
				wp_die( esc_html( Copy::text( 'broken-links.invalid' ) ) );
			}
		} else {
			wp_die( esc_html( Copy::text( 'broken-links.invalid' ) ) );
		}
		wp_safe_redirect( Navigation::url( 'broken-links' ) );
		exit;
	}

	/** Apply one confirmed slug change offer. */
	public static function slug_update_request(): void {
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			wp_die( esc_html( Copy::text( 'ui.denied' ) ) );
		}
		$key = isset( $_POST['key'] ) && is_string( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
		check_admin_referer( 'mrqseo_broken_slug_' . $key . md5( wp_json_encode( Slug::offers()[ $key ] ?? null ) ) );
		if ( '' !== $key ) {
			Slug::apply( $key );
		}
		wp_safe_redirect( Navigation::url( 'broken-links' ) );
		exit;
	}

	/** Dismiss one slug change offer. */
	public static function slug_dismiss_request(): void {
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			wp_die( esc_html( Copy::text( 'ui.denied' ) ) );
		}
		$key = isset( $_POST['key'] ) && is_string( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
		check_admin_referer( 'mrqseo_broken_slug_' . $key . md5( wp_json_encode( Slug::offers()[ $key ] ?? null ) ) );
		if ( '' !== $key ) {
			Slug::dismiss( $key );
		}
		wp_safe_redirect( Navigation::url( 'broken-links' ) );
		exit;
	}

	/**
	 * Validate one submitted address field.
	 *
	 * @param mixed $value Submitted value.
	 */
	private static function url_field( mixed $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$value = trim( $value );
		if ( '' === $value || strlen( $value ) > 2048 || preg_match( '/[\s<>"\']/', $value ) ) {
			return '';
		}
		if ( ! preg_match( '~^(?:https?://[^/]+|/(?!/))~i', $value ) ) {
			return '';
		}
		return esc_url_raw( $value, array( 'http', 'https' ) );
	}
}
