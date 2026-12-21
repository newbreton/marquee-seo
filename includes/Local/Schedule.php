<?php
/**
 * Local business locations.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Local;

/** Keep local wall times, including shifts that end after midnight. */
final class Schedule {
	/**
	 * Index weekly rows by weekday or special rows by exact date.
	 *
	 * @param mixed $rows Submitted rows.
	 * @param bool  $special Dated overrides.
	 */
	public static function clean( mixed $rows, bool $special = false ): array {
		$result = array();
		foreach ( is_array( $rows ) ? $rows : array() as $day => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			if ( $special ) {
				$day = $row['date'] ?? '';
				if ( ! is_string( $day ) || ! preg_match( '/^(\d{4})-(\d\d)-(\d\d)$/D', $day, $parts ) || ! checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ) {
					continue;
				}
			} elseif ( ! is_int( $day ) || $day < 0 || $day > 6 ) {
				continue;
			}
			$opens  = $row['opens'] ?? '';
			$closes = $row['closes'] ?? '';
			$time   = '/^(?:[01]\d|2[0-3]):[0-5]\d$/D';
			if ( in_array( $row['closed'] ?? false, array( '1', true, 1 ), true ) ) {
				$result[ $day ] = array( 'closed' => true );
			} elseif ( is_string( $opens ) && is_string( $closes ) && preg_match( $time, $opens ) && preg_match( $time, $closes ) && $opens !== $closes ) {
				$result[ $day ] = compact( 'opens', 'closes' );
			}
		}
		ksort( $result );
		return $result;
	}
}
