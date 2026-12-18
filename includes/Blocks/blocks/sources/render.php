<?php
/**
 * Render template for the sources block.
 *
 * @package FlagshipSEO
 */

$sources = \FlagshipSEO\Blocks\Render::sources( $attributes['sources'] ?? array() );

if ( empty( $sources ) ) {
	return;
}
?>
<section class="mrqseo-sources" aria-label="<?php echo esc_attr( \FlagshipSEO\UX\Copy::text( 'blocks.name-sources' ) ); ?>">
	<p class="mrqseo-block-title"><?php echo esc_html( \FlagshipSEO\UX\Copy::text( 'blocks.name-sources' ) ); ?></p>
	<ol class="mrqseo-sources-list">
		<?php foreach ( $sources as $source ) : ?>
			<li><a href="<?php echo esc_url( $source['url'] ); ?>"><?php echo esc_html( $source['label'] ); ?></a></li>
		<?php endforeach; ?>
	</ol>
</section>
