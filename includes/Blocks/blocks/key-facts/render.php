<?php
/**
 * Render template for the key-facts block.
 *
 * @package FlagshipSEO
 */

$facts = \FlagshipSEO\Blocks\Render::facts( $attributes['facts'] ?? array() );

if ( empty( $facts ) ) {
	return;
}
?>
<section class="mrqseo-key-facts" aria-label="<?php echo esc_attr( \FlagshipSEO\UX\Copy::text( 'blocks.name-key-facts' ) ); ?>">
	<p class="mrqseo-block-title"><?php echo esc_html( \FlagshipSEO\UX\Copy::text( 'blocks.name-key-facts' ) ); ?></p>
	<ul>
		<?php foreach ( $facts as $fact ) : ?>
			<li><?php echo esc_html( $fact ); ?></li>
		<?php endforeach; ?>
	</ul>
</section>
<?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Schema::facts encodes JSON safely.
echo \FlagshipSEO\Blocks\Schema::facts( $facts );
