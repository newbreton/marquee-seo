<?php
/**
 * Accessible check summaries.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

/** Keep labels visible even when icons and colors are unavailable. */
final class Feedback {
	/**
	 * Pair a decorative icon with a translated status.
	 *
	 * @param string $severity Stored result.
	 */
	public static function status( string $severity ): void {
		list( $icon, $key ) = match ( $severity ) {
			'critical' => array( 'warning', 'attention' ),
			'warning' => array( 'flag', 'better' ),
			'pass' => array( 'yes-alt', 'good' ),
			'unknown' => array( 'editor-help', 'unknown' ),
			'hint' => array( 'lightbulb', 'hint' ),
			'ignored' => array( 'hidden', 'ignored' ),
			default => array( 'info', 'info' ),
		};
		echo '<strong class="mrqseo-status"><span aria-hidden="true" class="dashicons dashicons-' . esc_attr( $icon ) . '"></span> ' . esc_html( Copy::text( 'ui.' . $key ) ) . '</strong> ';
	}

	/**
	 * Render a finding without mixing the observation with advice.
	 *
	 * @param string $message Observation.
	 * @param string $why Reader impact.
	 * @param string $hint Action.
	 * @param bool   $problem Needs a fix.
	 */
	public static function parts( string $message, string $why, string $hint, bool $problem ): void {
		echo '<dl class="mrqseo-parts">';
		foreach ( array(
			'found'                             => $message,
			'why-check'                         => $why,
			( $problem ? 'fix' : 'next-check' ) => $hint,
		) as $key => $text ) {
			echo '<dt>' . esc_html( Copy::text( 'ui.' . $key ) ) . '</dt><dd>' . esc_html( $text ) . '</dd>';
		}
		echo '</dl>';
	}
}
