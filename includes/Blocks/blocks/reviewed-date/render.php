<?php
/**
 * Render template for the reviewed-date block.
 *
 * @package FlagshipSEO
 */

$date = trim( (string) ( $attributes['date'] ?? '' ) );

if ( ! \FlagshipSEO\Blocks\Render::valid_date( $date ) ) {
	return;
}

$formatted = \FlagshipSEO\Blocks\Render::format_date( $date );

if ( '' === $formatted ) {
	return;
}
?>
<p class="mrqseo-reviewed">
	<span class="mrqseo-reviewed-label"><?php echo esc_html( \FlagshipSEO\UX\Copy::text( 'blocks.reviewed-on' ) ); ?></span>
	<time datetime="<?php echo esc_attr( $date ); ?>"><?php echo esc_html( $formatted ); ?></time>
</p>
