<?php
/**
 * Broken links module.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\BrokenLinks\Checker;
use FlagshipSEO\BrokenLinks\Controls;
use FlagshipSEO\BrokenLinks\Rollback;
use FlagshipSEO\BrokenLinks\Slug;
use FlagshipSEO\Module;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Navigation;

/** Connect background broken link checks, fixes, rollback and the dashboard card. */
final class BrokenLinks implements Module {

	/** Module setting key. */
	public const ID = 'broken-links';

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
		return Copy::text( 'broken-links.switch' );
	}

	/** Register checks, rollback handlers and admin actions. */
	public function boot(): void {
		Rollback::register();
		Checker::register();
		Slug::register();
		$actions = array(
			'mrqseo_broken_check'        => 'check_request',
			'mrqseo_broken_fix'          => 'fix_request',
			'mrqseo_broken_slug_update'  => 'slug_update_request',
			'mrqseo_broken_slug_dismiss' => 'slug_dismiss_request',
		);
		foreach ( $actions as $action => $method ) {
			add_action( 'admin_post_' . $action, array( Controls::class, $method ) );
		}
	}

	/** Register the report tab and dashboard card. */
	public function register_pages(): void {
		Navigation::register_page(
			'links',
			'broken-links',
			'broken-links.page',
			static function ( array $options ): void {
				Controls::page( $options );
			}
		);
		Navigation::register_page(
			'dashboard',
			'broken-links-card',
			'broken-links.card',
			static function ( array $options ): void {
				Controls::dashboard( $options );
			}
		);
	}
}
