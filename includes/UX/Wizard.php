<?php
/**
 * Flagship SEO admin framework.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

/** Registration only. The current setup flow remains in Health. */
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
	 * @throws \InvalidArgumentException If the definition is incomplete.
	 */
	public static function register_step( string $id, int $priority, string $title, string $intro, string $what_we_do, callable $render, callable $save, callable $detect, callable $recommended, bool $skippable ): void {
		if ( ! preg_match( '/^[a-z0-9_-]+$/D', $id ) || ! trim( $title ) || ! trim( $intro ) || ! trim( $what_we_do ) ) {
			throw new \InvalidArgumentException( 'Incomplete wizard step.' );
		}
		self::$steps[ $id ] = array(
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
}
