<?php
/**
 * Health dashboard in the existing settings page.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Health;

use FlagshipSEO\UX\Copy;

use FlagshipSEO\UX\Feedback;
use FlagshipSEO\UX\Fixes;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Mode;

use FlagshipSEO\Settings;
use FlagshipSEO\Analysis\Report;
use FlagshipSEO\Analysis\Worker;

/** Render cached results and link to their owners. */
final class Dashboard {
	/**
	 * Link into an existing plugin tab.
	 *
	 * @param string $tab Tab name.
	 */
	public static function url( string $tab = 'health' ): string {
		return \FlagshipSEO\UX\Navigation::url( $tab );
	}

	/**
	 * Support an explicit legacy request for setup.
	 *
	 * @param array $settings Saved settings.
	 */
	public static function wizard( array $settings ): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view selection.
		return ! empty( $settings['modules']['health'] ) && isset( $_GET['setup'] ) && '1' === $_GET['setup'];
	}

	/** Is a check queued, processing or awaiting a continuation? */
	public static function pending(): bool {
		return wp_next_scheduled( Runner::JOB ) || get_option( Runner::STATE ) || Runner::running();
	}

	/**
	 * Report sitemap status in the setup form.
	 *
	 * @param mixed $report Latest snapshot.
	 */
	public static function sitemap_status( mixed $report ): string {
		$state  = get_option( Runner::STATE );
		$status = $state['checks']['sitemap']['severity'] ?? $report['checks']['sitemap']['severity'] ?? '';
		if ( ! $status ) {
			return Copy::text( 'health.no-list' );
		}
		return implode( ' ', self::explain( 'sitemap', $status ) );
	}

	/**
	 * Use current wording for both cached and new results.
	 *
	 * @param string $id Site check.
	 * @param string $severity Saved result.
	 */
	public static function explain( string $id, string $severity ): array {
		$copy = Copy::get( 'health.' . $id );
		if ( 'unknown' === $severity ) {
			$retry = 'robots' === $id ? Copy::text( 'health.retry-rules' ) : Copy::text( 'health.retry' );
			return array( $copy['label'] . '. ' . Copy::text( 'health.unknown' ), $copy['why'], $retry );
		}
		$good = 'pass' === $severity;
		return array( $good ? $copy['passed'] : $copy['help'], $good ? $copy['passedwhy'] : $copy['why'], $good ? Copy::text( 'health.keep' ) : $copy['fix'] );
	}

	/** Task name, relevant destination and corrective advice, in priority order. */
	public static function tasks(): array {
		$general = admin_url( 'options-general.php' );
		$front   = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
		$links   = array(
			'visibility' => admin_url( 'options-reading.php#blog_public' ),
			'homepage'   => admin_url( 'site-health.php' ),
			'robots'     => Checks::robots_url(),
			'sitemap'    => self::url( 'sitemaps' ),
			'https'      => $general . '#home',
			'duplicates' => self::url( 'diagnostics' ),
			'canonical'  => $front ? admin_url( 'post.php?post=' . $front . '&action=edit#mrqseo-editor' ) : $general . '#home',
			'identity'   => self::url( 'identity' ),
			'social'     => self::url( 'social' ),
			'titles'     => self::url( 'meta' ),
			'coverage'   => self::url( 'sitemaps' ),
			'content'    => self::url() . '#mrqseo-content-health',
			'images'     => admin_url( 'upload.php?mode=list&mrqseo_missing=1' ),
		);
		$tasks   = array();
		foreach ( $links as $id => $url ) {
			$key          = in_array( $id, Options::REVIEWS, true ) ? 'review-' . $id : $id;
			$tasks[ $id ] = array( Copy::text( 'health.' . $key ), $url );
		}
		return $tasks;
	}

	/**
	 * Open an authenticated command form outside the Settings API forms.
	 *
	 * @param string $command Action.
	 */
	public static function form( string $command ): void {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'mrqseo_health' ); ?>
			<input type="hidden" name="action" value="mrqseo_health">
			<input type="hidden" name="command" value="<?php echo esc_attr( $command ); ?>">
		<?php
	}

	/**
	 * Render setup or the saved dashboard.
	 *
	 * @param array  $settings Shared settings.
	 * @param array  $modules Module objects.
	 * @param string $view Routed tab or the original combined view.
	 */
	public static function render( array $settings, array $modules, string $view = '' ): void {
		$report  = get_option( Runner::REPORT, array() );
		$pending = self::pending();
		$wizard  = '' === $view ? self::wizard( $settings ) : 'wizard' === $view;
		?>
		<div class="mrqseo-health" data-health-nonce="<?php echo esc_attr( wp_create_nonce( 'mrqseo_health_status' ) ); ?>">
		<?php if ( $pending ) : ?>
			<p role="status" data-health-pending><?php echo esc_html( Copy::text( 'health.pending' ) ); ?></p>
		<?php elseif ( get_option( Runner::JOB . '_error' ) ) : ?>
			<p role="alert"><?php echo esc_html( Copy::text( 'health.error' ) ); ?></p>
		<?php endif; ?>
		<?php
		if ( $wizard ) {
			Wizard::render( $settings, $modules, $report );
			echo '</div>';
			return;
		}
		Field::intro( 'health' );
		$tasks = self::tasks();
		if ( empty( $settings['modules']['schema'] ) ) {
			$tasks['identity'][1] = admin_url( 'options-general.php#blogname' );
		}
		if ( empty( $settings['modules']['image-seo'] ) ) {
			$tasks['images'][1] = self::url( 'modules' ) . '#mrqseo-module-image-seo';
		}
		$checks = $report['checks'] ?? array();
		if ( 'checklist' === $view ) {
			self::checklist( $settings, $tasks, $checks );
			echo '</div>';
			return;
		}
		?>
		<section class="mrqseo-health-card mrqseo-health-summary">
			<div>
				<h2><?php echo esc_html( Copy::text( 'health.score' ) ); ?></h2>
				<?php if ( $report ) : ?>
					<?php
					$levels = array_column( $checks, 'severity' );
					foreach ( array( 'critical', 'warning', 'unknown', 'pass' ) as $level ) {
						if ( in_array( $level, $levels, true ) ) {
							Feedback::status( $level );
							break;
						}
					}
					?>
					<strong class="mrqseo-health-score"><?php echo absint( $report['score'] ); ?>/100</strong>
					<p><?php echo esc_html( Copy::text( 'health.score-help' ) ); ?></p>
					<?php
					/* translators: %s: last completed site scan time. */
					echo '<p>' . esc_html( sprintf( Copy::text( 'health.last' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $report['time'] ) ) ) . '</p>';
					?>
				<?php else : ?>
					<p><?php echo esc_html( Copy::text( 'health.waiting' ) ); ?></p>
				<?php endif; ?>
			</div>
			<div>
				<?php self::form( 'run' ); ?>
					<button class="button button-primary"><?php echo esc_html( Copy::text( 'health.run' ) ); ?></button>
				</form>
				<p><a href="<?php echo esc_url( self::url() ); ?>"><?php echo esc_html( Copy::text( 'health.refresh' ) ); ?></a></p>
				<a href="<?php echo esc_url( self::url( 'wizard' ) ); ?>"><?php echo esc_html( Copy::text( 'health.setup' ) ); ?></a>
			</div>
		</section>
		<?php
		if ( 'health' === $view && ! Mode::advanced() ) {
			self::simple( $report, $tasks );
			echo '</div>';
			return;
		}
		Fixes::button( 'health-duplicate-move' );
		foreach ( array( 'critical', 'warning', 'unknown', 'pass' ) as $level ) {
			$issues = array_filter( $checks, static fn( $item ) => $item['severity'] === $level );
			if ( ! $issues ) {
				continue;
			}
			$good = 'pass' === $level;
			echo '<section class="mrqseo-health-card" data-level="' . esc_attr( $level ) . '">';
			if ( $good ) {
				echo '<details><summary>' . esc_html( Copy::text( 'health.more' ) ) . '</summary>';
			}
			foreach ( $issues as $id => $issue ) {
				if ( ! isset( $tasks[ $id ] ) ) {
					continue;
				}
				list( $title, $url ) = $tasks[ $id ];
				echo '<h3>';
				Feedback::status( $level );
				echo esc_html( $title ) . '</h3>';
				list( $message, $why, $fix ) = self::explain( $id, $level );
				Feedback::parts( $message, $why, $fix, ! $good );
				if ( ! empty( $issue['detail'] ) ) {
					echo '<details><summary>' . esc_html( Copy::text( 'health.details' ) ) . '</summary><code>' . esc_html( $issue['detail'] ) . '</code></details>';
				}
				if ( ! $good ) {
					Fixes::button( 'health-' . $id );
					echo '<a class="button" href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a>';
				}
			}
			if ( $good ) {
				echo '</details>';
			}
			echo '</section>';
		}
		self::content( $report, $settings['modules'] );
		if ( '' === $view ) {
			self::checklist( $settings, $tasks, $checks );
		}
		echo '</div>';
	}

	/**
	 * Put at most three actionable items ahead of the short history.
	 *
	 * @param array $report Saved report.
	 * @param array $tasks Links to the responsible settings.
	 */
	private static function simple( array $report, array $tasks ): void {
		$checks = Checks::local() + ( $report['checks'] ?? array() );
		$items  = array();
		$links  = array();
		foreach ( array( 'critical', 'warning', 'unknown' ) as $level ) {
			foreach ( $checks as $id => $check ) {
				if ( $level !== $check['severity'] || ! isset( $tasks[ $id ] ) ) {
					continue;
				}
				$key  = 'health-' . $id;
				$item = array( $key, 0, self::explain( $id, $level ), $tasks[ $id ][1], $level );
				if ( Fixes::plan( $key ) ) {
					$items[] = $item;
				} else {
					$links[] = $item;
				}
			}
		}
		foreach ( array( 'sitemap', 'duplicate-move' ) as $name ) {
			$key  = 'health-' . $name;
			$plan = Fixes::plan( $key );
			if ( $plan && ! in_array( $key, array_column( $items, 0 ), true ) ) {
				$copy    = Copy::get( 'health.fix-' . $name );
				$items[] = array( $key, 0, array( $copy['label'], $copy['why'], $copy['fix'] ), '', 'warning' );
			}
		}
		foreach ( $report['issues'] ?? array() as $name => $issue ) {
			foreach ( $issue['examples'] as $post ) {
				$url = get_edit_post_link( $post, 'raw' );
				if ( ! $url || ! current_user_can( 'edit_post', $post ) || in_array( $name, (array) get_post_meta( $post, Worker::IGNORED, true ), true ) ) {
					continue;
				}
				$rows = get_post_meta( $post, Worker::RESULT, true )['checks'] ?? array();
				foreach ( $rows as $row ) {
					if ( $name !== $row['id'] || 'warning' !== $row['severity'] ) {
						continue;
					}
					$row  = Report::describe( $row );
					$key  = 'analysis-' . $name;
					$item = array( $key, $post, array( get_the_title( $post ) . ' — ' . $row['message'], $row['why'], $row['hint'] ), $url, 'warning' );
					if ( Fixes::plan( $key, $post ) ) {
						$items[] = $item;
					} else {
						$links[] = $item;
					}
					break 2;
				}
			}
			if ( count( $items ) >= 3 || count( $links ) >= 12 ) {
				break;
			}
		}
		$top = array_slice( array_merge( $items, $links ), 0, 3 );
		echo '<section class="mrqseo-health-card"><h2>' . esc_html( Copy::text( 'health.next-step' ) ) . '</h2>';
		if ( ! $top ) {
			echo '<p>' . esc_html( Copy::text( $report ? 'health.review-next' : 'health.waiting' ) ) . '</p>';
		}
		foreach ( $top as list( $key, $post, $parts, $url, $level ) ) {
			echo '<div class="mrqseo-next-fix">';
			Feedback::status( $level );
			Feedback::parts( $parts[0], $parts[1], $parts[2], true );
			if ( ! Fixes::button( $key, $post ) && $url ) {
				echo '<a class="button" href="' . esc_url( $url ) . '">' . esc_html( Copy::text( 'ui.review' ) ) . '</a>';
			}
			echo '</div>';
		}
		echo '<p><a href="' . esc_url( self::url( 'checklist' ) ) . '">' . esc_html( Copy::text( 'health.checklist' ) ) . '</a></p></section>';
		echo '<section class="mrqseo-health-card"><h2>' . esc_html( Copy::text( 'health.recent' ) ) . '</h2>';
		\FlagshipSEO\UX\Activity::table( true );
		echo '<a href="' . esc_url( self::url( 'activity' ) ) . '">' . esc_html( Copy::text( 'ui.activity' ) ) . '</a></section>';
	}

	/**
	 * Present warning counts and link only to posts editable by this user.
	 *
	 * @param array $report Aggregate snapshot.
	 * @param array $modules Active modules.
	 */
	private static function content( array $report, array $modules ): void {
		?>
		<section class="mrqseo-health-card" id="mrqseo-content-health">
			<h2><?php echo esc_html( Copy::text( 'health.content-title' ) ); ?></h2>
			<?php
			if ( empty( $modules['analysis'] ) || empty( $modules['editor'] ) ) {
				echo '<a href="' . esc_url( self::url( 'modules' ) ) . '">' . esc_html( Copy::text( 'health.enable' ) ) . '</a>';
			}
			if ( $report ) {
				/* translators: 1: affected posts, 2: analyzed posts, 3: unavailable posts. */
				echo '<p>' . esc_html( sprintf( Copy::text( 'health.counts' ), $report['affected'], $report['analyzed'], $report['unavailable'] ) ) . '</p>';
			}
			foreach ( $report['issues'] ?? array() as $key => $issue ) {
				$copy = Copy::get( 'analysis.' . $key );
				Feedback::status( 'warning' );
				$message = ( $copy['summary'] ?? Copy::text( 'analysis.generic' ) ) . ' ' . str_replace( '{n}', (string) absint( $issue['count'] ), Copy::text( 'health.affected' ) );
				$fix     = $copy['fix'] ?? Copy::text( 'analysis.generic-fix' );
				if ( in_array( $key, array( 'title-length', 'description-length', 'h1' ), true ) ) {
					$fix = Copy::text( 'health.review-' . $key );
				}
				Feedback::parts( $message, $copy['impact'] ?? $copy['why'] ?? Copy::text( 'analysis.generic-why' ), $fix, true );
				echo '<p>';
				foreach ( $issue['examples'] as $id ) {
					$url = get_edit_post_link( $id, 'raw' );
					if ( $url && current_user_can( 'edit_post', $id ) ) {
						Fixes::button( 'analysis-' . $key, $id );
						echo '<a href="' . esc_url( $url . '#mrqseo-editor' ) . '">' . esc_html( get_the_title( $id ) . ' #' . $id ) . '</a> ';
					}
				}
				echo '</p>';
			}
			?>
			<a href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>"><?php echo esc_html( Copy::text( 'health.posts' ) ); ?></a>
		</section>
		<?php
	}

	/**
	 * Separate observed results from persistent, manually completed reviews.
	 *
	 * @param array $settings Site settings.
	 * @param array $tasks Checklist labels and links.
	 * @param array $checks Cached check results.
	 */
	private static function checklist( array $settings, array $tasks, array $checks ): void {
		$done       = self::completed( $settings, $checks );
		$priorities = array(
			'critical' => 0,
			'warning'  => 1,
			'unknown'  => 2,
		);
		$rank       = static fn( $key ) => ! empty( $done[ $key ] ) ? 4 : ( $priorities[ $checks[ $key ]['severity'] ?? '' ] ?? 3 );
		uksort( $tasks, static fn( $a, $b ) => $rank( $a ) <=> $rank( $b ) );
		?>
		<form class="mrqseo-health-card" method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
			<?php settings_fields( Settings::OPTION ); ?>
			<h2><?php echo esc_html( Copy::text( 'health.tasks' ) ); ?></h2>
			<?php
			/* translators: 1: completed tasks, 2: total tasks. */
			echo '<p>' . esc_html( sprintf( Copy::text( 'health.progress' ), count( array_filter( $done ) ), count( $tasks ) ) ) . '</p>';
			foreach ( $tasks as $key => list( $title, $url ) ) {
				echo '<div class="mrqseo-task">';
				$complete = ! empty( $done[ $key ] );
				Feedback::status( $complete ? 'pass' : ( $checks[ $key ]['severity'] ?? 'info' ) );
				echo esc_html( Copy::text( $complete ? 'health.done' : 'health.todo' ) );
				$manual = in_array( $key, Options::REVIEWS, true );
				if ( $manual ) {
					Field::render(
						'health.review-' . $key,
						'checkbox',
						array(
							'name'   => Settings::OPTION . '[health][reviews][' . $key . ']',
							'value'  => $complete,
							'record' => true,
						)
					);
				}
				echo ' <a href="' . esc_url( $url ) . '">' . esc_html( $manual ? Copy::text( 'health.open' ) : $title ) . '</a>';
				if ( ! Mode::advanced() && in_array( $key, array( 'titles', 'duplicates', 'coverage' ), true ) ) {
					echo '<p>' . esc_html( Copy::text( 'health.advanced' ) ) . '</p>';
				}
				echo '</div>';
			}
			Field::render(
				'health.digest',
				'checkbox',
				array(
					'name'  => Settings::OPTION . '[health][digest]',
					'value' => $settings['health']['digest'],
				)
			);
			submit_button( Copy::text( 'health.save' ) );
			?>
		</form>
		<?php
	}

	/**
	 * Share checklist completion with the walkthrough.
	 *
	 * @param array $settings Current settings.
	 * @param array $checks Site checks.
	 */
	public static function completed( array $settings, array $checks ): array {
		$done           = $settings['health']['reviews'];
		$done['social'] = ! empty( $settings['social']['image'] ) && wp_attachment_is_image( $settings['social']['image'] );
		foreach ( $checks as $id => $check ) {
			$done[ $id ] = 'pass' === $check['severity'];
		}

		return $done;
	}
}
