<?php
/**
 * Admin screens and actions for migration and spreadsheets.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Migration;

use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Mode;
use FlagshipSEO\UX\Navigation;
use FlagshipSEO\UX\Notices;

/** Renders the Tools tabs and handles import, undo and spreadsheet requests. */
final class Controls {

	/** Handle migration form submissions. */
	public static function submit(): void {
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			wp_die( esc_html( Copy::text( 'ui.denied' ) ), '', array( 'response' => 403 ) );
		}

		$op     = isset( $_POST['operation'] ) && is_string( $_POST['operation'] ) ? sanitize_key( wp_unslash( $_POST['operation'] ) ) : '';
		$source = isset( $_POST['source'] ) && is_string( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : '';
		$base   = Navigation::url( 'migration', 'tools' );

		$state = Importer::state();
		check_admin_referer( 'start' === $op ? 'mrqseo_migration_start_' . $source : 'mrqseo_migration_' . ( $state['token'] ?? '' ) );

		switch ( $op ) {
			case 'start':
				if ( ! Sources::is_active( $source ) ) {
					self::go( add_query_arg( 'migration', 'error', $base ) );
				}

				$replace = isset( $_POST['replace'] ) && is_string( $_POST['replace'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['replace'] ) );
				$token   = Importer::start( $source, $replace );

				self::go(
					add_query_arg(
						array(
							'source'    => $source,
							'migration' => false !== $token ? 'started' : 'error',
						),
						$base
					)
				);
				break;

			case 'resume':
				Importer::resume();
				self::go( $base );
				break;

			case 'cancel':
				Importer::cancel();
				self::go( $base );
				break;

			case 'undo':
				$ok = Importer::undo_last();
				self::go( add_query_arg( 'migration', $ok ? 'undone' : 'undo-failed', $base ) );
				break;

			default:
				self::go( $base );
				break;
		}
	}

	/** AJAX handler for migration progress. */
	public static function progress(): void {
		check_ajax_referer( 'mrqseo_migration_progress' );

		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			wp_send_json_error( null, 403 );
		}

		ob_start();
		self::progress_html( Importer::state() );
		wp_send_json_success( ob_get_clean() );
	}

	/** Suggest deactivating the old plugin after a completed import. */
	public static function notice(): void {
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			return;
		}

		$state = Importer::state();

		if ( ! is_array( $state ) || empty( $state['complete'] ) || ! empty( $state['cancelled'] ) || ! empty( $state['undone'] ) || empty( $state['source'] ) ) {
			return;
		}

		$source = (string) $state['source'];

		if ( ! Sources::is_active( $source ) ) {
			return;
		}

		$def = Sources::get( $source );

		if ( ! is_array( $def ) ) {
			return;
		}

		Notices::add(
			'migration-deactivate-' . sanitize_key( $source ),
			sprintf( Copy::text( 'migration.deactivate' ), $def['label'] ),
			'info',
			admin_url( 'plugins.php' )
		);
	}

	/**
	 * Render the progress section for AJAX polling.
	 *
	 * @param array|null $state Import state.
	 */
	public static function progress_html( ?array $state ): void {
		if ( ! is_array( $state ) ) {
			return;
		}

		$active = empty( $state['complete'] ) && empty( $state['failed'] );
		$total  = max( 0, (int) ( $state['total'] ?? 0 ) );
		$done   = min( $total, (int) ( $state['processed'] ?? 0 ) );

		echo '<section id="mrqseo-migration-progress" data-active="' . ( $active ? '1' : '0' ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'mrqseo_migration_progress' ) ) . '">';
		echo '<h2>' . esc_html( Copy::text( 'migration.running' ) ) . '</h2>';
		echo '<p role="status">' . esc_html( sprintf( Copy::text( 'migration.progress' ), $done, $total ) ) . '</p>';
		echo '<progress max="' . esc_attr( (string) max( 1, $total ) ) . '" value="' . esc_attr( (string) $done ) . '"></progress>';

		if ( ! empty( $state['failed'] ) ) {
			echo '<p role="alert">' . esc_html( Copy::text( 'migration.failed' ) ) . '</p>';
		}

		if ( empty( $state['complete'] ) ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'mrqseo_migration_' . $state['token'] );
			echo '<input type="hidden" name="action" value="mrqseo_migration" />';
			echo '<input type="hidden" name="operation" value="cancel" />';
			echo '<button type="submit" class="button">' . esc_html( Copy::text( 'migration.cancel' ) ) . '</button>';
			echo '</form>';

			if ( ! wp_next_scheduled( Importer::JOB, array( (string) ( $state['token'] ?? '' ) ) ) ) {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
				wp_nonce_field( 'mrqseo_migration_' . $state['token'] );
				echo '<input type="hidden" name="action" value="mrqseo_migration" />';
				echo '<input type="hidden" name="operation" value="resume" />';
				echo '<button type="submit" class="button">' . esc_html( Copy::text( 'migration.resume' ) ) . '</button>';
				echo '</form>';
			}
		}

		echo '</section>';
	}

	/**
	 * Render the migration tools panel.
	 *
	 * @param array $options Site settings.
	 */
	public static function render( array $options ): void {
		if ( isset( $options['modules']['migration'] ) && ! $options['modules']['migration'] ) {
			echo '<p>' . esc_html( Copy::text( 'ui.inactive' ) ) . '</p>';
			return;
		}

		$status = Navigation::param( 'migration' );

		if ( in_array( $status, array( 'undone', 'undo-failed', 'error' ), true ) ) {
			$key = match ( $status ) {
				'undone' => 'migration.undone',
				'error'  => 'migration.error',
				default  => 'migration.undo-failed',
			};
			$role = 'undone' === $status ? 'status' : 'alert';

			echo '<p role="' . esc_attr( $role ) . '">' . esc_html( Copy::text( $key ) ) . '</p>';
		}

		$state        = Importer::state();
		$source_param = Navigation::param( 'source' );

		if ( is_array( $state ) && empty( $state['complete'] ) ) {
			self::progress_html( $state );
			return;
		}

		if ( 'preview' === Navigation::param( 'step' ) && '' !== $source_param && Sources::is_active( $source_param ) ) {
			self::preview( $source_param );
			return;
		}

		if ( is_array( $state ) && ! empty( $state['complete'] ) && ( '' === $source_param || (string) ( $state['source'] ?? '' ) === $source_param ) ) {
			self::report( $state );
		}

		$active = Sources::active();

		if ( $active ) {
			foreach ( $active as $id => $def ) {
				echo '<p>' . esc_html( sprintf( Copy::text( 'migration.found' ), $def['label'] ) ) . '</p>';
				echo '<p><a class="button" href="' . esc_url(
					add_query_arg(
						array(
							'source' => $id,
							'step'   => 'preview',
						),
						Navigation::url( 'migration', 'tools' )
					)
				) . '">' . esc_html( Copy::text( 'migration.preview' ) ) . '</a></p>';
			}
		} elseif ( ! is_array( $state ) || empty( $state['complete'] ) ) {
			echo '<p>' . esc_html( Copy::text( 'migration.none' ) ) . '</p>';
		}
	}

	/**
	 * Render the migration completion report.
	 *
	 * @param array $state Import state.
	 */
	private static function report( array $state ): void {
		echo '<h2>' . esc_html( Copy::text( 'migration.report-title' ) ) . '</h2>';

		if ( ! empty( $state['undone'] ) ) {
			echo '<p role="status">' . esc_html( Copy::text( 'migration.undone' ) ) . '</p>';
		} else {
			echo '<p role="status">' . esc_html( Copy::text( empty( $state['cancelled'] ) ? 'migration.complete' : 'migration.stopped' ) ) . '</p>';
		}

		$counts  = is_array( $state['counts'] ?? null ) ? $state['counts'] : Importer::empty_counts();
		$skipped = (int) ( $counts['flagged'] ?? 0 ) + (int) ( $counts['redirects_skipped'] ?? 0 ) + (int) ( $counts['templates_skipped'] ?? 0 );

		echo '<ul>';
		printf( '<li>%s</li>', esc_html( sprintf( Copy::text( 'migration.report-imported' ), (int) ( $counts['values'] ?? 0 ) ) ) );
		printf( '<li>%s</li>', esc_html( sprintf( Copy::text( 'migration.report-kept' ), (int) ( $counts['kept'] ?? 0 ) ) ) );
		printf( '<li>%s</li>', esc_html( sprintf( Copy::text( 'migration.report-flagged' ), $skipped ) ) );
		printf( '<li>%s</li>', esc_html( sprintf( Copy::text( 'migration.report-redirects' ), (int) ( $counts['redirects'] ?? 0 ) ) ) );
		printf( '<li>%s</li>', esc_html( sprintf( Copy::text( 'migration.report-templates' ), (int) ( $counts['templates'] ?? 0 ) ) ) );
		echo '</ul>';

		if ( ! empty( $state['flags'] ) && is_array( $state['flags'] ) ) {
			echo '<h3>' . esc_html( Copy::text( 'migration.report-flags-title' ) ) . '</h3>';
			echo '<ul>';

			foreach ( array_slice( $state['flags'], 0, 50 ) as $flag ) {
				$field       = (string) ( $flag['field'] ?? '' );
				$field_label = self::field_label( $field );
				$post_id     = (int) ( $flag['post'] ?? 0 );

				if ( $post_id > 0 ) {
					$title = get_the_title( $post_id );

					if ( '' === trim( (string) $title ) ) {
						$title = sprintf( Copy::text( 'migration.untitled' ), $post_id );
					}

					$where = $title . ' (' . $field_label . ')';
				} else {
					$where = $field_label;
				}

				$reason = self::reason_text( (string) ( $flag['reason'] ?? '' ), (string) ( $flag['detail'] ?? '' ) );

				printf( '<li>%s</li>', esc_html( sprintf( Copy::text( 'migration.flag-line' ), $where, $reason ) ) );
			}

			echo '</ul>';
		}

		$undo = Importer::last_undo();

		if ( $undo && ( $undo['token'] ?? '' ) === ( $state['token'] ?? '' ) && empty( $state['undone'] ) ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'mrqseo_migration_' . $state['token'] );
			echo '<input type="hidden" name="action" value="mrqseo_migration" />';
			echo '<input type="hidden" name="operation" value="undo" />';
			echo '<button type="submit" class="button">' . esc_html( Copy::text( 'migration.undo' ) ) . '</button>';
			echo '</form>';
			echo '<p>' . esc_html( Copy::text( 'migration.undo-help' ) ) . '</p>';
		}

		if ( empty( $state['cancelled'] ) && empty( $state['undone'] ) && ! empty( $state['source'] ) && Sources::is_active( (string) $state['source'] ) ) {
			$def = Sources::get( (string) $state['source'] );

			if ( is_array( $def ) ) {
				echo '<p>' . esc_html( sprintf( Copy::text( 'migration.deactivate' ), $def['label'] ) ) . ' <a href="' . esc_url( admin_url( 'plugins.php' ) ) . '">' . esc_html( Copy::text( 'migration.plugins-link' ) ) . '</a></p>';
			}
		}
	}

	/**
	 * Render the migration preview for a source plugin.
	 *
	 * @param string $source_id Source identifier.
	 */
	private static function preview( string $source_id ): void {
		$def = Sources::get( $source_id );

		if ( ! is_array( $def ) ) {
			return;
		}

		echo '<h2>' . esc_html( sprintf( Copy::text( 'migration.preview-title' ), $def['label'] ) ) . '</h2>';
		echo '<p><a href="' . esc_url( Navigation::url( 'migration', 'tools' ) ) . '">' . esc_html( Copy::text( 'migration.back' ) ) . '</a></p>';

		$page      = max( 1, absint( Navigation::param( 'paged' ) ) );
		$posts     = Scanner::posts( $source_id, $page, 20 );
		$plan      = Templates::plan( $source_id, false );
		$redirects = Redirects::batch( $source_id, 0, 20 );

		echo '<p>' . esc_html( sprintf( Copy::text( 'migration.scan-count' ), (int) $posts['total'] ) ) . '</p>';

		$has_any = $posts['total'] > 0
			|| array_sum( $plan['counts'] ) > 0
			|| ! empty( $redirects['rows'] ) || empty( $redirects['done'] );

		if ( array_sum( $plan['counts'] ) > 0 ) {

			echo '<h3>' . esc_html( Copy::text( 'migration.templates-title' ) ) . '</h3>';
			echo '<table class="widefat striped">';
			echo '<thead><tr>';
			echo '<th>' . esc_html( Copy::text( 'migration.col-page' ) ) . '</th>';
			echo '<th>' . esc_html( Copy::text( 'migration.col-old' ) ) . '</th>';
			echo '<th>' . esc_html( Copy::text( 'migration.col-new' ) ) . '</th>';
			echo '<th>' . esc_html( Copy::text( 'migration.col-note' ) ) . '</th>';
			echo '</tr></thead><tbody>';

			foreach ( $plan['rows'] as $row ) {
				$slot = '' !== ( $row['context'] ?? '' ) ? Copy::text( 'migration.context-' . $row['context'] ) : (string) ( $row['name'] ?? '' );

				echo '<tr>';
				echo '<th scope="row">' . esc_html( $slot ) . '</th>';
				echo '<td>' . esc_html( (string) ( $row['source'] ?? '' ) ) . '</td>';
				echo '<td>' . esc_html( (string) ( $row['new'] ?? '' ) ) . '</td>';
				$flagged = ! empty( $row['flagged'] ) ? sprintf( Copy::text( 'migration.reason-token' ), implode( ', ', (array) $row['flagged'] ) ) : '';
				echo '<td>' . esc_html( self::note( (string) ( $row['outcome'] ?? '' ), $flagged ) ) . '</td>';
				echo '</tr>';
			}

			echo '</tbody></table>';
		}

		if ( ! empty( $redirects['rows'] ) ) {
			$list = $redirects;

			echo '<h3>' . esc_html( Copy::text( 'migration.redirects-title' ) ) . '</h3>';
			if ( empty( $redirects['done'] ) ) {
				echo '<p>' . esc_html( Copy::text( 'migration.redirect-sample' ) ) . '</p>';
			}
			echo '<table class="widefat striped">';
			echo '<thead><tr>';
			echo '<th>' . esc_html( Copy::text( 'migration.col-page' ) ) . '</th>';
			echo '<th>' . esc_html( Copy::text( 'migration.col-old' ) ) . '</th>';
			echo '<th>' . esc_html( Copy::text( 'migration.col-new' ) ) . '</th>';
			echo '<th>' . esc_html( Copy::text( 'migration.col-note' ) ) . '</th>';
			echo '</tr></thead><tbody>';

			foreach ( $list['rows'] as $row ) {
				$rule = is_array( $row['rule'] ?? null ) ? $row['rule'] : null;

				echo '<tr>';
				echo '<th scope="row">' . esc_html( (string) ( $row['source'] ?? '' ) ) . '</th>';
				echo '<td>' . esc_html( sprintf( '%s -> %s (%d)', (string) ( $row['source'] ?? '' ), (string) ( $row['target'] ?? '' ), (int) ( $row['code'] ?? 0 ) ) ) . '</td>';
				echo '<td>' . esc_html( null !== $rule ? sprintf( '%s -> %s (%d)', (string) ( $rule['source'] ?? '' ), (string) ( $rule['target'] ?? '' ), (int) ( $rule['code'] ?? 0 ) ) : '-' ) . '</td>';

				if ( null !== $rule ) {
					$note = Copy::text( ! empty( $rule['enabled'] ) ? 'migration.out-import' : 'migration.out-paused' );
					echo '<td>' . esc_html( $note ) . '</td>';
				} else {
					echo '<td>' . esc_html( self::redirect_reason( $row ) ) . '</td>';
				}

				echo '</tr>';
			}

			echo '</tbody></table>';
		}

		$list = $posts;
		if ( $list['total'] > 0 ) {
			echo '<h3>' . esc_html( Copy::text( 'migration.posts-title' ) ) . '</h3>';

			if ( empty( $list['rows'] ) ) {
				echo '<p>' . esc_html( Copy::text( 'migration.no-changes' ) ) . '</p>';
			} else {
				echo '<table class="widefat striped">';
				echo '<thead><tr>';
				echo '<th>' . esc_html( Copy::text( 'migration.col-page' ) ) . '</th>';
				echo '<th>' . esc_html( Copy::text( 'migration.col-field' ) ) . '</th>';
				echo '<th>' . esc_html( Copy::text( 'migration.col-old' ) ) . '</th>';
				echo '<th>' . esc_html( Copy::text( 'migration.col-new' ) ) . '</th>';
				echo '<th>' . esc_html( Copy::text( 'migration.col-note' ) ) . '</th>';
				echo '</tr></thead><tbody>';

				foreach ( $list['rows'] as $row ) {
					$items = array_values( $row['items'] );

					foreach ( $items as $i => $item ) {
						echo '<tr>';

						if ( 0 === $i ) {
							echo '<th scope="row" rowspan="' . esc_attr( (string) count( $items ) ) . '">' . esc_html( (string) ( $row['title'] ?? '' ) . ' (#' . absint( $row['post_id'] ) . ')' ) . '</th>';
						}

						$field = (string) ( $item['field'] ?? '' );

						echo '<td>' . esc_html( self::field_label( $field ) ) . '</td>';
						echo '<td>' . esc_html( (string) ( $item['old'] ?? '' ) ) . '</td>';

						$new = (string) ( $item['new'] ?? '' );

						if ( 'social_image' === $field && '' !== $new ) {
							$new_display = sprintf( Copy::text( 'migration.value-image' ), absint( $new ) );
						} elseif ( 'noindex' === $field && '1' === $new ) {
							$new_display = Copy::text( 'migration.value-noindex' );
						} elseif ( 'nofollow' === $field && '1' === $new ) {
							$new_display = Copy::text( 'migration.value-nofollow' );
						} else {
							$new_display = $new;
						}

						echo '<td>' . esc_html( $new_display ) . '</td>';

						$detail = 'flagged' === ( $item['outcome'] ?? '' ) ? self::reason_text( (string) ( $item['reason'] ?? '' ), (string) ( $item['detail'] ?? '' ) ) : '';
						echo '<td>' . esc_html( self::note( (string) ( $item['outcome'] ?? '' ), $detail ) ) . '</td>';

						echo '</tr>';
					}
				}

				echo '</tbody></table>';
			}

			if ( $list['pages'] > 1 ) {
				echo '<p>' . esc_html( sprintf( Copy::text( 'migration.showing' ), $list['page'], $list['pages'] ) ) . '</p>';

				if ( $list['page'] > 1 ) {
					$prev_url = add_query_arg(
						array(
							'source' => $source_id,
							'step'   => 'preview',
							'paged'  => $list['page'] - 1,
						),
						Navigation::url( 'migration', 'tools' )
					);
					echo '<a class="button" href="' . esc_url( $prev_url ) . '">' . esc_html( Copy::text( 'ui.previous' ) ) . '</a> ';
				}

				if ( $list['page'] < $list['pages'] ) {
					$next_url = add_query_arg(
						array(
							'source' => $source_id,
							'step'   => 'preview',
							'paged'  => $list['page'] + 1,
						),
						Navigation::url( 'migration', 'tools' )
					);
					echo '<a class="button" href="' . esc_url( $next_url ) . '">' . esc_html( Copy::text( 'ui.next' ) ) . '</a>';
				}
			}
		}

		if ( ! $has_any ) {
			echo '<p>' . esc_html( Copy::text( 'migration.no-changes' ) ) . '</p>';
			return;
		}

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'mrqseo_migration_start_' . $source_id );
		echo '<input type="hidden" name="action" value="mrqseo_migration" />';
		echo '<input type="hidden" name="operation" value="start" />';
		echo '<input type="hidden" name="source" value="' . esc_attr( $source_id ) . '" />';
		Field::render(
			'migration.replace',
			'checkbox',
			array(
				'name'  => 'replace',
				'value' => false,
			)
		);
		echo '<button type="submit" class="button button-primary">' . esc_html( Copy::text( 'migration.start' ) ) . '</button>';
		echo '</form>';
	}

	/**
	 * Render the CSV tools panel.
	 *
	 * @param array $options Site settings.
	 */
	public static function render_csv( array $options ): void {
		if ( isset( $options['modules']['migration'] ) && ! $options['modules']['migration'] ) {
			echo '<p>' . esc_html( Copy::text( 'ui.inactive' ) ) . '</p>';
			return;
		}

		$status = Navigation::param( 'csv' );

		if ( 'done' === $status ) {
			echo '<p role="status">' . esc_html( sprintf( Copy::text( 'migration.csv-done' ), absint( Navigation::param( 'rows' ) ), absint( Navigation::param( 'skipped' ) ) ) ) . '</p>';
		} elseif ( 'bad' === $status ) {
			$reason = Navigation::param( 'csv_reason' );

			$msg = match ( $reason ) {
				'size'   => Copy::text( 'migration.csv-bad-size' ),
				'rows'   => Copy::text( 'migration.csv-bad-rows' ),
				'header' => sprintf( Copy::text( 'migration.csv-bad-header' ), implode( ', ', Csv::COLUMNS ) ),
				default  => Copy::text( 'migration.csv-bad' ),
			};

			echo '<p role="alert">' . esc_html( $msg ) . '</p>';
		} elseif ( 'expired' === $status ) {
			echo '<p role="alert">' . esc_html( Copy::text( 'migration.csv-expired' ) ) . '</p>';
		}

		echo '<p>' . esc_html( Copy::text( 'migration.csv-intro' ) ) . '</p>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'mrqseo_migration_csv' );
		echo '<input type="hidden" name="action" value="mrqseo_migration_csv" />';
		echo '<input type="hidden" name="operation" value="export" />';
		echo '<button type="submit" class="button">' . esc_html( Copy::text( 'migration.csv-export' ) ) . '</button>';
		echo '</form>';
		echo '<p>' . esc_html( Copy::text( 'migration.csv-export-help' ) ) . '</p>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" enctype="multipart/form-data">';
		wp_nonce_field( 'mrqseo_migration_csv' );
		echo '<input type="hidden" name="action" value="mrqseo_migration_csv" />';
		echo '<input type="hidden" name="operation" value="preview" />';
		echo '<p><label for="mrqseo-migration-csv-file">' . esc_html( Copy::text( 'migration.csv-file' ) ) . '</label> ';
		echo '<input type="file" id="mrqseo-migration-csv-file" name="mrqseo_csv" accept=".csv,text/csv" required /></p>';
		echo '<p>' . esc_html( Copy::text( 'migration.csv-import-help' ) ) . '</p>';
		echo '<p>' . esc_html( sprintf( Copy::text( 'migration.csv-columns' ), implode( ', ', Csv::COLUMNS ) ) ) . '</p>';
		echo '<button type="submit" class="button">' . esc_html( Copy::text( 'migration.csv-import' ) ) . '</button>';
		echo '</form>';

		$pending = Csv::pending();

		if ( is_array( $pending ) && (int) ( $pending['created'] ?? 0 ) < time() - 1800 ) {
			Csv::clear_pending();
			echo '<p role="alert">' . esc_html( Copy::text( 'migration.csv-expired' ) ) . '</p>';
			return;
		}
		if ( is_array( $pending ) ) {
			$valid  = is_array( $pending['valid'] ?? null ) ? $pending['valid'] : array();
			$errors = is_array( $pending['errors'] ?? null ) ? $pending['errors'] : array();

			echo '<h3>' . esc_html( Copy::text( 'migration.csv-preview-title' ) ) . '</h3>';
			echo '<p>' . esc_html( sprintf( Copy::text( 'migration.csv-valid' ), count( $valid ) ) ) . '</p>';
			echo '<p>' . esc_html( sprintf( Copy::text( 'migration.csv-invalid' ), count( $errors ) ) ) . '</p>';

			if ( ! empty( $errors ) ) {
				echo '<table class="widefat striped">';
				echo '<thead><tr>';
				echo '<th>' . esc_html( Copy::text( 'migration.csv-col-row' ) ) . '</th>';
				echo '<th>' . esc_html( Copy::text( 'migration.csv-col-problem' ) ) . '</th>';
				echo '</tr></thead><tbody>';

				foreach ( array_slice( $errors, 0, 50 ) as $error ) {
					echo '<tr>';
					echo '<td>' . esc_html( (string) absint( $error['row'] ?? 0 ) ) . '</td>';
					echo '<td>' . esc_html( (string) ( $error['message'] ?? '' ) ) . '</td>';
					echo '</tr>';
				}

				echo '</tbody></table>';
			}

			if ( count( $valid ) > 20 ) {
				echo '<p>' . esc_html( Copy::text( 'migration.csv-sample' ) ) . '</p>';
			}
			$preview = Csv::preview( $valid, 20 );

			if ( ! empty( $preview ) ) {
				echo '<table class="widefat striped">';
				echo '<thead><tr>';
				echo '<th>' . esc_html( Copy::text( 'migration.col-page' ) ) . '</th>';
				echo '<th>' . esc_html( Copy::text( 'migration.col-field' ) ) . '</th>';
				echo '<th>' . esc_html( Copy::text( 'migration.col-old' ) ) . '</th>';
				echo '<th>' . esc_html( Copy::text( 'migration.col-new' ) ) . '</th>';
				echo '</tr></thead><tbody>';

				foreach ( $preview as $p_row ) {
					$changes = array_values( $p_row['changes'] );

					foreach ( $changes as $ci => $change ) {
						echo '<tr>';

						if ( 0 === $ci ) {
							echo '<th scope="row" rowspan="' . esc_attr( (string) count( $changes ) ) . '">' . esc_html( (string) ( $p_row['title'] ?? '' ) . ' (#' . absint( $p_row['id'] ) . ')' ) . '</th>';
						}

						echo '<td>' . esc_html( Copy::text( (string) ( $change['field'] ?? '' ) ) ) . '</td>';
						echo '<td>' . esc_html( (string) ( $change['old'] ?? '' ) ) . '</td>';
						echo '<td>' . esc_html( (string) ( $change['new'] ?? '' ) ) . '</td>';
						echo '</tr>';
					}
				}

				echo '</tbody></table>';
			}

			$token = (string) ( $pending['token'] ?? '' );

			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'mrqseo_migration_csv' );
			echo '<input type="hidden" name="action" value="mrqseo_migration_csv" />';
			echo '<input type="hidden" name="operation" value="import" />';
			echo '<input type="hidden" name="token" value="' . esc_attr( $token ) . '" />';
			echo '<p><label><input type="checkbox" name="replace" value="1" /> ' . esc_html( Copy::text( 'migration.csv-replace' ) ) . '</label></p>';
			echo '<button type="submit" class="button button-primary">' . esc_html( Copy::text( 'migration.csv-import-button' ) ) . '</button>';
			echo '</form>';

			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'mrqseo_migration_csv' );
			echo '<input type="hidden" name="action" value="mrqseo_migration_csv" />';
			echo '<input type="hidden" name="operation" value="cancel" />';
			echo '<input type="hidden" name="token" value="' . esc_attr( $token ) . '" />';
			echo '<button type="submit" class="button">' . esc_html( Copy::text( 'migration.csv-cancel' ) ) . '</button>';
			echo '</form>';
		}
	}

	/** Handle CSV form submissions. */
	public static function csv_submit(): void {
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) || ! Mode::advanced() ) {
			wp_die( esc_html( Copy::text( 'ui.denied' ) ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'mrqseo_migration_csv' );

		$op   = isset( $_POST['operation'] ) && is_string( $_POST['operation'] ) ? sanitize_key( wp_unslash( $_POST['operation'] ) ) : '';
		$base = Navigation::url( 'csv', 'tools' );

		switch ( $op ) {
			case 'export':
				Csv::export();
				return;

			case 'cancel':
				Csv::clear_pending();
				self::go( $base );
				break;

			case 'preview':
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.NonceVerification.Recommended -- Nonce verified above; the upload is validated below before parsing.
				$file = isset( $_FILES['mrqseo_csv'] ) && is_array( $_FILES['mrqseo_csv'] ) ? $_FILES['mrqseo_csv'] : null;

				if ( ! is_array( $file ) || ! isset( $file['tmp_name'], $file['error'], $file['size'] ) || UPLOAD_ERR_OK !== (int) $file['error'] || ! is_string( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
					self::go(
						add_query_arg(
							array(
								'csv'        => 'bad',
								'csv_reason' => 'read',
							),
							$base
						)
					);
				}

				if ( (int) $file['size'] > Csv::MAX_BYTES ) {
					self::go(
						add_query_arg(
							array(
								'csv'        => 'bad',
								'csv_reason' => 'size',
							),
							$base
						)
					);
				}

				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Uploaded CSV is parsed and validated below.
				$content = file_get_contents( $file['tmp_name'] );

				if ( false === $content ) {
					self::go(
						add_query_arg(
							array(
								'csv'        => 'bad',
								'csv_reason' => 'read',
							),
							$base
						)
					);
				}

				$parsed = Csv::read( $content );

				if ( '' !== ( $parsed['error'] ?? '' ) ) {
					self::go(
						add_query_arg(
							array(
								'csv'        => 'bad',
								'csv_reason' => sanitize_key( (string) $parsed['error'] ),
							),
							$base
						)
					);
				}

				$result = Csv::validate( is_array( $parsed['rows'] ?? null ) ? $parsed['rows'] : array() );

				Csv::store_pending(
					array(
						'token'   => wp_generate_uuid4(),
						'valid'   => $result['valid'],
						'errors'  => $result['errors'],
						'created' => time(),
					)
				);

				self::go( add_query_arg( 'csv', 'preview', $base ) );
				break;

			case 'import':
				$pending = Csv::pending();

				if ( ! is_array( $pending ) || (int) ( $pending['created'] ?? 0 ) < time() - 1800 ) {
					Csv::clear_pending();
					self::go( add_query_arg( 'csv', 'expired', $base ) );
				}

				$token = isset( $_POST['token'] ) && is_string( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';

				if ( ! is_string( $pending['token'] ?? null ) || ! hash_equals( $pending['token'], $token ) ) {
					self::go( add_query_arg( 'csv', 'expired', $base ) );
				}

				$replace = isset( $_POST['replace'] ) && is_string( $_POST['replace'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['replace'] ) );
				$result  = Csv::apply( is_array( $pending['valid'] ?? null ) ? $pending['valid'] : array(), $replace );

				Csv::clear_pending();

				self::go(
					add_query_arg(
						array(
							'csv'     => 'done',
							'rows'    => (int) $result['imported'],
							'skipped' => (int) $result['skipped'],
						),
						$base
					)
				);
				break;

			default:
				self::go( $base );
				break;
		}
	}

	/**
	 * Redirect and stop.
	 *
	 * @param string $url Destination.
	 */
	private static function go( string $url ): void {
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Translated field label.
	 *
	 * @param string $field Field key.
	 */
	private static function field_label( string $field ): string {
		$key   = 'migration.field-' . str_replace( '_', '-', $field );
		$label = Copy::text( $key );

		return '' !== $label ? $label : Copy::text( 'migration.field-redirect' );
	}

	/**
	 * Outcome note with optional detail.
	 *
	 * @param string $outcome Outcome key.
	 * @param string $detail  Extra note.
	 */
	private static function note( string $outcome, string $detail = '' ): string {
		$text = Copy::text( 'migration.out-' . $outcome );

		return '' !== $detail ? $text . ' ' . $detail : $text;
	}

	/**
	 * Format a reason message with optional detail.
	 *
	 * @param string $reason Reason copy key.
	 * @param string $detail Detail value.
	 */
	private static function reason_text( string $reason, string $detail = '' ): string {
		$text = '' !== $reason ? Copy::text( $reason ) : '';

		if ( '' === $text ) {
			$text = Copy::text( 'migration.reason-value' );
		}

		if ( '' !== $detail ) {
			$text = str_contains( $text, '%s' ) ? sprintf( $text, $detail ) : $text . ' ' . $detail;
		}

		return $text;
	}

	/**
	 * Format a redirect candidate reason.
	 *
	 * @param array $row Candidate row.
	 */
	private static function redirect_reason( array $row ): string {
		return self::reason_text( 'migration.reason-redirect-' . (string) ( $row['reason'] ?? 'value' ), (string) ( $row['detail'] ?? '' ) );
	}
}
