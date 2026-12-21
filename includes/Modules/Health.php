<?php
/**
 * Health module.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\UX\Copy;

use FlagshipSEO\UX\Navigation;

use FlagshipSEO\Background\Manager;
use FlagshipSEO\Health\Dashboard;
use FlagshipSEO\Health\Runner;
use FlagshipSEO\Module;
use FlagshipSEO\Settings;
use FlagshipSEO\Social\Options;

/** Connect admin actions and cron only while Health is enabled. */
final class Health implements Module {
	public const ID = 'health';

	/**
	 * Use the shared option and plugin asset root.
	 *
	 * @param Settings $settings Site settings.
	 * @param string   $file Plugin file.
	 */
	public function __construct( private Settings $settings, private string $file ) {}

	/** Module ID. */
	public function id(): string {
		return self::ID;
	}

	/** Module label. */
	public function label(): string {
		return Copy::text( 'health.switch' );
	}

	/** Register lifecycle and authenticated admin hooks. */
	public function boot(): void {
		$runner = new Runner( $this->settings );
		add_action( Runner::WEEKLY, array( $runner, 'weekly' ) );
		add_action( Runner::JOB, array( $runner, 'run' ), 10, 0 );
		add_action( 'admin_init', array( Runner::class, 'schedule' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_mrqseo_health', array( $this, 'submit' ) );
		add_action( 'wp_ajax_mrqseo_health_status', array( $this, 'status' ) );
		$stop = static function ( $previous, $updated ) {
			if ( empty( $updated['modules']['health'] ) ) {
				Runner::stop();
			}
		};
		add_action( 'update_option_' . Settings::OPTION, $stop, 10, 2 );
		add_action( 'add_option_' . Settings::OPTION, $stop, 10, 2 );
	}

	/**
	 * Reuse the sharing image picker even if Social is currently disabled.
	 *
	 * @param string $hook Admin screen.
	 */
	public function assets( string $hook ): void {
		$tab = Navigation::current();
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) || ! in_array( $tab, array( 'health', 'checklist' ), true ) ) {
			return;
		}
		$version = get_file_data( $this->file, array( 'version' => 'Version' ) )['version'];
		wp_enqueue_style( 'mrqseo-health', plugins_url( 'assets/health.css', $this->file ), array(), $version );
		wp_enqueue_script( 'mrqseo-health', plugins_url( 'assets/health.js', $this->file ), array(), $version, true );
	}

	/** Return saved progress only. No HTTP requests during AJAX. */
	public function status(): void {
		check_ajax_referer( 'mrqseo_health_status' );
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			wp_send_json_error( null, 403 );
		}
		$report = get_option( Runner::REPORT );
		wp_send_json_success(
			array(
				'pending' => Dashboard::pending(),
				'sitemap' => Dashboard::sitemap_status( $report ),
			)
		);
	}

	/** Handle signed setup and manual run buttons. */
	public function submit(): void {
		check_admin_referer( 'mrqseo_health' );
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			wp_die( esc_html( Copy::text( 'ui.denied' ) ), '', array( 'response' => 403 ) );
		}
		$command  = isset( $_POST['command'] ) ? sanitize_key( wp_unslash( $_POST['command'] ) ) : '';
		$settings = $this->settings->get();
		if ( 'finish' === $command ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html( Copy::text( 'ui.denied' ) ), '', array( 'response' => 403 ) );
			}
			$title    = isset( $_POST['site_title'] ) ? sanitize_text_field( wp_unslash( $_POST['site_title'] ) ) : '';
			$tagline  = isset( $_POST['tagline'] ) ? sanitize_text_field( wp_unslash( $_POST['tagline'] ) ) : '';
			$modules  = isset( $_POST['modules'] ) && is_array( $_POST['modules'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['modules'] ) ) : array();
			$image_id = isset( $_POST['image'] ) ? sanitize_text_field( wp_unslash( $_POST['image'] ) ) : '';
			$image    = Options::image_id( $image_id );
			if ( '' === $title || ! isset( $_POST['tagline'], $_POST['image'] ) || ! is_string( $_POST['tagline'] ) ||
				! is_string( $_POST['image'] ) || ! ctype_digit( $image_id ) || ( isset( $_POST['authors'] ) && ! in_array( $_POST['authors'], array( '0', '1' ), true ) ) ||
				array_diff_key( $settings['modules'], $modules ) || array_diff( $modules, array( '0', '1' ) ) ) {
				wp_die( esc_html( Copy::text( 'health.incomplete' ) ) );
			}
			if ( $image && $image !== $settings['social']['image'] && ( ! wp_attachment_is_image( $image ) || ! current_user_can( 'read_post', $image ) ) ) {
				wp_die( esc_html( Copy::text( 'health.picture' ) ) );
			}
			$settings['modules']         = array_intersect_key( $modules, $settings['modules'] );
			$settings['social']['image'] = $image;
			if ( isset( $_POST['authors'] ) ) {
				$settings['sitemaps']['authors'] = '1' === sanitize_key( wp_unslash( $_POST['authors'] ) );
			}
			$settings['health']['setup'] = true;
			$settings                    = $this->settings->sanitize( $settings );
			update_option( 'blogname', $title );
			update_option( 'blogdescription', $tagline );
			update_option( Settings::OPTION, $settings );
		} elseif ( 'skip' === $command ) {
			$settings['health']['setup'] = true;
			update_option( Settings::OPTION, $settings );
		} elseif ( 'run' !== $command ) {
			wp_die( esc_html( Copy::text( 'health.invalid' ) ) );
		}
		$enabled = $settings['modules'][ self::ID ];
		if ( $enabled && 'skip' !== $command && ! Manager::schedule( Runner::JOB ) ) {
			wp_die( esc_html( Copy::text( 'health.error' ) ) );
		}
		wp_safe_redirect( Dashboard::url( $enabled ? 'health' : 'modules' ) );
		exit;
	}

	/** Register admin navigation even when the feature is paused. */
	public function register_pages(): void {
		foreach ( array(
			'health'    => 'health.page',
			'checklist' => 'health.checklist',
			'wizard'    => 'ui.setup',
		) as $tab => $copy ) {
			Navigation::register_page(
				'wizard' === $tab ? 'tools' : 'dashboard',
				$tab,
				$copy,
				static function ( $options, $modules ) use ( $tab ) {
					if ( 'wizard' === $tab || $options['modules']['health'] ) {
						Dashboard::render( $options, $modules, $tab );
					} else {
						echo '<p><a href="' . esc_url( Navigation::url( 'modules' ) ) . '">' . esc_html( \FlagshipSEO\UX\Copy::text( 'ui.paused' ) ) . '</a></p>';
					}
					if ( 'health' === $tab ) {
						/** Display optional information cards on the main dashboard. */
						do_action( 'mrqseo_dashboard_cards', $options );
					}
				}
			);
		}
	}
}
