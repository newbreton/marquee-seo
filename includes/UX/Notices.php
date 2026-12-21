<?php
/**
 * Flagship SEO admin framework.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

/** At most two plugin notices per screen, with site-specific user dismissals. */
final class Notices {
	/**
	 * Queued notices.
	 *
	 * @var array
	 */
	private static array $items = array();
	/**
	 * Slots already used.
	 *
	 * @var int
	 */
	private static int $count = 0;

	/** Register after other notice producers. */
	public static function boot(): void {
		add_action( 'admin_notices', array( self::class, 'render' ), PHP_INT_MAX );
		add_action( 'admin_post_mrqseo_dismiss', array( self::class, 'dismiss' ) );
	}

	/** Isolate preferences on multisite. */
	public static function key(): string {
		global $wpdb;
		return $wpdb->prefix . 'mrqseo_dismissed';
	}

	/**
	 * Queue a stable notice ID.
	 *
	 * @param string $id Dismissal key.
	 * @param string $message Translated plain text.
	 * @param string $type Core notice level.
	 * @param string $link Optional destination.
	 * @param array  $modules Automatic modules with a disable button.
	 */
	public static function add( string $id, string $message, string $type = 'info', string $link = '', array $modules = array() ): void {
		self::$items[ sanitize_key( $id ) ] = array( $message, $type, $link, $modules );
	}

	/** Dismiss only for the signed-in administrator. */
	public static function dismiss(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Notice ID selects its nonce.
		$id = isset( $_POST['notice_id'] ) ? sanitize_key( wp_unslash( $_POST['notice_id'] ) ) : '';
		check_admin_referer( 'mrqseo_dismiss_' . $id );
		if ( ! $id || ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			wp_die( esc_html( Copy::text( 'ui.denied' ) ) );
		}
		$hidden        = (array) get_user_meta( get_current_user_id(), self::key(), true );
		$hidden[ $id ] = true;
		if ( 'automatic-features-shop' === $id ) {
			// Removing the shop must not revive the original recommendations.
			$hidden['automatic-features'] = true;
		}
		update_user_meta( get_current_user_id(), self::key(), $hidden );
		$referer = wp_get_referer();
		wp_safe_redirect( $referer ? $referer : Navigation::url() );
		exit;
	}

	/** Include Settings API messages in the same two slots. */
	public static function render(): void {
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			return;
		}
		if ( Navigation::screen() ) {
			foreach ( get_settings_errors() as $error ) {
				$success = in_array( $error['type'], array( 'success', 'updated' ), true );
				self::add( 'settings-' . sanitize_key( $error['code'] ), $success ? Copy::text( 'ui.updated' ) : wp_strip_all_tags( $error['message'] ), $success ? 'success' : 'error' );
			}
			if ( 'failed' === Navigation::param( 'undo' ) ) {
				self::add( 'undo-failed', Copy::text( 'ui.failed' ), 'error' );
			}
		}
		$hidden = (array) get_user_meta( get_current_user_id(), self::key(), true );
		$order  = array(
			'error'   => 0,
			'warning' => 1,
			'info'    => 2,
			'success' => 3,
		);
		uasort( self::$items, static fn( $a, $b ) => ( $order[ $a[1] ] ?? 2 ) <=> ( $order[ $b[1] ] ?? 2 ) );
		foreach ( self::$items as $id => list( $message, $type, $link, $modules ) ) {
			if ( ! empty( $hidden[ $id ] ) || self::$count >= 2 ) {
				continue;
			}
			++self::$count;
			unset( self::$items[ $id ] );
			?>
			<div class="notice notice-<?php echo esc_attr( $type ); ?> mrqseo-notice">
				<p><?php echo esc_html( $message ); ?>
				<?php if ( $link ) : ?>
					<a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( Copy::text( 'finish-setup' === $id ? 'wizard.prompt' : 'ui.review' ) ); ?></a>
				<?php endif; ?>
				</p>
				<?php if ( $modules ) : ?>
					<details><summary><?php echo esc_html( Copy::text( 'ui.review' ) ); ?></summary>
					<?php foreach ( $modules as $module => $reason ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="mrqseo_disable">
							<input type="hidden" name="module" value="<?php echo esc_attr( $module ); ?>">
							<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'mrqseo_disable_' . $module ) ); ?>">
							<p><?php echo esc_html( Glossary::plain( $reason ) ); ?>
							<button class="button"><?php echo esc_html( Copy::text( 'ui.turn-off' ) . ' ' . Copy::text( $module . '.switch' ) ); ?></button></p>
						</form>
					<?php endforeach; ?>
					</details>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'mrqseo_dismiss_' . $id ) ); ?>">
					<input type="hidden" name="action" value="mrqseo_dismiss">
					<input type="hidden" name="notice_id" value="<?php echo esc_attr( $id ); ?>">
					<p><button class="button-link"><?php echo esc_html( Copy::text( 'ui.dismiss' ) ); ?></button></p>
				</form>
			</div>
			<?php
		}
	}
}
