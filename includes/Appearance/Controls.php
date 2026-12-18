<?php
/**
 * Shared search appearance form controls.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Appearance;

use FlagshipSEO\Modules\SearchAppearance;
use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Mode;
use WP_Post;
use WP_Term;

/** Renders the global settings and editor overrides. */
final class Controls {
	/**
	 * Render site-wide controls in the Settings API form.
	 *
	 * @param array $settings Search appearance settings.
	 * @param bool  $enabled Module state.
	 */
	public static function settings( array $settings, bool $enabled = true ): void {
		Field::intro( 'search-appearance', $enabled );
		\FlagshipSEO\UX\Presets::form( $settings['snippets'] );
		if ( ! Mode::advanced() ) {
			return;
		}
		$prefix = Settings::OPTION . '[appearance]';
		$rules  = $settings['indexing'];
		?>
		<form class="mrqseo-options" method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
			<?php
			settings_fields( Settings::OPTION );
			self::fields( $prefix . '[snippets]', $settings['snippets'], false );
			if ( Mode::advanced() ) {
				echo '<h2>' . esc_html( Copy::text( 'search-appearance.visibility' ) ) . '</h2>';
				foreach ( array( 'pagination', 'date', 'search', 'attachment' ) as $key ) {
					Field::render(
						'search-appearance.' . $key,
						'checkbox',
						array(
							'name'  => $prefix . '[indexing][' . $key . ']',
							'value' => $rules[ $key ],
						)
					);
				}
				foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $taxonomy ) {
					Field::render(
						'search-appearance.taxonomy',
						'checkbox',
						array(
							'name'    => $prefix . '[indexing][taxonomies][' . $taxonomy->name . ']',
							'subject' => $taxonomy->labels->singular_name,
							'value'   => ! empty( $rules['taxonomies'][ $taxonomy->name ] ),
						)
					);
				}
				Field::render(
					'search-appearance.author',
					'select',
					array(
						'name'    => $prefix . '[indexing][author]',
						'value'   => $rules['author'],
						'choices' => self::choices(
							array(
								'leave'    => 'leave',
								'noindex'  => 'hide',
								'redirect' => 'send',
							)
						),
					)
				);
			}
			submit_button( Copy::text( 'ui.save' ) );
			?>
		</form>
		<?php
	}

	/**
	 * Translate choices while preserving stored values.
	 *
	 * @param array $keys Copy identifiers.
	 */
	private static function choices( array $keys ): array {
		return array_map( static fn( $key ) => Copy::text( 'search-appearance.' . $key ), $keys );
	}

	/**
	 * Show optional overrides only to people using the advanced view.
	 *
	 * @param WP_Post|WP_Term $subject Edited object.
	 */
	public static function overrides( WP_Post|WP_Term $subject ): void {
		if ( Mode::advanced() ) {
			echo '<h3>' . esc_html( Copy::text( 'search-appearance.heading' ) ) . '</h3>';
			self::fields( 'mrqseo_editor[snippets]', SearchAppearance::get_overrides( $subject ), true );
		}
	}

	/**
	 * Render global choices or inherited per-item choices.
	 *
	 * @param string $prefix Form name.
	 * @param array  $values Saved values.
	 * @param bool   $override Whether blank means inherit.
	 */
	private static function fields( string $prefix, array $values, bool $override ): void {
		$binary  = array( 'no', 'yes' );
		$choices = array(
			'max-image-preview' => array(
				'none'     => 'none',
				'standard' => 'standard',
				'large'    => 'large',
			),
			'nosnippet'         => $binary,
			'noimageindex'      => $binary,
		);
		if ( Mode::advanced() ) {
			echo '<p>' . esc_html( Copy::text( 'search-appearance.guidance' ) ) . ' <a href="https://developers.google.com/search/docs/crawling-indexing/robots-meta-tag">' . esc_html( Copy::text( 'search-appearance.docs' ) ) . '</a></p>';
			if ( $override ) {
				echo '<p>' . esc_html( Copy::text( 'search-appearance.limits' ) ) . '</p>';
			}
		}
		foreach ( Rules::SNIPPETS as $key => $default ) {
			$items = $choices[ $key ] ?? array();
			Field::render(
				'search-appearance.' . ( $override ? 'override-' : '' ) . $key,
				$items ? 'select' : 'number',
				array(
					'name'    => $prefix . '[' . $key . ']',
					'id'      => 'mrqseo-control-' . $key,
					'value'   => $values[ $key ] ?? '',
					'choices' => self::choices( $override ? array( '' => 'inherit' ) + $items : $items ),
				)
			);
		}
	}
}
