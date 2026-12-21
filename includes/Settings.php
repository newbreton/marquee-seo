<?php
/**
 * Versioned settings storage.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO;

use FlagshipSEO\Access\Options as AccessOptions;
use FlagshipSEO\Appearance\Rules;
use FlagshipSEO\AutoLinks\Options as AutoLinksOptions;
use FlagshipSEO\Ai\Options as AiOptions;
use FlagshipSEO\Blocks\Options as BlockOptions;
use FlagshipSEO\BrokenLinks\Options as BrokenOptions;
use FlagshipSEO\Cleanup\Rules as CleanupRules;
use FlagshipSEO\Redirects\Rules as RedirectRules;
use FlagshipSEO\Schema\Options as SchemaOptions;
use FlagshipSEO\Social\Options;
use FlagshipSEO\Sitemaps\Policy;
use FlagshipSEO\Markdown\Options as MarkdownOptions;
use FlagshipSEO\Woo\Options as WooOptions;
use FlagshipSEO\Workspace\Options as WorkspaceOptions;

/** Reads, registers, and sanitizes the site's single option. */
final class Settings {

	/** Use the same module defaults for activation, forms and undo. */
	public static function site(): self {
		return new self(
			array(
				( new Modules\SeoConflicts() )->id() => true,
				Modules\Schema::ID                   => true,
				Modules\Local::ID                    => false,
				Modules\Meta::ID                     => true,
				Modules\Editor::ID                   => true,
				Modules\Blocks::ID                   => true,
				Modules\AiDiscovery::ID              => true,
				Modules\InternalLinks::ID            => true,
				Modules\BrokenLinks::ID              => true,
				Modules\Analysis::ID                 => true,
				Modules\Health::ID                   => true,
				Modules\SearchAppearance::ID         => true,
				Modules\Social::ID                   => true,
				Modules\Sitemaps::ID                 => true,
				Modules\ImageSeo::ID                 => true,
				Modules\Cleanup::ID                  => true,
				Modules\Redirects::ID                => true,
				Modules\Workspace::ID                => true,
				Modules\Migration::ID                => true,
				Modules\WooCommerce::ID              => false,
				Modules\Markdown::ID                 => false,
				Modules\AutoLinks::ID                => false,
			)
		);
	}

	/**
	 * Last raw and normalized values for this request.
	 *
	 * @var array
	 */
	private array $snapshot = array();

	/**
	 * Replace whole groups only while applying a validated backup.
	 *
	 * @var bool
	 */
	private static bool $restoring = false;

	/**
	 * Use the normal option sanitizers for an explicit full restore.
	 *
	 * @param array $data Validated portable settings.
	 */
	public function restore( array $data ): void {
		self::$restoring = true;
		try {
			update_option( self::OPTION, $this->sanitize_submission( $data ) );
		} finally {
			self::$restoring = false;
		}
	}

	/** Database option name. */
	public const OPTION = 'mrqseo_settings';

	/** Current schema version. */
	public const VERSION = 10;

	/** Default title templates for the supported query contexts. */
	public const TITLE_TEMPLATES = array(
		'home'     => '%sitename% %sep% %tagline% %sep% %page%',
		'singular' => '%title% %sep% %sitename% %sep% %page%',
		'search'   => '%title% %sep% %sitename% %sep% %page%',
		'404'      => '%title% %sep% %sitename%',
		'archive'  => '%title% %sep% %sitename% %sep% %page%',
	);

	/**
	 * Set the default state and allowlist of each module.
	 *
	 * @param array<string, bool> $module_defaults Default states keyed by module ID.
	 */
	public function __construct( private array $module_defaults ) {}

	/** Register the option and its Settings API save group. */
	public function register(): void {
		register_setting(
			self::OPTION,
			self::OPTION,
			array(
				'type'              => 'array',
				'default'           => $this->defaults(),
				'sanitize_callback' => array( $this, 'sanitize_submission' ),
			)
		);
	}

	/**
	 * Build the default option value for the current schema.
	 *
	 * @return array Default settings.
	 */
	public function defaults(): array {
		return array(
			'version'         => self::VERSION,
			'modules'         => $this->module_defaults,
			'title_templates' => array(
				'contexts'   => self::TITLE_TEMPLATES,
				'post_types' => array(),
				'taxonomies' => array(),
			),
			'delete_data'     => false,
			'appearance'      => Rules::settings( null ),
			'social'          => Options::settings( null ),
			'sitemaps'        => Policy::settings( null ),
			'image-seo'       => Images\Templates::defaults(),
			'health'          => Health\Options::sanitize( null ),
			'cleanup'         => CleanupRules::settings( UX\Presets::CLEAN ),
			'redirects'       => array(),
			'workspace'       => WorkspaceOptions::settings( null ),
			'blocks'          => BlockOptions::settings( null ),
			'ai-discovery'    => AiOptions::settings( null ),
			'broken-links'    => BrokenOptions::settings( null ),
			'schema'          => SchemaOptions::settings( null ),
			'woocommerce'     => WooOptions::settings( null ),
			'markdown'        => MarkdownOptions::settings( null ),
			'auto-links'      => AutoLinksOptions::settings( null ),
			'access'          => AccessOptions::settings( null ),
		);
	}

	/**
	 * Read and normalize the option for the current site.
	 *
	 * @return array Current settings.
	 */
	public function get(): array {
		$raw = get_option( self::OPTION );
		if ( ! $this->snapshot || $this->snapshot[0] !== $raw ) {
			// Current Settings API writes already index validated rows by source.
			// Revalidate the matched row at runtime and the entire list on edits.
			if ( function_exists( 'is_admin' ) && ! is_admin() && in_array( $raw['version'] ?? null, array( 6, 7, 8, 9, self::VERSION ), true ) && is_array( $raw['redirects'] ?? null ) ) {
				$input = $raw;
				unset( $input['redirects'] );
				$value              = $this->sanitize( $input );
				$value['redirects'] = $raw['redirects'];
			} else {
				$value = $this->sanitize( $raw );
			}
			$this->snapshot = array( $raw, $value );
		}
		return $this->snapshot[1];
	}

	/**
	 * Normalize legacy values and discard fields outside the current schema.
	 *
	 * @param mixed $input Submitted or persisted option value.
	 * @return array Normalized settings.
	 */
	public function sanitize( mixed $input ): array {
		$settings = $this->defaults();
		if ( ! is_array( $input ) ) {
			return $settings;
		}
		$submitted = is_array( $input['modules'] ?? null ) ? $input['modules'] : array();

		foreach ( $this->module_defaults as $id => $default ) {
			$settings['modules'][ $id ] = match ( $submitted[ $id ] ?? null ) {
				true, 1, '1' => true,
				false, 0, '0' => false,
				default => $default,
			};
		}

		$stored_templates            = is_array( $input['title_templates'] ?? null ) ? $input['title_templates'] : array();
		$settings['title_templates'] = $this->sanitize_templates( $stored_templates );
		$settings['delete_data']     = in_array( $input['delete_data'] ?? false, array( true, 1, '1' ), true );
		$settings['appearance']      = Rules::settings( $input['appearance'] ?? null );
		$settings['health']          = Health\Options::sanitize( $input['health'] ?? null );
		$settings['social']          = Options::settings( $input['social'] ?? null );
		$settings['sitemaps']        = Policy::settings( $input['sitemaps'] ?? null );
		$images                      = is_array( $input['image-seo'] ?? null ) ? $input['image-seo'] : array();
		foreach ( Images\Templates::FIELDS as $field ) {
			$settings['image-seo'][ $field ] = in_array( $images[ $field ] ?? false, array( true, 1, '1' ), true );
			$key                             = $field . '_template';
			if ( isset( $images[ $key ] ) ) {
				$settings['image-seo'][ $key ] = mb_substr( $this->sanitize_template( $images[ $key ] ), 0, 300, 'UTF-8' );
			}
		}
		$settings['cleanup']      = CleanupRules::settings( $input['cleanup'] ?? ( in_array( $input['version'] ?? null, range( 1, self::VERSION - 1 ), true ) ? null : UX\Presets::CLEAN ) );
		$settings['redirects']    = RedirectRules::normalize( $input['redirects'] ?? null );
		$settings['workspace']    = WorkspaceOptions::settings( $input['workspace'] ?? null );
		$settings['blocks']       = BlockOptions::settings( $input['blocks'] ?? null );
		$settings['ai-discovery'] = AiOptions::settings( $input['ai-discovery'] ?? null );
		$settings['broken-links'] = BrokenOptions::settings( $input['broken-links'] ?? null );
		$settings['schema']       = SchemaOptions::settings( $input['schema'] ?? null );
		$settings['woocommerce']  = WooOptions::settings( $input['woocommerce'] ?? null );
		$settings['markdown']     = MarkdownOptions::settings( $input['markdown'] ?? null );
		$settings['auto-links']   = AutoLinksOptions::settings( $input['auto-links'] ?? null );
		$settings['access']       = AccessOptions::settings( $input['access'] ?? null );

		return $settings;
	}

	/**
	 * Sanitize a Settings API submission while preserving other tabs' settings.
	 *
	 * @param mixed $input Submitted option value.
	 * @return array Normalized settings.
	 */
	public function sanitize_submission( mixed $input ): array {
		$current = $this->get();
		if ( isset( $input['redirect_change'] ) ) {
			try {
				$current['redirects'] = RedirectRules::change( $current['redirects'], $input['redirect_change'], home_url( '/' ) );
			} catch ( \InvalidArgumentException $error ) {
				add_settings_error( self::OPTION, 'mrqseo_redirect_error', esc_html( $error->getMessage() ) );
			}
			return $current;
		}
		if ( is_array( $input ) && is_array( $input['social'] ?? null ) && array_key_exists( 'image', $input['social'] ) ) {
			$image = Options::image_id( $input['social']['image'] );
			if ( $image !== $current['social']['image'] && $image && ( ! wp_attachment_is_image( $image ) || ! current_user_can( 'read_post', $image ) ) ) {
				$input['social']['image'] = $current['social']['image'];
			}
		}
		if ( ! is_array( $input ) ) {
			return $current;
		}
		if ( ( array_key_exists( 'access', $input ) || array_key_exists( 'delete_data', $input ) ) && function_exists( 'current_user_can' ) && ! current_user_can( 'manage_options' ) ) {
			unset( $input['access'], $input['delete_data'] );
		}
		if ( ! self::$restoring ) {
			$input = UX\Presets::apply( $input, $current );
			if ( is_array( $input['ai-discovery'] ?? null ) ) {
				$input['ai-discovery'] = AiOptions::merge( $current['ai-discovery'], $input['ai-discovery'] );
			}
		}
		return $this->sanitize( self::$restoring ? array_replace( $current, $input ) : array_replace_recursive( $current, $input ) );
	}

	/**
	 * Normalize the built-in templates and overrides for registered public types.
	 *
	 * @param array $input Submitted or stored templates.
	 * @return array Safe context and post type templates.
	 */
	private function sanitize_templates( array $input ): array {
		$contexts  = self::TITLE_TEMPLATES;
		$submitted = is_array( $input['contexts'] ?? null ) ? $input['contexts'] : array();
		foreach ( $contexts as $key => $default ) {
			$value            = $this->sanitize_template( $submitted[ $key ] ?? null );
			$contexts[ $key ] = '' === $value ? $default : $value;
		}

		$overrides = array();
		if ( is_array( $input['post_types'] ?? null ) ) {
			foreach ( $input['post_types'] as $type => $template ) {
				$value = $this->sanitize_template( $template );
				if ( '' !== $value && preg_match( '/\A[a-z0-9_-]{1,20}\z/', (string) $type ) ) {
					$overrides[ $type ] = $value;
				}
			}
		}

		$taxonomies = array();
		if ( is_array( $input['taxonomies'] ?? null ) ) {
			foreach ( $input['taxonomies'] as $taxonomy => $template ) {
				$value = $this->sanitize_template( $template );
				if ( '' !== $value && preg_match( '/\A[a-z0-9_-]{1,32}\z/', (string) $taxonomy ) ) {
					$taxonomies[ $taxonomy ] = $value;
				}
			}
		}

		return array(
			'contexts'   => $contexts,
			'post_types' => $overrides,
			'taxonomies' => $taxonomies,
		);
	}

	/**
	 * Sanitize a template without stripping hexadecimal-looking placeholders.
	 *
	 * @param mixed $value Submitted template field.
	 * @return string Plain template text.
	 */
	private function sanitize_template( mixed $value ): string {
		return is_string( $value ) ? trim( wp_strip_all_tags( wp_check_invalid_utf8( $value ), true ) ) : '';
	}
}
