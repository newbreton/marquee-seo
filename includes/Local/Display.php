<?php
/**
 * Local business locations.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Local;

use FlagshipSEO\UX\Copy;

/** Present the same public records to visitors and search engines. */
final class Display {
	/** Render the Locations block or shortcode. */
	public static function render(): string {
		global $wp_locale;
		$html = '';
		$spec = require dirname( __DIR__, 2 ) . '/data/local.php';
		foreach ( Locations::published() as $post ) {
			$data    = Locations::details( $post->ID );
			$html   .= '<section class="mrqseo-location"><h3>' . esc_html( $post->post_title ) . '</h3>';
			$address = array_intersect_key( $data, $spec['address'] );
			if ( $address ) {
				$html .= '<p>' . esc_html( implode( ', ', $address ) ) . '</p>';
			}
			$html .= '<dl>';
			foreach ( $spec['contact'] as $key => $property ) {
				if ( isset( $data[ $key ] ) && '' !== $data[ $key ] ) {
					$html .= '<dt>' . esc_html( Copy::text( 'local.' . $key ) ) . '</dt><dd>' . esc_html( $data[ $key ] ) . '</dd>';
				}
			}
			$html .= '</dl>';
			foreach ( array(
				'weekly'  => 'hours',
				'special' => 'special',
			) as $group => $label ) {
				if ( empty( $data[ $group ] ) ) {
					continue;
				}
				$html .= '<h4>' . esc_html( Copy::text( 'local.' . $label ) ) . '</h4><dl>';
				foreach ( $data[ $group ] as $day => $row ) {
					$title = 'weekly' === $group ? $wp_locale->get_weekday( ( $day + 1 ) % 7 ) : $day;
					$hours = ! empty( $row['closed'] ) ? Copy::text( 'local.closed' ) : $row['opens'] . ' – ' . $row['closes'];
					$html .= '<dt>' . esc_html( $title ) . '</dt><dd>' . esc_html( $hours ) . '</dd>';
				}
				$html .= '</dl>';
			}
			$html .= '</section>';
		}
		return $html;
	}

	/**
	 * Extend the existing homepage graph only when locations are public.
	 *
	 * @param array $site Site description.
	 */
	public static function graph( array $site ): array {
		$items = Locations::published();
		if ( ! $items ) {
			return $site;
		}
		$context = $site['@context'];
		unset( $site['@context'] );
		$graph = array( $site );
		$spec  = require dirname( __DIR__, 2 ) . '/data/local.php';
		foreach ( $items as $post ) {
			$data = Locations::details( $post->ID );
			$node = array(
				'@type' => 'LocalBusiness',
				'@id'   => home_url( '/#mrqseo-location-' . $post->ID ),
				'name'  => $post->post_title,
			);
			foreach ( $spec['contact'] as $key => $property ) {
				if ( '' !== ( $data[ $key ] ?? '' ) ) {
					$node[ $property ] = $data[ $key ];
				}
			}
			foreach ( $spec['address'] as $key => $property ) {
				if ( '' !== ( $data[ $key ] ?? '' ) ) {
					$node['address']['@type']     = 'PostalAddress';
					$node['address'][ $property ] = $data[ $key ];
				}
			}
			if ( isset( $data['latitude'], $data['longitude'] ) ) {
				$node['geo'] = array(
					'@type'     => 'GeoCoordinates',
					'latitude'  => (float) $data['latitude'],
					'longitude' => (float) $data['longitude'],
				);
			}
			foreach ( array(
				'weekly'  => 'openingHoursSpecification',
				'special' => 'specialOpeningHoursSpecification',
			) as $group => $property ) {
				foreach ( $data[ $group ] ?? array() as $day => $row ) {
					$hours = array(
						'@type'  => 'OpeningHoursSpecification',
						'opens'  => $row['opens'] ?? '00:00',
						'closes' => $row['closes'] ?? '00:00',
					);
					if ( 'weekly' === $group ) {
						$hours['dayOfWeek'] = $spec['days'][ $day ];
					} else {
						$hours['validFrom']    = $day;
						$hours['validThrough'] = $day;
					}
					$node[ $property ][] = $hours;
				}
			}
			$graph[] = $node;
		}
		return array(
			'@context' => $context,
			'@graph'   => $graph,
		);
	}
}
