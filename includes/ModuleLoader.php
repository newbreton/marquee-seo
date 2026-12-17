<?php
/**
 * Feature module loading.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO;

/** Boots the modules enabled in the current site's settings. */
final class ModuleLoader {

	/**
	 * Registered modules available to the settings page and loader.
	 *
	 * @var list<Module>
	 */
	private array $modules;

	/**
	 * Remember the registered modules for boot and for the settings screen.
	 *
	 * @param Module ...$modules Registered modules.
	 */
	public function __construct( Module ...$modules ) {
		$this->modules = $modules;
	}

	/**
	 * List the registered modules in display order.
	 *
	 * @return list<Module> Registered modules.
	 */
	public function all(): array {
		return $this->modules;
	}

	/**
	 * Boot enabled modules.
	 *
	 * @param array<string, bool> $enabled Module states keyed by module ID.
	 */
	public function boot( array $enabled ): void {
		foreach ( $this->modules as $module ) {
			if ( true === ( $enabled[ $module->id() ] ?? false ) ) {
				$module->boot();
			}
		}
	}
}
