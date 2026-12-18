<?php
/**
 * Render template for the quick-answer block.
 *
 * @package FlagshipSEO
 */

$answer = trim( (string) ( $attributes['answer'] ?? '' ) );

if ( '' === $answer ) {
	return;
}
?>
<aside class="mrqseo-quick-answer" aria-label="<?php echo esc_attr( \FlagshipSEO\UX\Copy::text( 'blocks.name-quick-answer' ) ); ?>">
	<p class="mrqseo-block-title"><?php echo esc_html( \FlagshipSEO\UX\Copy::text( 'blocks.name-quick-answer' ) ); ?></p>
	<p><?php echo esc_html( $answer ); ?></p>
</aside>
