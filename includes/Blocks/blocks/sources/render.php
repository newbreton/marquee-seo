<?php
/**
 * Render template for the sources block.
 *
 * @package FlagshipSEO
 */

defined( 'ABSPATH' ) || exit;

$mrqseo_sources = \FlagshipSEO\Blocks\Render::sources( $attributes['sources'] ?? array() );

if ( empty( $mrqseo_sources ) ) {
	return;
}
?>
<section class="mrqseo-sources" aria-label="<?php echo esc_attr( \FlagshipSEO\UX\Copy::text( 'blocks.name-sources' ) ); ?>">
	<p class="mrqseo-block-title"><?php echo esc_html( \FlagshipSEO\UX\Copy::text( 'blocks.name-sources' ) ); ?></p>
	<ol class="mrqseo-sources-list">
		<?php foreach ( $mrqseo_sources as $mrqseo_source ) : ?>
			<li><a href="<?php echo esc_url( $mrqseo_source['url'] ); ?>"><?php echo esc_html( $mrqseo_source['label'] ); ?></a></li>
		<?php endforeach; ?>
	</ol>
</section>
