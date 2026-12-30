<?php
/**
 * Render template for the quick-answer block.
 *
 * @package FlagshipSEO
 */

defined( 'ABSPATH' ) || exit;

$mrqseo_answer = trim( (string) ( $attributes['answer'] ?? '' ) );

if ( '' === $mrqseo_answer ) {
	return;
}
?>
<aside class="mrqseo-quick-answer" aria-label="<?php echo esc_attr( \FlagshipSEO\UX\Copy::text( 'blocks.name-quick-answer' ) ); ?>">
	<p class="mrqseo-block-title"><?php echo esc_html( \FlagshipSEO\UX\Copy::text( 'blocks.name-quick-answer' ) ); ?></p>
	<p><?php echo esc_html( $mrqseo_answer ); ?></p>
</aside>
