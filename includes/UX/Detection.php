<?php
/**
 * Guided setup and reversible recommendations.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

use FlagshipSEO\Modules\Schema;
use FlagshipSEO\Settings;

/** Site-specific recommendations. A stored switch always wins. */
final class Detection {
	public const STATE = 'mrqseo_recommendations';

	/**
	 * During setup the enabling code records its own undo entries.
	 *
	 * @var bool
	 */
	private static bool $writing = false;

	/** Is this an automatic module change? */
	public static function writing(): bool {
		return self::$writing;
	}

	/**
	 * Registered module tests.
	 *
	 * @var array
	 */
	private static array $tests = array();

	/**
	 * Add a test without needing to boot the feature first.
	 *
	 * @param callable $condition Local, inexpensive check.
	 * @param string   $id Module key.
	 * @param string   $reason Translated explanation.
	 */
	public static function register( callable $condition, string $id, string $reason ): void {
		if ( $id && sanitize_key( $id ) === $id && trim( $reason ) ) {
			self::$tests[ $id ] = array( $condition, $reason );
		}
	}

	/** Discover supported WordPress features on setup and upgrade. */
	private static function defaults(): void {
		$content = static fn() => post_type_exists( 'post' ) || post_type_exists( 'page' );
		$site    = static fn() => '' !== home_url();
		foreach ( array(
			'editor'            => $content,
			'blocks'            => $content,
			'ai-discovery'      => $site,
			'internal-links'    => $content,
			'broken-links'      => $content,
			'analysis'          => $content,
			'meta'              => $content,
			'social'            => $content,
			'image-seo'         => static fn() => post_type_exists( 'attachment' ),
			'sitemaps'          => static fn() => function_exists( 'get_sitemap_url' ),
			'health'            => static fn() => function_exists( 'wp_schedule_event' ),
			'search-appearance' => static fn() => function_exists( 'wp_robots' ),
			'schema'            => $site,
			'cleanup'           => $site,
			'redirects'         => $site,
			'workspace'         => $content,
			'migration'         => $content,
			'woocommerce'       => static fn() => \FlagshipSEO\Woo\Options::active(),
			'seo-conflicts'     => static fn() => function_exists( 'get_option' ),
		) as $id => $condition ) {
			if ( ! isset( self::$tests[ $id ] ) ) {
				self::register( $condition, $id, Copy::text( $id . '.switch' ) . ' — ' . ( Copy::get( $id . '.switch' )['help'] ?? '' ) );
			}
		}
		do_action( 'mrqseo_register_detections' );
	}

	/** Initialize this site only. Older sites keep all explicit switches. */
	public static function setup(): void {
		// Schema reads this on every page. Avoid a missing-option query on new sites.
		if ( false === get_option( 'mrqseo_profile', false ) ) {
			add_option( 'mrqseo_profile', array(), '', true );
		}
		$old      = get_option( Settings::OPTION, false );
		$defaults = Settings::site()->defaults();
		$stored   = is_array( $old['modules'] ?? null ) ? $old['modules'] : array();
		$missing  = array_diff_key( $defaults['modules'], $stored );
		$state    = get_option( self::STATE, array() );
		$missing += array_intersect_key( $defaults['modules'], $state['pending'] ?? array() );
		if ( ! $missing && $state ) {
			return;
		}
		if ( ! $state ) {
			$state = array(
				'identity' => Schema::values() + array(
					'icon'     => absint( get_option( 'site_icon' ) ),
					'multiple' => is_multi_author(),
				),
				'enabled'  => array(),
			);
		}
		self::defaults();
		$next    = false === $old ? $defaults : Settings::site()->get();
		$enabled = array();
		foreach ( $missing as $id => $default ) {
			if ( ! isset( self::$tests[ $id ] ) ) {
				continue;
			}
			if ( call_user_func( self::$tests[ $id ][0] ) ) {
				unset( $state['pending'][ $id ] );
				$next['modules'][ $id ] = true;
				$enabled[ $id ]         = true;
			} else {
				$next['modules'][ $id ]  = false;
				$state['pending'][ $id ] = true;
			}
		}
		if ( false === $old ) {
			if ( ! add_option( Settings::OPTION, $next ) ) {
				return;
			}
			Activity::log( 'cleanup', Copy::text( 'cleanup.applied' ), 'settings_group', Changes::context( array( 'cleanup' => \FlagshipSEO\Cleanup\Rules::settings( null ) ), array( 'cleanup' => $next['cleanup'] ) ) );
		} elseif ( $missing && $next !== $old ) {
			self::$writing = true;
			try {
				if ( ! update_option( Settings::OPTION, $next ) ) {
					return;
				}
			} finally {
				self::$writing = false;
			}
		}
		foreach ( $enabled as $id => $flag ) {
			Activity::log(
				$id,
				Copy::text( 'ui.auto' ),
				'module',
				array(
					'key'    => $id,
					'before' => false,
					'after'  => true,
				)
			);
		}
		$state['enabled'] += $enabled;
		update_option( self::STATE, $state, false );
	}

	/** Run only on an administrator's visit, including a newly provisioned network site. */
	public static function admin(): void {
		if ( current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) && ! wp_doing_ajax() && ! is_network_admin() && ! wp_doing_cron() ) {
			self::setup();
		}
	}

	/** Use one dismissible slot for all recommendations. */
	public static function notice(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) || ( ! Navigation::screen() && ! ( $screen && 'plugins' === $screen->base ) ) ) {
			return;
		}
		$state  = get_option( self::STATE, array() );
		$ids    = array_intersect_key( $state['enabled'] ?? array(), array_filter( Settings::site()->get()['modules'] ) );
		$notice = 'automatic-features';
		if ( isset( $ids['woocommerce'] ) ) {
			if ( ! \FlagshipSEO\Woo\Options::active() ) {
				unset( $ids['woocommerce'] );
			} else {
				$notice = 'automatic-features-shop';
				$hidden = get_user_meta( get_current_user_id(), Notices::key(), true );
				if ( ! empty( $hidden['automatic-features'] ) ) {
					$ids = array( 'woocommerce' => true );
				}
			}
		}
		if ( $ids ) {
			self::defaults();
			$items = array_map( static fn( $row ) => $row[1], array_intersect_key( self::$tests, $ids ) );
			if ( $items ) {
				Notices::add( $notice, Copy::text( 'ui.detected' ), 'info', '', $items );
			}
		}
	}

	/**
	 * Stop treating a manually changed switch as automatic.
	 *
	 * @param string $id Module key.
	 */
	public static function forget( string $id ): void {
		$state = get_option( self::STATE, array() );
		if ( isset( $state['enabled'][ $id ] ) || isset( $state['pending'][ $id ] ) ) {
			unset( $state['enabled'][ $id ], $state['pending'][ $id ] );
			update_option( self::STATE, $state, false );
		}
	}

	/** Disable only a currently recommended feature. */
	public static function disable(): void {
		$id = isset( $_POST['module'] ) ? sanitize_key( wp_unslash( $_POST['module'] ) ) : '';
		check_admin_referer( 'mrqseo_disable_' . $id );
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) || empty( get_option( self::STATE )['enabled'][ $id ] ) ) {
			wp_die( esc_html( Copy::text( 'ui.denied' ) ) );
		}
		$options                   = Settings::site()->get();
		$options['modules'][ $id ] = false;
		update_option( Settings::OPTION, $options );
		wp_safe_redirect( Navigation::url( 'modules' ) );
		exit;
	}
}
