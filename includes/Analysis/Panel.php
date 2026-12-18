<?php
/**
 * Saved analysis reports in the existing post editor panel.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Analysis;

use FlagshipSEO\UX\Copy;

use FlagshipSEO\UX\Feedback;

use FlagshipSEO\Content_Source;
use WP_Post;

/** All changes require a post-specific nonce and edit capability. */
final class Panel {
	/**
	 * Display only saved post data. Term editors share the hook.
	 *
	 * @param mixed $subject Edited item.
	 */
	public static function render( $subject ): void {
		if ( ! $subject instanceof WP_Post || ! current_user_can( 'edit_post', $subject->ID ) ) {
			return;
		}
		$id = $subject->ID;
		?>
		<div class="mrqseo-report" data-post="<?php echo absint( $id ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'mrqseo_analysis_' . $id ) ); ?>" data-failure="<?php echo esc_attr( Copy::text( 'analysis.error' ) ); ?>">
			<h3><?php echo esc_html( Copy::text( 'analysis.heading' ) ); ?></h3>
			<p role="status"></p>
			<div data-results aria-live="polite"><?php self::results( $id ); ?></div>
			<p><?php echo esc_html( Copy::text( 'analysis.about' ) ); ?></p>
			<button class="button" type="button" data-command="run"><?php echo esc_html( Copy::text( 'analysis.run' ) ); ?></button>
			<button class="button" type="button" data-command="status"><?php echo esc_html( Copy::text( 'analysis.refresh' ) ); ?></button>
		</div>
		<?php
	}

	/**
	 * Render the latest completed snapshot and ignored items.
	 *
	 * @param int $id Post ID.
	 */
	private static function results( int $id ): void {
		if ( get_post_meta( $id, Worker::PENDING, true ) ) {
			echo '<p data-pending role="status">' . esc_html( Copy::text( 'analysis.pending' ) ) . '</p>';
			return;
		}
		$report = get_post_meta( $id, Worker::RESULT, true );
		if ( ! $report ) {
			echo '<p role="status">' . esc_html( Copy::text( 'analysis.start' ) ) . '</p>';
			return;
		}
		if ( empty( $report['checks'] ) ) {
			self::unavailable( 'analysis.unavailable' );
			return;
		}
		$ignored  = self::ignored( $id );
		$groups   = array( 'seo', 'readability', 'structure', 'ignored' );
		$warnings = count( array_filter( $report['checks'], static fn( $row ) => 'warning' === $row['severity'] && ! in_array( $row['id'], $ignored, true ) ) );
		$summary  = match ( $warnings ) {
			0 => Copy::text( 'analysis.zero' ),
			1 => Copy::text( 'analysis.one' ),
			default => sprintf( Copy::text( 'analysis.total' ), $warnings ),
		};
		echo '<p class="mrqseo-summary">';
		Feedback::status( $warnings ? 'warning' : 'pass' );
		echo esc_html( $summary ) . '</p>';
		echo '<p>' . esc_html( sprintf( Copy::text( 'analysis.last' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $report['time'] ) ) ) . '</p>';
		foreach ( $groups as $group ) {
			$label = Copy::text( 'analysis.' . $group );
			$rows  = array_filter(
				$report['checks'],
				static fn( $row ) => ( in_array( $row['id'], $ignored, true ) ? 'ignored' : $row['group'] ) === $group
			);
			if ( ! $rows ) {
				continue;
			}
			$restore = 'ignored' === $group;
			?>
			<details data-group="<?php echo esc_attr( $group ); ?>">
				<summary><strong><?php echo esc_html( $label ); ?></strong> (<?php echo absint( count( $rows ) ); ?>)</summary>
				<ul>
				<?php foreach ( $rows as $row ) : ?>
					<li data-severity="<?php echo esc_attr( $row['severity'] ); ?>">
						<?php
						$row = Report::describe( $row );
						Feedback::status( $restore ? 'ignored' : $row['severity'] );
						Feedback::parts( $row['message'], $row['why'], $row['hint'], 'warning' === $row['severity'] );
						if ( ! $restore && 'warning' === $row['severity'] ) {
							\FlagshipSEO\UX\Fixes::button( 'analysis-' . $row['id'], $id );
						}
						?>
						<button type="button" class="button-link" data-command="<?php echo $restore ? 'restore' : 'ignore'; ?>" data-check="<?php echo esc_attr( $row['id'] ); ?>"><?php echo $restore ? esc_html( Copy::text( 'analysis.restore' ) ) : esc_html( Copy::text( 'analysis.ignore' ) ); ?></button>
					</li>
				<?php endforeach; ?>
				</ul>
			</details>
			<?php
		}
	}

	/**
	 * Read per-post preferences independently from regenerated results.
	 *
	 * @param int $id Post ID.
	 */
	private static function ignored( int $id ): array {
		$stored = get_post_meta( $id, Worker::IGNORED, true );
		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * Explain why no page checks can be shown.
	 *
	 * @param string $id Copy entry for this outcome.
	 */
	private static function unavailable( string $id ): void {
		$copy = Copy::get( $id );
		echo '<div role="status">';
		Feedback::status( 'unknown' );
		Feedback::parts( $copy['label'], $copy['why'], $copy['fix'], true );
		echo '</div>';
	}

	/** Queue a refresh, retrieve status or toggle a known check for this post. */
	public static function request(): void {
		$id = isset( $_POST['post_id'] ) && is_string( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		check_ajax_referer( 'mrqseo_analysis_' . $id );
		$post = $id ? get_post( $id ) : null;
		if ( ! $post || ! current_user_can( 'edit_post', $id ) || ! is_post_type_viewable( $post->post_type ) ) {
			wp_send_json_error( null, 403 );
		}
		$command = isset( $_POST['command'] ) ? sanitize_key( wp_unslash( $_POST['command'] ) ) : '';
		if ( 'run' === $command ) {
			if ( ( is_post_publicly_viewable( $post ) || in_array( $post->post_status, array( 'draft', 'pending' ), true ) ) && '' === $post->post_password ) {
				Content_Source::expire( $post );
				if ( ! Worker::queue( $id ) ) {
					wp_send_json_error( null, 503 );
				}
			} else {
				ob_start();
				self::unavailable( 'analysis.restricted' );
				wp_send_json_success( ob_get_clean() );
			}
		} elseif ( in_array( $command, array( 'ignore', 'restore' ), true ) ) {
			$check  = isset( $_POST['check'] ) ? sanitize_key( wp_unslash( $_POST['check'] ) ) : '';
			$report = get_post_meta( $id, Worker::RESULT, true );
			if ( ! in_array( $check, array_column( $report['checks'] ?? array(), 'id' ), true ) ) {
				wp_send_json_error( null, 400 );
			}
			$ignored = array_diff( self::ignored( $id ), array( $check ) );
			if ( 'ignore' === $command ) {
				$ignored[] = $check;
			}
			update_post_meta( $id, Worker::IGNORED, array_values( $ignored ) );
		} elseif ( 'status' !== $command ) {
			wp_send_json_error( null, 400 );
		}
		ob_start();
		self::results( $id );
		wp_send_json_success( ob_get_clean() );
	}
}
