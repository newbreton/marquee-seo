<?php
/**
 * Markdown delivery module.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\Head;
use FlagshipSEO\Markdown\Controls;
use FlagshipSEO\Markdown\Delivery;
use FlagshipSEO\Markdown\Links;
use FlagshipSEO\Module;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Navigation;

/** Serve an optional text-only copy of public pages. */
final class Markdown implements Module {

	/** Module setting key. */
	public const ID = 'markdown';

	/** Stable settings key. */
	public function id(): string {
		return self::ID;
	}

	/** Display name. */
	public function label(): string {
		return Copy::text( 'markdown.switch' );
	}

	/** Register delivery, negotiation and the alternate head link. */
	public function boot(): void {
		Delivery::register();
		Head::register( array( Links::class, 'render' ) );
	}

	/** Register the advanced settings tab. */
	public function register_pages(): void {
		Navigation::register_page(
			'technical',
			'markdown',
			'markdown.page',
			static function ( array $options ): void {
				Controls::page( $options );
			},
			'advanced'
		);
	}
}
