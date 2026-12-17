<?php
/**
 * Admin sitemap settings.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Sitemaps;

use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Mode;

/** Render the sitemap tab inside the existing Settings API screen. */
final class Controls {
	/**
	 * Show native types and the authenticated health check.
	 *
	 * @param array $options Saved settings.
	 * @param bool  $enabled Module status.
	 */
	public static function render( array $options, bool $enabled ): void {
		Field::intro( 'sitemaps', $enabled );
		if ( Mode::advanced() ) {
			$posts = get_post_types( array( 'public' => true ), 'objects' );
			unset( $posts['attachment'] );
			$groups = array(
				'posts'      => array_filter( $posts, 'is_post_type_viewable' ),
				'taxonomies' => array_filter( get_taxonomies( array( 'public' => true ), 'objects' ), 'is_taxonomy_viewable' ),
			);
			$prefix = Settings::OPTION . '[sitemaps]';
			?>
			<form class="mrqseo-options" method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
				<?php
				settings_fields( Settings::OPTION );
				foreach ( $groups as $group => $types ) {
					echo '<h2>' . esc_html( Copy::text( 'posts' === $group ? 'sitemaps.content' : 'sitemaps.groups' ) ) . '</h2>';
					foreach ( $types as $name => $type ) {
						Field::render(
							'sitemaps.' . $group,
							'checkbox',
							array(
								'name'    => $prefix . '[' . $group . '][' . $name . ']',
								'subject' => $type->labels->name,
								'value'   => $options[ $group ][ $name ] ?? true,
							)
						);
					}
				}
				Field::render(
					'sitemaps.authors',
					'checkbox',
					array(
						'name'  => $prefix . '[authors]',
						'value' => $options['authors'],
					)
				);
				Field::render(
					'sitemaps.exclude',
					'textarea',
					array(
						'name'  => $prefix . '[exclude]',
						'value' => $options['exclude'],
						'rows'  => 5,
					)
				);
				submit_button( Copy::text( 'ui.save' ) );
				?>
			</form>
			<?php
		}
		if ( ! $enabled ) {
			return;
		}
		?>
		<p><a href="<?php echo esc_url( get_sitemap_url( 'index' ) ); ?>"><?php echo esc_html( Copy::text( 'sitemaps.open' ) ); ?></a></p>
		<button type="button" class="button" id="mrqseo-sitemap-check" data-nonce="<?php echo esc_attr( wp_create_nonce( 'mrqseo_sitemap_health' ) ); ?>" data-busy="<?php echo esc_attr( Copy::text( 'sitemaps.busy' ) ); ?>" data-error="<?php echo esc_attr( Copy::text( 'sitemaps.error' ) ); ?>"><?php echo esc_html( Copy::text( 'sitemaps.check' ) ); ?></button>
		<p id="mrqseo-sitemap-report" style="white-space: pre-wrap" role="status"></p>
		<?php if ( Mode::advanced() ) : ?>
			<p><?php echo esc_html( Copy::text( 'sitemaps.code' ) ); ?> <code>[mrqseo_sitemap]</code></p>
		<?php endif; ?>
		<?php
	}
}
