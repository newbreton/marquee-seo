<?php
/**
 * Render template for the key-facts block.
 *
 * @package FlagshipSEO
 */

defined( 'ABSPATH' ) || exit;

$mrqseo_facts = \FlagshipSEO\Blocks\Render::facts( $attributes['facts'] ?? array() );

if ( empty( $mrqseo_facts ) ) {
	return;
}
?>
<section class="mrqseo-key-facts" aria-label="<?php echo esc_attr( \FlagshipSEO\UX\Copy::text( 'blocks.name-key-facts' ) ); ?>">
	<p class="mrqseo-block-title"><?php echo esc_html( \FlagshipSEO\UX\Copy::text( 'blocks.name-key-facts' ) ); ?></p>
	<ul>
		<?php foreach ( $mrqseo_facts as $mrqseo_fact ) : ?>
			<li><?php echo esc_html( $mrqseo_fact ); ?></li>
		<?php endforeach; ?>
	</ul>
</section>
<?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Schema::facts encodes JSON safely.
echo \FlagshipSEO\Blocks\Schema::facts( $mrqseo_facts );
