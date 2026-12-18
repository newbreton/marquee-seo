<?php
/**
 * Block editor module.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\Blocks\Controls;
use FlagshipSEO\Blocks\Registry;
use FlagshipSEO\Module;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Navigation;

/** Connect the block registry, shortcodes and admin controls. */
final class Blocks implements Module {

	/** Module setting key. */
	public const ID = 'blocks';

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
		return Copy::text( 'blocks.switch' );
	}

	/** Register blocks, shortcodes and content hooks. */
	public function boot(): void {
		( new Registry( $this->file ) )->boot();
	}

	/** Register the advanced Blocks tab under Content. */
	public function register_pages(): void {
		Navigation::register_page(
			'content',
			'blocks',
			'blocks.page',
			static function ( array $options ): void {
				Controls::render( $options['blocks'], (bool) $options['modules']['blocks'] );
			},
			'advanced'
		);
	}
}
