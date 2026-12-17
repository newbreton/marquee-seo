<?php
/**
 * Feature module contract.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO;

/** A feature that a site administrator can enable or disable. */
interface Module {

	/** Return a stable, unique lowercase ID suitable for sanitize_key(). */
	public function id(): string;

	/** Return the translated label shown in settings. */
	public function label(): string;

	/** Register the feature's WordPress hooks. */
	public function boot(): void;
}
