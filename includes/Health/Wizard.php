<?php
/**
 * Guided site setup.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Health;

use FlagshipSEO\Background\Manager;
use FlagshipSEO\Settings;
use FlagshipSEO\UX\Activity;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Fixes;
use FlagshipSEO\UX\Navigation;
use FlagshipSEO\UX\Notices;
use FlagshipSEO\UX\Wizard as Registry;

/** Server-side walkthrough, independent of optional modules. */
final class Wizard {
	private const KEY = 'mrqseo_walkthrough';

	/** Keep setup available even when health checks are paused. */
	public static function boot(): void {
		add_action( 'mrqseo_register_wizard_steps', array( Steps::class, 'register' ) );
		add_action( 'admin_post_mrqseo_walkthrough', array( self::class, 'submit' ) );
		add_action(
			'admin_notices',
			static function () {
				if ( current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) && 'wizard' !== Navigation::current() && ! Settings::site()->get()['health']['setup'] ) {
					Notices::add( 'finish-setup', Copy::text( 'wizard.notice' ), 'info', Navigation::url( 'wizard' ) );
				}
			}
		);
		add_action(
			'admin_enqueue_scripts',
			static function () {
				if ( 'wizard' !== Navigation::current() || ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
					return;
				}
				$file    = dirname( __DIR__, 2 ) . '/flagship-seo.php';
				$version = get_file_data( $file, array( 'version' => 'Version' ) )['version'];
				wp_enqueue_style( 'mrqseo-health', plugins_url( 'assets/health.css', $file ), array(), $version );
				wp_enqueue_script( 'mrqseo-health', plugins_url( 'assets/health.js', $file ), array(), $version, true );
				if ( current_user_can( 'upload_files' ) ) {
					wp_enqueue_media();
				}
				wp_enqueue_script( 'mrqseo-social', plugins_url( 'assets/social.js', $file ), array( 'wp-i18n' ), $version, true );
				wp_set_script_translations( 'mrqseo-social', 'flagship-seo' );
			}
		);
	}

	/** Read only this user's current site, keeping the selected route stable across requests. */
	private static function state(): array {
		global $wpdb;
		$state = get_user_meta( get_current_user_id(), $wpdb->prefix . self::KEY, true );
		$route = is_array( $state ) ? ( $state['route'] ?? null ) : null;
		if (
			! is_array( $state ) ||
			! isset( $state['index'], $state['token'] ) ||
			! is_int( $state['index'] ) ||
			! is_string( $state['token'] ) ||
			'' === $state['token'] ||
			! is_array( $route ) ||
			! array_is_list( $route ) ||
			count( array_filter( $route, 'is_string' ) ) !== count( $route ) ||
			array_diff( $route, array_keys( Registry::steps() ) ) ||
			$state['index'] < -1 ||
			$state['index'] > count( $route )
		) {
			return array(
				'route' => array(),
				'index' => -1,
				'token' => 'start',
			);
		}
		return $state;
	}

	/**
	 * Bind each form to its saved position.
	 *
	 * @param array $state Saved progress.
	 */
	private static function nonce( array $state ): string {
		$id = $state['route'][ $state['index'] ] ?? '';
		return 'mrqseo_walkthrough_' . get_current_blog_id() . '_' . $state['token'] . '_' . $id;
	}

	/** End invalid requests without advancing. */
	private static function invalid(): void {
		wp_die( esc_html( Copy::text( 'wizard.invalid' ) ), '', array( 'response' => 400 ) );
	}

	/** Process exactly one navigation intent. */
	public static function submit(): void {
		global $wpdb;
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			wp_die( esc_html( Copy::text( 'ui.denied' ) ), '', array( 'response' => 403 ) );
		}
		$state = self::state();
		check_admin_referer( self::nonce( $state ) );
		$command = isset( $_POST['intent'] ) && is_string( $_POST['intent'] ) ? sanitize_key( wp_unslash( $_POST['intent'] ) ) : '';
		$steps   = Registry::steps();
		$id      = $state['route'][ $state['index'] ] ?? '';
		if ( ( 'again' === $command && count( $state['route'] ) === $state['index'] ) || ( 'back' === $command && 0 === $state['index'] ) ) {
			$state = array(
				'index' => -1,
				'route' => array(),
			);
		} elseif ( -1 === $state['index'] && in_array( $command, array( 'quick', 'guided' ), true ) ) {
			$quick          = 'quick' === $command;
			$state['route'] = array_keys( array_filter( $steps, static fn( $item ) => ! $quick || $item['ask'] ) );
			$state['index'] = 0;
			$state['quick'] = $quick;
		} elseif ( 'back' === $command && $state['index'] > 0 ) {
			--$state['index'];
		} elseif ( 'visibility' === $id && 'allow' === $command ) {
			if ( ! isset( $_POST['confirm'] ) || '1' !== $_POST['confirm'] || get_option( 'blog_public' ) || ! update_option( 'blog_public', '1' ) ) {
				self::invalid();
			}
			Activity::log( 'health', Copy::text( 'wizard.opened' ) );
		} elseif ( $id && in_array( $command, array( 'next', 'use', 'skip' ), true ) ) {
			$step = $steps[ $id ];
			if ( 'skip' === $command ) {
				if ( ! $step['skippable'] ) {
					self::invalid();
				}
			} else {
				$answers = isset( $_POST['answers'] ) && is_array( $_POST['answers'] ) ? map_deep( wp_unslash( $_POST['answers'] ), 'sanitize_textarea_field' ) : array();
				if ( array_filter( $answers, 'is_array' ) ) {
					self::invalid();
				}
				$values = 'use' === $command ? $step['recommended']() : $answers;
				if ( false === $step['save']( $values ) ) {
					self::invalid();
				}
			}
			++$state['index'];
		} else {
			self::invalid();
		}
		$next     = $state['route'][ $state['index'] ] ?? '';
		$finished = count( $state['route'] ) === $state['index'];
		if ( $finished ) {
			if ( ! empty( $state['quick'] ) ) {
				// Activation already applied recommended switches. Keep explicit overrides on repeat visits.
				foreach ( $steps as $step ) {
					if ( $step['ask'] ) {
						continue;
					}
					$defaults = $step['recommended']( true );
					if ( null !== $defaults && false === $step['save']( $defaults ) ) {
						self::invalid();
					}
				}
			}
			$s = Settings::site()->get();
			if ( empty( $s['health']['setup'] ) ) {
				$s['health']['setup'] = true;
				if ( ! update_option( Settings::OPTION, $s ) ) {
					self::invalid();
				}
			}
		}
		if ( ( in_array( $next, array( 'pages', 'scan' ), true ) || ( $finished && ! empty( $state['quick'] ) ) ) && Settings::site()->get()['modules']['health'] && ! Dashboard::pending() ) {
			Manager::schedule( Runner::JOB );
		}
		$state['token'] = wp_generate_uuid4();
		if ( ! update_user_meta( get_current_user_id(), $wpdb->prefix . self::KEY, $state ) ) {
			self::invalid();
		}
		wp_safe_redirect( Navigation::url( 'wizard' ) );
		exit;
	}

	/**
	 * Only Next validates the fields being edited.
	 *
	 * @param string $id Action.
	 * @param bool   $primary Emphasize main action.
	 */
	public static function button( string $id, bool $primary = false ): void {
		echo '<button class="button ' . ( $primary ? 'button-primary' : '' ) . '" type="submit" name="intent" value="' . esc_attr( $id ) . '" ' . ( 'next' === $id ? '' : 'formnovalidate' ) . '>' . esc_html( Copy::text( 'wizard.' . $id ) ) . '</button> ';
	}

	/**
	 * Draw the last saved position without advancing on a page view.
	 *
	 * @param array $settings Site settings.
	 * @param array $modules Available modules.
	 * @param array $report Latest completed report.
	 */
	public static function render( array $settings, array $modules, array $report ): void {
		$state = self::state();
		$index = $state['index'];
		$total = count( $state['route'] );
		$steps = Registry::steps();
		if ( $index >= 0 && $index < $total && ( ! isset( $state['route'][ $index ] ) || ! isset( $steps[ $state['route'][ $index ] ] ) ) ) {
			$state = array(
				'route' => array(),
				'index' => -1,
				'token' => 'start',
			);
			$index = -1;
			$total = 0;
		}
		echo '<section class="mrqseo-health-card mrqseo-walk" data-health-wizard><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( self::nonce( $state ) );
		echo '<input type="hidden" name="action" value="mrqseo_walkthrough">';
		if ( -1 === $index ) {
			echo '<h2>' . esc_html( Copy::text( 'wizard.welcome' ) ) . '</h2><p>' . esc_html( Copy::text( 'wizard.intro' ) ) . '</p>';
			foreach ( array(
				'quick'  => 'auto',
				'guided' => 'tour',
			) as $path => $description ) {
				echo '<div class="mrqseo-path">';
				self::button( $path, 'quick' === $path );
				echo '<p>' . esc_html( Copy::text( 'wizard.' . $description ) ) . '</p></div>';
			}
		} elseif ( $index === $total ) {
			self::finish( $settings, $report );
			self::button( 'again' );
		} else {
			$step = $steps[ $state['route'][ $index ] ];
			echo '<p>' . esc_html( Copy::text( 'wizard.progress' ) . ' ' . ( $index + 1 ) . ' / ' . $total ) . '</p><progress aria-label="' . esc_attr( Copy::text( 'wizard.progress' ) ) . '" max="' . absint( $total ) . '" value="' . absint( $index + 1 ) . '"></progress>';
			echo '<h2>' . esc_html( $step['title'] ) . '</h2>';
			foreach ( array(
				'what' => 'intro',
				'why'  => 'why',
				'do'   => 'what_we_do',
			) as $label => $key ) {
				echo '<h3>' . esc_html( Copy::text( 'wizard.' . $label ) ) . '</h3><p>' . esc_html( $step[ $key ] ? $step[ $key ] : $step['intro'] ) . '</p>';
			}
			$step['render']( $step['detect']() );
			echo '<div class="mrqseo-walk-actions">';
			self::button( 'next', true );
			self::button( 'back' );
			self::button( 'use' );
			if ( $step['skippable'] ) {
				self::button( 'skip' );
			}
			echo '</div>';
		}
		echo '</form></section>';
	}

	/**
	 * Read saved results only. A normal reload also works without JavaScript.
	 *
	 * @param string $id Check step.
	 */
	public static function results( string $id ): void {
		$report = get_option( Runner::REPORT, array() );
		echo '<div data-walk-results>';
		if ( Dashboard::pending() || ! $report ) {
			echo '<p role="status">' . esc_html( Copy::text( Dashboard::pending() ? 'wizard.waiting' : 'health.error' ) ) . '</p><a href="' . esc_url( Navigation::url( 'wizard' ) ) . '">' . esc_html( Copy::text( 'wizard.refresh' ) ) . '</a>';
		} elseif ( 'pages' === $id ) {
			$level = $report['checks']['sitemap']['severity'] ?? 'unknown';
			echo '<p role="status"><strong>' . esc_html(
				Copy::text(
					'wizard.' . match ( $level ) {
					'pass' => 'pass',
					'unknown' => 'unknown',
					default => 'fail',
					}
				)
			) . '</strong> ' . esc_html( Dashboard::sitemap_status( $report ) ) . '</p>';
		} else {
			echo '<h3>' . esc_html( Copy::text( 'wizard.score' ) . ' ' . absint( $report['score'] ) . ' / 100' ) . '</h3><h3>' . esc_html( Copy::text( 'wizard.first' ) ) . '</h3>';
			$checks = is_array( $report['checks'] ?? null ) ? $report['checks'] : array();
			$done   = Dashboard::completed( Settings::site()->get(), $checks );
			$manual = array_merge( Options::REVIEWS, array( 'social' ) );
			$count  = 0;
			foreach ( Dashboard::tasks() as $key => list($label, $url) ) {
				if ( in_array( $key, $manual, true ) ) {
					if ( ! empty( $done[ $key ] ) ) {
						continue;
					}
					$copy = Copy::get( 'health.' . ( in_array( $key, Options::REVIEWS, true ) ? 'review-' . $key : $key ) );
					$text = $label . ( ! empty( $copy['help'] ) ? ' ' . $copy['help'] : '' );
				} else {
					$level = is_array( $checks[ $key ] ?? null ) ? ( $checks[ $key ]['severity'] ?? 'unknown' ) : 'unknown';
					if ( 'pass' === $level ) {
						continue;
					}
					$text = implode( ' ', Dashboard::explain( $key, $level ) );
				}
				echo '<p>' . esc_html( $text ) . '</p>';
				if ( ! Fixes::button( 'health-' . $key ) ) {
					echo '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
				}
				if ( ++$count >= 3 ) {
					break;
				}
			}
			if ( ! $count ) {
				echo '<p>' . esc_html( Copy::text( 'wizard.empty' ) ) . '</p>';
			}
		}
		echo '</div>';
	}

	/**
	 * Summarize live automation and the same tasks used on the dashboard.
	 *
	 * @param array $settings Site preferences.
	 * @param array $report Last check.
	 */
	private static function finish( array $settings, array $report ): void {
		echo '<h2>' . esc_html( Copy::text( 'wizard.done' ) ) . '</h2>';
		$active = Registry::active( $settings );
		$tasks  = Dashboard::tasks();
		$checks = Checks::local() + ( $report['checks'] ?? array() );
		$done   = Dashboard::completed( $settings, $checks );
		$todo   = array();
		foreach ( $tasks as $key => list($title, $url) ) {
			if ( empty( $done[ $key ] ) ) {
				$todo[] = $title;
			}
		}
		foreach ( array(
			'active' => $active,
			'todo'   => $todo,
		) as $section => $items ) {
			echo '<h3>' . esc_html( Copy::text( 'wizard.' . $section ) ) . '</h3><ul class="ul-disc">';
			foreach ( $items ? $items : array( Copy::text( 'active' === $section ? 'wizard.none' : 'wizard.empty' ) ) as $item ) {
				echo '<li>' . esc_html( $item ) . '</li>';
			}
			echo '</ul>';
		}
		echo '<p><a class="button button-primary" href="' . esc_url( Navigation::url( $settings['modules']['health'] ? 'checklist' : 'modules' ) ) . '">' . esc_html( Copy::text( 'wizard.step' ) ) . '</a></p>';
	}
}
