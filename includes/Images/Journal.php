<?php
/**
 * Administrator review of image replacements.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Images;

use FlagshipSEO\UX\Copy;

use FlagshipSEO\UX\Field;

/** Submit commands and display paged before/after logs. */
final class Journal {
	/** Verify the transition and use only server-owned previews. */
	public static function submit(): void {
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) || ! current_user_can( 'upload_files' ) ) {
			wp_die( esc_html( Copy::text( 'ui.denied' ) ) );
		}
		$token  = isset( $_POST['run'] ) ? sanitize_key( wp_unslash( $_POST['run'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Identifies signed job.
		$action = isset( $_POST['command'] ) ? sanitize_key( wp_unslash( $_POST['command'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Identifies signed action.
		check_admin_referer( 'mrqseo_images_' . $action . $token );
		if ( 'scan' === $action ) {
			$find        = isset( $_POST['find'] ) ? sanitize_text_field( wp_unslash( $_POST['find'] ) ) : '';
			$replacement = isset( $_POST['replacement'] ) ? sanitize_text_field( wp_unslash( $_POST['replacement'] ) ) : '';
			$fields      = isset( $_POST['fields'] ) && is_array( $_POST['fields'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['fields'] ) ) : array();
			if ( isset( $_POST['matches'] ) && is_array( $_POST['matches'] ) ) {
				$fields = array_keys( array_intersect_key( array_filter( array_map( 'sanitize_key', wp_unslash( $_POST['matches'] ) ), static fn( $value ) => '1' === $value ), Library::labels() ) );
			}
			$token = Replace::start( $find, $replacement, $fields );
			$ok    = '' !== $token;
		} else {
			$ok = Replace::transition( $token, $action );
		}
		if ( ! $ok ) {
			wp_die( esc_html( Copy::text( 'image-seo.job-error' ) ) );
		}
		wp_safe_redirect(
			Library::url(
				array(
					'view' => 'replace',
					'run'  => $token,
				)
			)
		);
		exit;
	}

	/**
	 * Sign the exact transition.
	 *
	 * @param string $command Action.
	 * @param string $token Job ID.
	 */
	private static function form( string $command, string $token = '' ): void {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="mrqseo_images">
		<input type="hidden" name="command" value="<?php echo esc_attr( $command ); ?>">
		<input type="hidden" name="run" value="<?php echo esc_attr( $token ); ?>">
		<?php
		wp_nonce_field( 'mrqseo_images_' . $command . $token );
	}

	/** Render search and durable run history. */
	public static function screen(): void {
		global $wpdb;
		?>
		<h2><?php echo esc_html( Copy::text( 'image-seo.job-find-and-replace' ) ); ?></h2>
		<p><?php echo esc_html( Copy::text( 'image-seo.job-instructions' ) ); ?></p>
		<?php self::form( 'scan' ); ?>
		<?php
		Field::render(
			'image-seo.find',
			'text',
			array(
				'name'      => 'find',
				'required'  => true,
				'maxlength' => 250,
			)
		);
		Field::render(
			'image-seo.replace',
			'text',
			array(
				'name'      => 'replacement',
				'maxlength' => 250,
			)
		);
		foreach ( Templates::FIELDS as $field ) {
			Field::render( 'image-seo.match-' . $field, 'checkbox', array( 'name' => 'matches[' . $field . ']' ) );
		}
		?>
		<?php submit_button( Copy::text( 'image-seo.job-preview-changes' ) ); ?>
		</form>
		<?php
		$token = Library::param( 'run' );
		$run   = wp_is_uuid( $token ) ? get_option( Replace::PREFIX . $token ) : false;
		if ( $run ) {
			self::review( $token, $run );
		}
		echo '<h2>' . esc_html( Copy::text( 'image-seo.job-undo-log' ) ) . '</h2>';
		$page = max( 1, absint( Library::param( 'history' ) ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Paginate non-autoloaded job headers only.
		$keys = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_id DESC LIMIT 11 OFFSET %d", $wpdb->esc_like( Replace::PREFIX ) . '%', 10 * ( $page - 1 ) ) );
		foreach ( array_slice( $keys, 0, 10 ) as $key ) {
			$item = get_option( $key );
			$url  = Library::url(
				array(
					'view' => 'replace',
					'run'  => substr( $key, strlen( Replace::PREFIX ) ),
				)
			);
			echo '<p><a href="' . esc_url( $url ) . '">' . esc_html( wp_date( 'Y-m-d H:i:s', $item['time'] ) . ' | ' . $item['find'] . ' → ' . $item['replacement'] . ' | ' . self::labels()[ $item['phase'] ] ) . '</a></p>';
		}
		foreach ( array(
			-1 => Copy::text( 'image-seo.job-newer-runs' ),
			1  => Copy::text( 'image-seo.job-older-runs' ),
		) as $step => $text ) {
			if ( $step < 0 ? $page > 1 : count( $keys ) > 10 ) {
				echo '<a href="' . esc_url(
					Library::url(
						array(
							'view'    => 'replace',
							'history' => $page + $step,
						)
					)
				) . '">' . esc_html( $text ) . '</a> ';
			}
		}
	}

	/** Localized workflow states. */
	private static function labels(): array {
		return array(
			'writing'  => Copy::text( 'image-seo.job-writing' ),
			'discard'  => Copy::text( 'image-seo.job-discarding' ),
			'scan'     => Copy::text( 'image-seo.job-scanning' ),
			'preview'  => Copy::text( 'image-seo.job-dry-run-preview' ),
			'apply'    => Copy::text( 'image-seo.job-applying' ),
			'done'     => Copy::text( 'image-seo.job-finished' ),
			'undo'     => Copy::text( 'image-seo.job-undoing' ),
			'undone'   => Copy::text( 'image-seo.job-undo-finished' ),
			'error'    => Copy::text( 'image-seo.job-unavailable' ),
			'pending'  => Copy::text( 'image-seo.job-proposed' ),
			'applied'  => Copy::text( 'image-seo.job-applied' ),
			'skipped'  => Copy::text( 'image-seo.job-skipped' ),
			'retained' => Copy::text( 'image-seo.job-undo-skipped' ),
		);
	}

	/**
	 * Show paginated field-level results.
	 *
	 * @param string $token UUID.
	 * @param array  $run Run header.
	 */
	private static function review( string $token, array $run ): void {
		$phase = $run['phase'];
		$args  = array(
			'view' => 'replace',
			'run'  => $token,
		);
		$page  = max( 1, min( $run['pages'], absint( Library::param( 'part' ) ) ) );
		echo '<h2>' . esc_html( self::labels()[ $phase ] ) . '</h2>';
		/* translators: %d: number of matching fields. */
		echo '<p>' . esc_html( sprintf( Copy::text( 'image-seo.matches' ), $run['matches'] ) ) . '</p>';
		if ( ! empty( $run['paused'] ) ) {
			echo '<p>' . esc_html( Copy::text( 'image-seo.job-paused' ) ) . '</p>';
		}
		if ( 'discard' !== $phase && $run['pages'] ) {
			?>
			<table class="widefat striped"><thead><tr>
			<th><?php echo esc_html( Copy::text( 'image-seo.job-image-id' ) ); ?></th><th><?php echo esc_html( Copy::text( 'image-seo.job-field' ) ); ?></th>
			<th><?php echo esc_html( Copy::text( 'image-seo.job-before' ) ); ?></th><th><?php echo esc_html( Copy::text( 'image-seo.job-after' ) ); ?></th><th><?php echo esc_html( Copy::text( 'image-seo.job-status' ) ); ?></th></tr></thead><tbody>
			<?php foreach ( get_option( Replace::chunk( $token, $page ), array() ) as $row ) : ?>
				<tr><td><?php echo absint( $row['id'] ); ?></td><td><?php echo esc_html( Library::labels()[ $row['field'] ] ); ?></td>
				<td><?php echo esc_html( $row['before'] ); ?></td><td><?php echo esc_html( $row['after'] ); ?></td><td><?php echo esc_html( self::labels()[ $row['status'] ] ); ?></td></tr>
			<?php endforeach; ?>
			</tbody></table>
			<?php
			Library::pages( $args, 'part', $page, $run['pages'] );
		}
		if ( in_array( $phase, array( 'scan', 'apply', 'undo', 'discard' ), true ) ) {
			echo '<p>' . esc_html( Copy::text( 'image-seo.job-batches' ) ) . ' <a href="' . esc_url( Library::url( $args ) ) . '">' . esc_html( Copy::text( 'image-seo.job-refresh-status' ) ) . '</a></p>';
			if ( ! user_can( $run['user'], \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
				echo '<p>' . esc_html( Copy::text( 'image-seo.job-owner' ) ) . '</p>';
				self::form( 'takeover', $token );
				submit_button( Copy::text( 'image-seo.job-takeover' ) );
				echo '</form>';
			} elseif ( ! wp_next_scheduled( Replace::JOB, array( $token ) ) ) {
				self::form( 'resume', $token );
				submit_button( Copy::text( 'image-seo.job-resume-job' ) );
				echo '</form>';
			}
		} elseif ( $run['matches'] && in_array( $phase, array( 'preview', 'done' ), true ) ) {
			self::form( 'preview' === $phase ? 'apply' : 'undo', $token );
			submit_button( 'preview' === $phase ? Copy::text( 'image-seo.job-apply-all' ) : Copy::text( 'image-seo.job-undo-this-run' ) );
			echo '</form>';
		}
		if ( in_array( $phase, array( 'preview', 'done', 'undone', 'error' ), true ) ) {
			echo '<details><summary>' . esc_html( Copy::text( 'image-seo.job-remove' ) ) . '</summary>';
			self::form( 'discard', $token );
			echo '<p>' . esc_html( Copy::text( 'image-seo.job-warning' ) ) . '</p>';
			submit_button( Copy::text( 'image-seo.job-confirm' ), 'secondary' );
			echo '</form></details>';
		}
	}
}
