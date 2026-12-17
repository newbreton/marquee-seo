<?php
/**
 * First-run review of existing WordPress and Flagship SEO settings.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Health;

use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;

use FlagshipSEO\Social\Controls;

/** One signed form with optional JavaScript step navigation. */
final class Wizard {
	/**
	 * Preselect existing values, including disabled modules on an upgrade.
	 *
	 * @param array $settings Normalized site options.
	 * @param array $modules Available modules.
	 * @param array $report Last completed checks.
	 */
	public static function render( array $settings, array $modules, array $report ): void {
		?>
		<section class="mrqseo-health-card" data-health-wizard>
			<h2><?php echo esc_html( Copy::text( 'health.wizard' ) ); ?></h2>
			<p><?php echo esc_html( Copy::text( 'health.wizard-help' ) ); ?></p>
			<?php Dashboard::form( 'finish' ); ?>
			<fieldset>
				<legend><?php echo esc_html( Copy::text( 'schema.step' ) ); ?></legend>
				<p><?php echo esc_html( Copy::text( 'schema.intro' ) ); ?></p>
				<?php \FlagshipSEO\Modules\Schema::fields(); ?>
			</fieldset>
			<fieldset data-mrqseo-social>
				<legend><?php echo esc_html( Copy::text( 'social.wizard' ) ); ?></legend>
				<?php Controls::picker( 'image', $settings['social']['image'], '' ); ?>
			</fieldset>
			<fieldset>
				<legend><?php echo esc_html( Copy::text( 'sitemaps.wizard' ) ); ?></legend>
				<h3><?php echo esc_html( Copy::text( 'health.visibility-heading' ) ); ?></h3>
				<p><?php echo (int) get_option( 'blog_public' ) ? esc_html( Copy::text( 'sitemaps.visible' ) ) : esc_html( Copy::text( 'health.discourage' ) ); ?></p>
				<a href="<?php echo esc_url( admin_url( 'options-reading.php#blog_public' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( Copy::text( 'health.reading' ) ); ?></a>
				<h3><?php echo esc_html( Copy::text( 'sitemaps.heading' ) ); ?></h3>
				<p role="status" data-health-sitemap><?php echo esc_html( Dashboard::sitemap_status( $report ) ); ?></p>
				<p><a href="<?php echo esc_url( Dashboard::url( 'sitemaps' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( Copy::text( 'sitemaps.review' ) ); ?></a></p>
				<?php
				Field::render(
					'sitemaps.authors',
					'checkbox',
					array(
						'name'  => 'authors',
						'value' => $settings['sitemaps']['authors'],
					)
				);
				?>
			</fieldset>
			<fieldset>
				<legend><?php echo esc_html( Copy::text( 'health.steps' ) ); ?></legend>
				<p><?php echo esc_html( Copy::text( 'health.steps-help' ) ); ?></p>
				<?php foreach ( $modules as $module ) : ?>
					<?php
					$id = $module->id();
					Field::render(
						$id . '.switch',
						'checkbox',
						array(
							'name'  => 'modules[' . $id . ']',
							'value' => $settings['modules'][ $id ],
						)
					);
					?>
				<?php endforeach; ?>
			</fieldset>
			<button type="button" class="button" data-previous hidden><?php echo esc_html( Copy::text( 'ui.previous' ) ); ?></button>
			<button type="button" class="button button-primary" data-next hidden><?php echo esc_html( Copy::text( 'ui.next' ) ); ?></button>
			<button type="submit" class="button button-primary" data-finish><?php echo esc_html( Copy::text( 'health.finish' ) ); ?></button>
			</form>
			<?php Dashboard::form( 'skip' ); ?>
			<p><button type="submit" class="button-link"><?php echo esc_html( Copy::text( 'health.skip' ) ); ?></button></p>
			</form>
		</section>
		<?php
	}
}
