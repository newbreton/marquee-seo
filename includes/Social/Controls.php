<?php
/**
 * Social sharing settings and editor panel.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Social;

use FlagshipSEO\Meta\Descriptions;
use FlagshipSEO\Meta\Fields;
use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use WP_Post;

/** Renders social image pickers using the existing authorized forms. */
final class Controls {
	/**
	 * Render site-wide social settings.
	 *
	 * @param array $social Saved options.
	 * @param bool  $enabled Module state.
	 */
	public static function settings( array $social, bool $enabled = true ): void {
		$prefix = Settings::OPTION . '[social]';
		Field::intro( 'social', $enabled );
		if ( ! $enabled ) {
			return;
		}
		?>
		<form class="mrqseo-options" method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
			<?php settings_fields( Settings::OPTION ); ?>
			<div data-mrqseo-social>
				<?php
				self::picker( $prefix . '[image]', $social['image'], '' );
				Field::render(
					'social.card',
					'select',
					array(
						'name'    => $prefix . '[card]',
						'value'   => $social['card'],
						'choices' => array(
							'summary'             => Copy::text( 'social.small' ),
							'summary_large_image' => Copy::text( 'social.large' ),
						),
					)
				);
				?>
			</div>
			<?php submit_button( Copy::text( 'ui.save' ) ); ?>
		</form>
		<?php
	}

	/**
	 * Render post overrides with their effective preview.
	 *
	 * @param WP_Post $post   Authorized edited post.
	 * @param array   $social Site defaults.
	 * @param array   $preview Generated SEO placeholders from the editor.
	 */
	public static function editor( WP_Post $post, array $social, array $preview = array() ): void {
		$values = Options::overrides( $post->ID );
		$title  = Fields::text( Fields::get( $post, 'title' ) );
		$desc   = Fields::text( Fields::get( $post, 'description' ) );
		$title  = '' === $title ? ( $preview['title'] ?? Fields::text( get_the_title( $post ) ) ) : $title;
		if ( ! empty( $preview['core_pattern'] ) ) {
			$title = $preview['core_title'];
		}
		$desc     = '' === $desc ? ( $preview['description'] ?? Descriptions::excerpt_or_cache( $post ) ) : $desc;
		$tagline  = Fields::text( get_bloginfo( 'description' ) );
		$desc     = '' === $desc ? $tagline : $desc;
		$fallback = Images::resolve( $post, 0, $social['image'] );
		?>
		<div data-mrqseo-social data-saved-title="<?php echo esc_attr( $values['title'] ); ?>" data-saved-description="<?php echo esc_attr( $values['description'] ); ?>" data-tagline="<?php echo esc_attr( $tagline ); ?>" data-core-pattern="<?php echo esc_attr( $preview['core_pattern'] ?? '' ); ?>">
			<h3><?php echo esc_html( Copy::text( 'social.heading' ) ); ?></h3>
			<?php
			foreach ( array(
				'title'       => $title,
				'description' => $desc,
			) as $key => $placeholder ) {
				Field::render(
					'social.' . $key,
					'title' === $key ? 'text' : 'textarea',
					array(
						'name'        => 'mrqseo_editor[social][' . $key . ']',
						'id'          => 'mrqseo-social-' . $key,
						'value'       => $values[ $key ],
						'placeholder' => $placeholder,
					)
				);
			}
			?>
			<div class="mrqseo-snippet">
				<h4><?php echo esc_html( Copy::text( 'social.preview' ) ); ?></h4>
				<?php self::picker( 'mrqseo_editor[social][image]', $values['image'], $fallback['url'] ?? '' ); ?>
				<strong data-social-preview-title><?php echo esc_html( '' === $values['title'] ? $title : $values['title'] ); ?></strong>
				<p data-social-preview-description><?php echo esc_html( '' === $values['description'] ? $desc : $values['description'] ); ?></p>
			</div>
		</div>
		<?php
	}

	/**
	 * Render a media library field and its preview target.
	 *
	 * @param string $name     Form field name.
	 * @param int    $id       Saved attachment ID.
	 * @param string $fallback Generated image URL.
	 */
	public static function picker( string $name, int $id, string $fallback ): void {
		$image = Images::attachment( $id );
		Field::render(
			'mrqseo_editor[social][image]' === $name ? 'social.override' : 'social.image',
			'image',
			array(
				'name'     => $name,
				'value'    => $id,
				'image'    => $image['url'] ?? '',
				'fallback' => $fallback,
			)
		);
	}
}
