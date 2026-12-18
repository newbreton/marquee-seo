<?php
/**
 * Render template for the questions-answers block.
 *
 * @package FlagshipSEO
 */

$pairs = \FlagshipSEO\Blocks\Render::pairs( $attributes['items'] ?? array(), 'question', 'answer' );

if ( empty( $pairs ) ) {
	return;
}
?>
<section class="mrqseo-qa" aria-label="<?php echo esc_attr( \FlagshipSEO\UX\Copy::text( 'blocks.name-questions-answers' ) ); ?>">
	<p class="mrqseo-block-title"><?php echo esc_html( \FlagshipSEO\UX\Copy::text( 'blocks.name-questions-answers' ) ); ?></p>
	<?php foreach ( $pairs as $pair ) : ?>
		<details class="mrqseo-qa-item">
			<summary><?php echo esc_html( $pair['question'] ); ?></summary>
			<div class="mrqseo-qa-answer">
				<p><?php echo esc_html( $pair['answer'] ); ?></p>
			</div>
		</details>
	<?php endforeach; ?>
</section>
<?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Schema::faq encodes JSON safely.
echo \FlagshipSEO\Blocks\Schema::faq( $pairs );
