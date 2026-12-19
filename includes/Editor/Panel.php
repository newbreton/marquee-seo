<?php
/**
 * Shared PHP editor form and search snippet preview.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Editor;

use FlagshipSEO\Meta\Descriptions;
use FlagshipSEO\Meta\Fields;
use FlagshipSEO\Meta\Page;
use FlagshipSEO\Meta\TitleTemplate;
use FlagshipSEO\Settings;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Mode;
use WP_Post;
use WP_Term;

/** Renders identical SEO fields in post metaboxes and term forms. */
final class Panel {

	/** Name of the form nonce. */
	public const NONCE = 'mrqseo_editor_nonce';

	/** Token that stands for the editable WordPress title in the preview. */
	private const TITLE_TOKEN = 'MRQSEO_EDITOR_SOURCE_TITLE';

	/**
	 * Use the site's saved title templates.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( private Settings $settings ) {}

	/**
	 * Scope a nonce to the action and edited object.
	 *
	 * @param string $action Save or keyphrase lookup.
	 * @param string $type   WordPress object type.
	 * @param int    $id     Edited object ID.
	 * @return string Nonce action.
	 */
	public static function nonce_action( string $action, string $type, int $id ): string {
		return 'mrqseo_editor_' . $action . '_' . $type . '_' . $id;
	}

	/**
	 * Render a form inside a WordPress-owned edit form.
	 *
	 * @param WP_Post|WP_Term $subject Authorized edited object.
	 */
	public function render( WP_Post|WP_Term $subject ): void {
		$post    = $subject instanceof WP_Post;
		$type    = $post ? 'post' : 'term';
		$id      = $post ? $subject->ID : $subject->term_id;
		$focus   = Focus::get( $subject );
		$preview = $this->preview( $subject );
		$address = $this->value( $subject, 'canonical' );
		?>
		<div class="mrqseo-editor mrqseo-ux" data-mrqseo-editor
			data-saved-primary="<?php echo esc_attr( $focus['primary'] ); ?>"
			data-good="<?php echo esc_attr( Copy::text( 'editor.good' ) ); ?>"
			data-long="<?php echo esc_attr( Copy::text( 'editor.long' ) ); ?>"
			data-over="<?php echo esc_attr( Copy::text( 'editor.over' ) ); ?>"
			data-duplicate="<?php echo esc_attr( Copy::text( 'editor.duplicate' ) ); ?>"
			data-failed="<?php echo esc_attr( Copy::text( 'editor.failed' ) ); ?>"
			data-address="<?php echo esc_attr( '' === $address ? $preview['canonical'] : $address ); ?>"
			data-object-type="<?php echo esc_attr( $type ); ?>" data-object-id="<?php echo esc_attr( (string) $id ); ?>"
			data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
			data-lookup-nonce="<?php echo esc_attr( wp_create_nonce( self::nonce_action( 'lookup', $type, $id ) ) ); ?>"
			data-source-title="<?php echo esc_attr( $preview['source_title'] ); ?>"
			data-title-pattern="<?php echo esc_attr( $preview['title_pattern'] ); ?>">
			<?php wp_nonce_field( self::nonce_action( 'save', $type, $id ), self::NONCE, false ); ?>
			<?php Field::intro( 'editor' ); ?>
			<?php if ( ! Mode::advanced() ) : ?>
				<p><a href="<?php echo esc_url( admin_url( 'profile.php#mrqseo-view' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( Copy::text( 'editor.profile' ) ); ?></a></p>
			<?php endif; ?>
			<div class="mrqseo-editor-layout">
				<div class="mrqseo-editor-fields">
					<?php
					foreach ( array(
						'title'       => 'text',
						'description' => 'textarea',
						'canonical'   => 'url',
					) as $key => $control ) {
						Field::render(
							'editor.' . $key,
							$control,
							array(
								'name'        => 'mrqseo_editor[' . $key . ']',
								'id'          => 'mrqseo-editor-' . $key,
								'value'       => $this->value( $subject, $key ),
								'placeholder' => $preview[ $key ],
								'limit'       => array(
									'title'       => 60,
									'description' => 155,
								)[ $key ] ?? null,
							)
						);
					}
					foreach ( array( 'noindex', 'nofollow', 'priority' ) as $key ) {
						Field::render(
							'editor.' . $key,
							'checkbox',
							array(
								'name'  => 'mrqseo_editor[' . $key . ']',
								'value' => 'priority' === $key ? Focus::priority( $subject ) : rest_sanitize_boolean( Fields::get( $subject, $key ) ),
							)
						);
					}
					Field::render(
						'editor.keyphrases',
						'textarea',
						array(
							'id'    => 'mrqseo-editor-keyphrases',
							'name'  => 'mrqseo_editor[keyphrases]',
							'value' => implode( "\n", $focus['phrases'] ),
						)
					);
					Field::render(
						'editor.primary',
						'text',
						array(
							'id'        => 'mrqseo-editor-primary',
							'name'      => 'mrqseo_editor[primary]',
							'value'     => $focus['primary'],
							'list'      => 'mrqseo-editor-phrase-options',
							'maxlength' => Focus::LENGTH,
						)
					);
					?>
					<datalist id="mrqseo-editor-phrase-options">
						<?php foreach ( $focus['phrases'] as $phrase ) : ?>
							<option value="<?php echo esc_attr( $phrase ); ?>"></option>
						<?php endforeach; ?>
					</datalist>
					<p class="mrqseo-primary-status" id="mrqseo-primary-status" role="status"></p>
				</div>
				<div class="mrqseo-editor-previews">
					<?php $this->snippet( Copy::text( 'editor.desktop' ), 'desktop', $preview, $subject ); ?>
					<?php $this->snippet( Copy::text( 'editor.mobile' ), 'mobile', $preview, $subject ); ?>
				</div>
			</div>
			<?php do_action( 'mrqseo_editor_snippet_controls', $subject ); ?>
			<?php do_action( 'mrqseo_editor_social_controls', $subject, $preview ); ?>
			<?php do_action( 'mrqseo_editor_schema', $subject ); ?>
			<div id="mrqseo-editor-analysis" data-mrqseo-analysis>
				<?php
				/**
				 * Render analysis for the authorized item in the editor panel.
				 *
				 * @param WP_Post|WP_Term $subject Edited item.
				 */
				do_action( 'mrqseo_editor_analysis', $subject );
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Read the same saved template, excerpt or cache, and canonical fallback as the meta module.
	 *
	 * @param WP_Post|WP_Term $subject Edited item.
	 * @return array Generated placeholders and a live title pattern.
	 */
	private function preview( WP_Post|WP_Term $subject ): array {
		$is_post   = $subject instanceof WP_Post;
		$is_home   = $is_post && 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === $subject->ID;
		$site_name = Fields::text( get_bloginfo( 'name' ) );
		$title     = Fields::text( $is_post ? get_the_title( $subject ) : $subject->name );
		$page      = new Page( $subject );
		$settings  = $this->settings->get();
		$template  = $page->template( $settings['title_templates'] );
		$parts     = array( 'title' => $is_home ? $site_name : self::TITLE_TOKEN );
		$pattern   = TitleTemplate::render(
			$template,
			static function ( string $key ) use ( $page, $parts, $is_post ): string {
				return ! $is_post && 'term' === strtolower( $key ) ? self::TITLE_TOKEN : $page->variable( $key, $parts );
			}
		);
		if ( '' === $pattern ) {
			$pattern = $is_home ? $site_name : self::TITLE_TOKEN . ' ' . $page->variable( 'sep', $parts ) . ' ' . $site_name;
		}

		$pattern      = Fields::text( wptexturize( $pattern ) );
		$core_pattern = '';
		if ( ! ( $settings['modules']['meta'] ?? true ) ) {
			$parts        = $is_home ? array( $site_name, Fields::text( get_bloginfo( 'description' ) ) ) : array( self::TITLE_TOKEN, $site_name );
			$core_pattern = Fields::text( wptexturize( implode( ' ' . $page->variable( 'sep', array() ) . ' ', array_filter( $parts ) ) ) );
		}
		return array(
			'core_pattern'  => $core_pattern,
			'core_title'    => str_replace( self::TITLE_TOKEN, $title, $core_pattern ),
			'title'         => str_replace( self::TITLE_TOKEN, $title, $pattern ),
			'title_pattern' => $pattern,
			'source_title'  => $title,
			'description'   => $is_post && ! $page->is_private() ? Descriptions::excerpt_or_cache( $subject ) : '',
			'canonical'     => Fields::url( $is_post ? get_permalink( $subject ) : get_term_link( $subject ) ),
		);
	}

	/**
	 * Render initial values when the preview script has not run yet.
	 *
	 * @param string          $label   Device label.
	 * @param string          $device  Preview size.
	 * @param array           $preview Generated placeholders.
	 * @param WP_Post|WP_Term $subject Edited item.
	 */
	private function snippet( string $label, string $device, array $preview, WP_Post|WP_Term $subject ): void {
		?>
		<section class="mrqseo-snippet mrqseo-snippet--<?php echo esc_attr( $device ); ?>" aria-label="<?php echo esc_attr( $label ); ?>">
			<h3><?php echo esc_html( $label ); ?></h3>
			<?php foreach ( array( 'canonical', 'title', 'description' ) as $field ) : ?>
				<?php $manual = $this->value( $subject, $field ); ?>
				<div class="mrqseo-snippet-<?php echo esc_attr( $field ); ?>" data-mrqseo-preview="<?php echo esc_attr( $field ); ?>"><?php echo esc_html( '' === $manual ? $preview[ $field ] : $manual ); ?></div>
			<?php endforeach; ?>
		</section>
		<?php
	}

	/**
	 * Read a string override for the form without coercing malformed stored values.
	 *
	 * @param WP_Post|WP_Term $subject Edited item.
	 * @param string          $field   SEO field name.
	 * @return string Saved value, or an empty string.
	 */
	private function value( WP_Post|WP_Term $subject, string $field ): string {
		$value = Fields::get( $subject, $field );
		return is_string( $value ) ? $value : '';
	}
}
