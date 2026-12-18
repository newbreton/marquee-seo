<?php
/**
 * AI discovery and bot visit module.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\Ai\Controls;
use FlagshipSEO\Ai\Dashboard;
use FlagshipSEO\Ai\Llms;
use FlagshipSEO\Ai\Log;
use FlagshipSEO\Ai\Options;
use FlagshipSEO\Ai\Robots;
use FlagshipSEO\Ai\Wizard;
use FlagshipSEO\Module;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Navigation;

/** Connect AI presets, virtual files, visit counts and setup question. */
final class AiDiscovery implements Module {

	/** Module setting key. */
	public const ID = 'ai-discovery';

	/**
	 * Use the main plugin file for asset URLs.
	 *
	 * @param string $file Main plugin file.
	 */
	public function __construct( private string $file ) {}

	/** Return the stable setting key. */
	public function id(): string {
		return self::ID;
	}

	/** Return the module label for the settings screen. */
	public function label(): string {
		return Copy::text( 'ai-discovery.switch' );
	}

	/** Register robots rules, virtual guide, visit counts, wizard step and assets. */
	public function boot(): void {
		add_filter( 'robots_txt', array( Robots::class, 'filter' ), 20, 2 );
		add_action( 'template_redirect', array( Llms::class, 'serve' ), 0 );
		Log::register();
		add_action( 'mrqseo_register_wizard_steps', array( Wizard::class, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	/** Load styles on plugin screens and the live preview script on this tab. */
	public function assets(): void {
		$screen = Navigation::screen();
		if ( '' === $screen ) {
			return;
		}
		$version = (string) ( get_file_data( $this->file, array( 'version' => 'Version' ) )['version'] ?? '0.9.0' );
		wp_enqueue_style( 'mrqseo-ai-discovery', plugins_url( 'assets/ai-discovery.css', $this->file ), array(), $version );
		if ( 'technical' !== $screen || 'ai-discovery' !== Navigation::current() ) {
			return;
		}
		wp_enqueue_script( 'mrqseo-ai-discovery', plugins_url( 'assets/ai-discovery.js', $this->file ), array(), $version, true );
		$data = array(
			'bots'    => self::script_bots(),
			'presets' => array(
				'search' => Options::defaults( 'search' ),
				'allow'  => Options::defaults( 'allow' ),
				'block'  => Options::defaults( 'block' ),
			),
			'comment' => Copy::text( 'ai-discovery.robots-comment' ),
		);
		wp_add_inline_script( 'mrqseo-ai-discovery', 'window.mrqseoAi = ' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * Ordered bot list for the editor preview script.
	 *
	 * @return list<array{id: string, agent: string, group: string}> Bots.
	 */
	private static function script_bots(): array {
		$bots = array();
		foreach ( Options::bots() as $id => $bot ) {
			$bots[] = array(
				'id'    => (string) $id,
				'agent' => $bot['agent'],
				'group' => $bot['group'],
			);
		}
		return $bots;
	}

	/** Register the AI tools settings tab and the dashboard visit card. */
	public function register_pages(): void {
		Navigation::register_page(
			'technical',
			'ai-discovery',
			'ai-discovery.page',
			static function ( array $options ): void {
				Controls::render( $options['ai-discovery'], (bool) $options['modules']['ai-discovery'] );
			}
		);
		Navigation::register_page(
			'dashboard',
			'ai-visits',
			'ai-discovery.card',
			static function ( array $options ): void {
				Dashboard::render( $options );
			}
		);
	}
}
