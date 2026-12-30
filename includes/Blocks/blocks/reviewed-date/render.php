<?php
/**
 * Render template for the reviewed-date block.
 *
 * @package FlagshipSEO
 */

defined( 'ABSPATH' ) || exit;

$mrqseo_date = trim( (string) ( $attributes['date'] ?? '' ) );

if ( ! \FlagshipSEO\Blocks\Render::valid_date( $mrqseo_date ) ) {
	return;
}

$mrqseo_formatted = \FlagshipSEO\Blocks\Render::format_date( $mrqseo_date );

if ( '' === $mrqseo_formatted ) {
	return;
}
?>
<p class="mrqseo-reviewed">
	<span class="mrqseo-reviewed-label"><?php echo esc_html( \FlagshipSEO\UX\Copy::text( 'blocks.reviewed-on' ) ); ?></span>
	<time datetime="<?php echo esc_attr( $mrqseo_date ); ?>"><?php echo esc_html( $mrqseo_formatted ); ?></time>
</p>
