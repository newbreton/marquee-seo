<?php
/**
 * AI robot visit dashboard card.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Ai;

use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Navigation;

/** Show recent bot visit counts as simple accessible bars. */
final class Dashboard {

	/**
	 * Render the dashboard card.
	 *
	 * @param array $settings Saved settings.
	 */
	public static function render( array $settings ): void {
		if ( empty( $settings['modules']['ai-discovery'] ) ) {
			echo '<p><a href="' . esc_url( Navigation::url( 'modules' ) ) . '">' . esc_html( Copy::text( 'ui.paused' ) ) . '</a></p>';
			return;
		}
		$counts = Log::counts( 7 );
		echo '<section class="mrqseo-ai-visits">';
		echo '<h2>' . esc_html( Copy::text( 'ai-discovery.card' ) ) . '</h2>';
		echo '<p>' . esc_html( Copy::text( 'ai-discovery.card-intro' ) ) . '</p>';
		if ( ! $counts ) {
			echo '<p>' . esc_html( Copy::text( 'ai-discovery.card-empty' ) ) . '</p>';
		} else {
			$max = max( $counts );
			echo '<ul class="mrqseo-ai-bars">';
			foreach ( $counts as $bot => $count ) {
				$label = Copy::text( 'ai-discovery.bot-' . $bot );
				if ( '' === trim( $label ) ) {
					$label = Options::agent( (string) $bot );
				}
				$percent = $max > 0 ? (int) round( ( $count / $max ) * 100 ) : 0;
				echo '<li><span class="mrqseo-ai-name">' . esc_html( $label ) . '</span><span class="mrqseo-ai-bar" aria-hidden="true"><span style="width:' . esc_attr( (string) $percent ) . '%"></span></span><span class="mrqseo-ai-count">' . esc_html( sprintf( Copy::text( 'ai-discovery.visits' ), (int) $count ) ) . '</span></li>';
			}
			echo '</ul>';
		}
		echo '<p class="description">' . esc_html( Copy::text( 'ai-discovery.card-note' ) ) . '</p>';
		echo '<p><a href="' . esc_url( Navigation::url( 'ai-discovery' ) ) . '">' . esc_html( Copy::text( 'ai-discovery.page' ) ) . '</a></p>';
		echo '</section>';
	}
}
