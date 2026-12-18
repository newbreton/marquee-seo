<?php
/**
 * Flagship SEO admin framework.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

/** Ordered walkthrough steps and automatic behavior descriptions. */
final class Wizard {
	/**
	 * Deferred step callbacks.
	 *
	 * @var array
	 */
	private static array $steps = array();

	/**
	 * Store a deferred wizard step, replacing the same ID deterministically.
	 *
	 * @param string   $id Step ID.
	 * @param int      $priority Lower numbers appear first.
	 * @param string   $title Translated heading.
	 * @param string   $intro Introductory copy.
	 * @param string   $what_we_do Explanation.
	 * @param callable $render Draw controls.
	 * @param callable $save Save validated input.
	 * @param callable $detect Inspect current state.
	 * @param callable $recommended Compute recommendation.
	 * @param bool     $skippable Whether optional.
	 * @param string   $why Reason to review this choice.
	 * @param bool     $ask Include on the short path.
	 * @throws \InvalidArgumentException If the definition is incomplete.
	 */
	public static function register_step( string $id, int $priority, string $title, string $intro, string $what_we_do, callable $render, callable $save, callable $detect, callable $recommended, bool $skippable, string $why = '', bool $ask = true ): void {
		if ( ! preg_match( '/^[a-z0-9_-]+$/D', $id ) || ! trim( $title ) || ! trim( $intro ) || ! trim( $what_we_do ) ) {
			throw new \InvalidArgumentException( 'Incomplete wizard step.' );
		}
		self::$steps[ $id ] = array(
			'why'         => $why,
			'ask'         => $ask,
			'id'          => $id,
			'priority'    => $priority,
			'title'       => $title,
			'intro'       => $intro,
			'what_we_do'  => $what_we_do,
			'render'      => $render,
			'save'        => $save,
			'detect'      => $detect,
			'recommended' => $recommended,
			'skippable'   => $skippable,
		);
	}

	/** Return stable priority order without executing callbacks. */
	public static function steps(): array {
		$steps = self::$steps;
		uasort( $steps, static fn( $a, $b ) => $a['priority'] <=> $b['priority'] );
		return $steps;
	}

	/**
	 * Descriptions keyed by feature.
	 *
	 * @var array
	 */
	private static array $automatic = array();

	/**
	 * Register a description and a live enabled check.
	 *
	 * @param string   $id Feature.
	 * @param string   $label Description.
	 * @param callable $enabled Check current settings.
	 */
	public static function automatic( string $id, string $label, callable $enabled ): void {
		self::$automatic[ $id ] = array( $label, $enabled );
	}

	/**
	 * Return every registered description with its live state.
	 *
	 * @param array $settings Current site.
	 * @return array Feature labels and active flags keyed by ID.
	 */
	public static function behaviors( array $settings ): array {
		$items = array();
		foreach ( self::$automatic as $id => list( $label, $enabled ) ) {
			$items[ $id ] = array(
				'label'  => $label,
				'active' => (bool) $enabled( $settings ),
			);
		}
		return $items;
	}

	/**
	 * Return descriptions for active features only.
	 *
	 * @param array $settings Current site.
	 */
	public static function active( array $settings ): array {
		$labels = array();
		foreach ( self::$automatic as $id => list($label, $enabled) ) {
			if ( $enabled( $settings ) ) {
				$labels[ $id ] = $label;
			}
		}
		return $labels;
	}
}
