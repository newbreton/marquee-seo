<?php
/**
 * Automatic links module.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\AutoLinks\Applier;
use FlagshipSEO\AutoLinks\Controls;
use FlagshipSEO\Module;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Navigation;

/** Apply saved word rules to rendered content and provide an advanced preview. */
final class AutoLinks implements Module {

	/** Module setting key. */
	public const ID = 'auto-links';

	/** Stable settings key. */
	public function id(): string {
		return self::ID;
	}

	/** Display name. */
	public function label(): string {
		return Copy::text( 'auto-links.switch' );
	}

	/** Attach the render-time content filter only. */
	public function boot(): void {
		Applier::register();
	}

	/** Register the Advanced-only settings tab. */
	public function register_pages(): void {
		Navigation::register_page(
			'technical',
			'auto-links',
			'auto-links.page',
			static function ( array $options ): void {
				Controls::page( $options );
			},
			'advanced'
		);
	}
}
