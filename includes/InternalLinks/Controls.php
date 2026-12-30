<?php
/**
 * Internal link dashboard card and report tabs.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\InternalLinks;

use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Navigation;

/** Render the plain dashboard card and the basic and advanced reports. */
final class Controls {

	/**
	 * Only show definitive counts and lists for a complete index.
	 *
	 * @param array  $settings Plugin settings.
	 * @param string $view Dashboard, basic or advanced report.
	 */
	private static function load( array $settings, string $view ): ?array {
		if ( empty( $settings['modules']['internal-links'] ) ) {
			echo '<p><a href="' . esc_url( Navigation::url( 'modules' ) ) . '">' . esc_html( Copy::text( 'ui.paused' ) ) . '</a></p>';
			return null;
		}
		$data = 'dashboard' === $view ? Totals::read() : Reports::data( 'advanced' === $view );
		if ( null === $data || $data['partial'] ) {
			echo '<p>' . esc_html( Copy::text( 'internal-links.partial' ) ) . '</p>';
			if ( 'dashboard' === $view ) {
				echo '<a href="' . esc_url( Navigation::url( 'internal-links' ) ) . '">' . esc_html( Copy::text( 'internal-links.card-link' ) ) . '</a>';
			} elseif ( 'page' === $view ) {
				self::export_button();
				return null;
			}
		}
		return $data;
	}

	/**
	 * Render the dashboard card.
	 *
	 * @param array $settings Full plugin settings.
	 */
	public static function dashboard( array $settings ): void {
		$data = self::load( $settings, 'dashboard' );
		if ( null === $data ) {
			return;
		}
		$link = Navigation::url( 'internal-links' );
		echo '<section class="mrqseo-internal-card">';
		echo '<h2>' . esc_html( Copy::text( 'internal-links.card' ) ) . '</h2>';
		echo '<p>' . esc_html( Copy::text( 'internal-links.card-intro' ) ) . '</p>';
		foreach ( array(
			'card-orphans' => 'orphans',
			'card-few'     => 'few',
		) as $label => $key ) {
			echo '<div class="mrqseo-internal-stat"><p><strong>' . esc_html( Copy::text( 'internal-links.' . $label ) ) . '</strong></p>';
			echo '<p class="mrqseo-internal-count">' . esc_html( sprintf( Copy::text( 'internal-links.count' ), $data[ $key ] ) ) . '</p>';
			echo '<p><a class="button" href="' . esc_url( $link ) . '">' . esc_html( Copy::text( 'internal-links.card-link' ) ) . '</a></p></div>';
		}
		echo '<p class="description">' . esc_html( Copy::text( 'internal-links.card-note' ) ) . '</p></section>';
	}

	/**
	 * Render the report for pages with no or few links to them.
	 *
	 * @param array $settings Full plugin settings.
	 */
	public static function page( array $settings ): void {
		$data = self::load( $settings, 'page' );
		if ( null === $data ) {
			return;
		}
		echo '<h2>' . esc_html( Copy::text( 'internal-links.card-orphans' ) ) . '</h2>';
		echo '<p>' . esc_html( Copy::text( 'internal-links.orphans-intro' ) ) . '</p>';
		self::list_pages( $data['orphans'] );
		echo '<h2>' . esc_html( Copy::text( 'internal-links.card-few' ) ) . '</h2>';
		echo '<p>' . esc_html( Copy::text( 'internal-links.few-intro' ) ) . '</p>';
		self::list_pages( $data['few'] );
		self::export_button();
	}

	/**
	 * Render the advanced link reports.
	 *
	 * @param array $settings Full plugin settings.
	 */
	public static function advanced( array $settings ): void {
		$data = self::load( $settings, 'advanced' );
		if ( null === $data ) {
			return;
		}
		echo '<h2>' . esc_html( Copy::text( 'internal-links.advanced' ) ) . '</h2>';
		echo '<h3>' . esc_html( Copy::text( 'internal-links.repeated-title' ) ) . '</h3>';
		echo '<p>' . esc_html( Copy::text( 'internal-links.repeated-intro' ) ) . '</p>';
		if ( ! $data['repeated'] ) {
			echo '<p>' . esc_html( Copy::text( 'internal-links.empty' ) ) . '</p>';
		} else {
			echo '<ul class="mrqseo-link-report">';
			foreach ( $data['repeated'] as $entry ) {
				$targets = array();
				foreach ( $entry['targets'] as $target ) {
					$targets[] = '<a href="' . esc_url( $target ) . '">' . esc_html( $target ) . '</a>';
				}
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Links escaped above.
				echo '<li><strong>' . esc_html( $entry['text'] ) . '</strong> ' . esc_html( Copy::text( 'internal-links.targets' ) ) . ': ' . implode( ', ', $targets ) . '</li>';
			}
			echo '</ul>';
		}
		echo '<h3>' . esc_html( Copy::text( 'internal-links.moved-title' ) ) . '</h3>';
		echo '<p>' . esc_html( Copy::text( 'internal-links.moved-intro' ) ) . '</p>';
		self::link_rows( $data['moved'] );
		echo '<h3>' . esc_html( Copy::text( 'internal-links.hidden-title' ) ) . '</h3>';
		echo '<p>' . esc_html( Copy::text( 'internal-links.hidden-intro' ) ) . '</p>';
		self::link_rows( $data['hidden'] );
		self::export_button();
	}

	/**
	 * List pages with their inbound link count when present.
	 *
	 * @param array $items Report rows.
	 */
	private static function list_pages( array $items ): void {
		if ( ! $items ) {
			echo '<p>' . esc_html( Copy::text( 'internal-links.empty' ) ) . '</p>';
			return;
		}
		echo '<ul class="mrqseo-link-report">';
		foreach ( $items as $item ) {
			$target = '' !== (string) ( $item['edit'] ?? '' ) ? $item['edit'] : $item['url'];
			echo '<li><a href="' . esc_url( $target ) . '">' . esc_html( $item['title'] ) . '</a>';
			if ( (int) ( $item['inbound'] ?? 0 ) > 0 ) {
				echo ' <span>' . esc_html( sprintf( Copy::text( 'internal-links.inbound' ), (int) $item['inbound'] ) ) . '</span>';
			}
			echo '</li>';
		}
		echo '</ul>';
	}

	/**
	 * List links that point to moved or hidden pages.
	 *
	 * @param array $items Report rows.
	 */
	private static function link_rows( array $items ): void {
		if ( ! $items ) {
			echo '<p>' . esc_html( Copy::text( 'internal-links.empty' ) ) . '</p>';
			return;
		}
		echo '<ul class="mrqseo-link-report">';
		foreach ( $items as $item ) {
			$source = '' !== (string) ( $item['source_edit'] ?? '' ) ? $item['source_edit'] : $item['source_url'];
			$label  = '' !== (string) ( $item['target_title'] ?? '' ) ? $item['target_title'] : $item['target'];
			echo '<li><a href="' . esc_url( $source ) . '">' . esc_html( $item['source'] ) . '</a>: ' . esc_html( $item['text'] ) . ' <span>&rarr;</span> <a href="' . esc_url( $item['target'] ) . '">' . esc_html( $label ) . '</a></li>';
		}
		echo '</ul>';
	}

	/** Render the signed CSV download form. */
	private static function export_button(): void {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'mrqseo_internal_links_csv' );
		echo '<input type="hidden" name="action" value="mrqseo_internal_links_csv">';
		echo '<button class="button">' . esc_html( Copy::text( 'internal-links.export' ) ) . '</button>';
		echo '</form>';
	}
}
