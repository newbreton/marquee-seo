<?php
/**
 * Workspace settings.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Workspace;

/** Normalize the content workspace preferences. */
final class Options {
	/** Recommended number of months before a page is old. */
	public const DEFAULT_MONTHS = 12;

	/** Smallest allowed month value. */
	public const MIN_MONTHS = 1;

	/** Largest allowed month value. */
	public const MAX_MONTHS = 120;

	/**
	 * Normalize a stored or submitted workspace group.
	 *
	 * @param mixed $raw Saved values.
	 * @return array Normalized values.
	 */
	public static function settings( mixed $raw ): array {
		$raw = is_array( $raw ) ? $raw : array();
		return array(
			'months' => self::months( $raw['months'] ?? null ),
		);
	}

	/**
	 * Accept a bounded whole number of months, otherwise use the recommendation.
	 *
	 * @param mixed $value Submitted months.
	 */
	public static function months( mixed $value ): int {
		$months = filter_var(
			$value,
			FILTER_VALIDATE_INT,
			array(
				'options' => array(
					'min_range' => self::MIN_MONTHS,
					'max_range' => self::MAX_MONTHS,
				),
			)
		);
		return false === $months ? self::DEFAULT_MONTHS : $months;
	}
}
