<?php
/**
 * Guided site setup.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Health;

use FlagshipSEO\Settings;
use FlagshipSEO\Modules\Schema;
use FlagshipSEO\UX\Activity;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Presets;
use FlagshipSEO\UX\Wizard as Registry;
use FlagshipSEO\Meta\TitleTemplate;

/** Built-in callbacks share one definition for detection, input validation and rendering. */
final class Steps {
	private const FORMATS = array(
		'both'    => Settings::TITLE_TEMPLATES['home'],
		'name'    => '%sitename% %sep% %page%',
		'reverse' => '%tagline% %sep% %sitename% %sep% %page%',
	);
	private const GROUPS  = array(
		'identity'   => array( 'kind', 'site_title', 'tagline', 'owner' ),
		'pictures'   => array( 'logo', 'share' ),
		'profiles'   => array( 'links' ),
		'search'     => array( 'format' ),
		'visibility' => array( 'archives' ),
		'pages'      => array(),
		'cleanup'    => array( 'clean' ),
		'moves'      => array( 'forward' ),
		'images'     => array( 'describe' ),
		'scan'       => array(),
	);
	private const CHOICES = array(
		'kind'     => array( 'blog', 'business', 'store', 'portfolio', 'local' ),
		'owner'    => array( 'person', 'organization' ),
		'format'   => array( 'both', 'name', 'reverse', 'custom' ),
		'archives' => array( 'show', 'single', 'hide', 'custom' ),
	);

	/** Register lazily so the admin locale and site are current. */
	public static function register(): void {
		$priority = 0;
		foreach ( self::GROUPS as $id => $fields ) {
			$priority += 10;
			$copy      = Copy::get( 'wizard.' . $id );
			Registry::register_step(
				$id,
				$priority,
				$copy['label'],
				$copy['help'],
				$copy['example'],
				static fn( $values ) => self::draw( $id, $values ),
				static fn( $input ) => self::save( $id, $input ),
				static fn() => self::values( $id ),
				static fn( $quick = false ) => self::recommend( $id, $quick ),
				true,
				$copy['why'],
				'identity' === $id || ( 'visibility' === $id && ! get_option( 'blog_public' ) )
			);
		}
		foreach ( array( 'health', 'schema', 'meta', 'analysis', 'sitemaps', 'social', 'redirects', 'image-seo', 'cleanup' ) as $id ) {
			Registry::automatic(
				$id,
				Copy::text( 'wizard.' . ( 'cleanup' === $id ? 'cleaning' : $id ) ),
				static fn( $s ) => ! empty( $s['modules'][ $id ] ) && match ( $id ) {
				'image-seo' => $s['image-seo']['alt'],
				'cleanup' => (bool) array_filter( $s['cleanup'] ),
				'redirects' => (bool) array_filter( array_column( $s['redirects'], 'enabled' ) ),
				'sitemaps','schema' => (bool) get_option( 'blog_public' ),
				default => true,
				}
			);
		}
	}

	/**
	 * Module that owns each step's choices.
	 *
	 * @param string $id Step key.
	 */
	private static function module( string $id ): string {
		return match ( $id ) {
			'identity', 'profiles' => 'schema',
			'pictures' => 'social',
			'search' => 'meta',
			'visibility' => 'search-appearance',
			'cleanup' => 'cleanup',
			'moves' => 'redirects',
			'images' => 'image-seo',
			'pages', 'scan' => 'health',
			default => $id,
		};
	}

	/**
	 * Activation supplies switch defaults. In quick setup only fill unchosen pictures,
	 * leaving all existing preferences and optional public links alone.
	 *
	 * @param string $id Step key.
	 * @param bool   $quick Whether the owner delegated the choice.
	 */
	private static function recommend( string $id, bool $quick ): ?array {
		if ( $quick ) {
			$modules = Settings::site()->get()['modules'];
			$feature = self::module( $id );
			if ( 'pictures' !== $id || isset( get_option( 'mrqseo_profile', array() )['picked'] ) || ( isset( $modules[ $feature ] ) && ! $modules[ $feature ] ) ) {
				return null;
			}
		}
		return self::values( $id, true );
	}

	/**
	 * Pre-fill from current settings. Keep custom choices unless explicitly reset.
	 *
	 * @param string $id Step.
	 * @param bool   $recommended Reset to defaults.
	 */
	private static function values( string $id, bool $recommended = false ): array {
		$s    = Settings::site()->get();
		$p    = get_option( 'mrqseo_profile', array() );
		$icon = absint( get_option( 'site_icon' ) );
		if ( $icon && ( ! wp_attachment_is_image( $icon ) || ! current_user_can( 'read_post', $icon ) ) ) {
			$icon = 0;
		}
		$logo = absint( $p['logo'] ?? $icon );
		if ( $logo && ( ! wp_attachment_is_image( $logo ) || ! current_user_can( 'read_post', $logo ) ) ) {
			$logo = $icon;
		}
		$kind     = $p['kind'] ?? ( class_exists( 'WooCommerce' ) ? 'store' : ( 'page' === get_option( 'show_on_front' ) ? 'business' : 'blog' ) );
		$i        = $s['appearance']['indexing'];
		$archives = match ( true ) {
			'redirect' === $i['author'] || ( $i['date'] && 'leave' === $i['author'] ) => 'custom',
			$i['date'] => 'hide',
			'noindex' === $i['author'] => 'single',
			default => 'show',
		};
		$format = array_search( $s['title_templates']['contexts']['home'], self::FORMATS, true );
		$values = Schema::values() + array(
			'kind'     => $kind,
			'owner'    => $p['owner'] ?? ( in_array( $kind, array( 'blog', 'portfolio' ), true ) && ! is_multi_author() ? 'person' : 'organization' ),
			'logo'     => $logo,
			'share'    => $s['social']['image'] ? $s['social']['image'] : ( ! empty( $p['picked'] ) ? 0 : $icon ),
			'links'    => implode( "\n", $p['links'] ?? array() ),
			'format'   => $recommended ? 'both' : ( $format ? $format : 'custom' ),
			'archives' => $recommended ? 'show' : $archives,
			'clean'    => $recommended || ! array_diff_assoc( Presets::CLEAN, $s['cleanup'] ),
			'forward'  => $recommended || $s['modules']['redirects'],
			'describe' => ! $recommended && $s['image-seo']['alt'],
		);
		return array_intersect_key( $values, array_flip( self::GROUPS[ $id ] ) );
	}

	/**
	 * Reject malformed submissions before changing any shared setting.
	 *
	 * @param string $id Registered step.
	 * @param array  $input Sanitized form fields.
	 */
	private static function save( string $id, array $input ): bool {
		$s        = Settings::site()->get();
		$p        = get_option( 'mrqseo_profile', array() );
		$previous = $p;
		$identity = array();
		foreach ( self::GROUPS[ $id ] as $key ) {
			if ( in_array( $key, array( 'clean', 'forward', 'describe' ), true ) && ! in_array( $input[ $key ] ?? null, array( true, false, '0', '1' ), true ) ) {
				return false;
			}
			if ( ! isset( $input[ $key ] ) || ( isset( self::CHOICES[ $key ] ) && ! in_array( $input[ $key ], self::CHOICES[ $key ], true ) ) ) {
				return false;
			}
		}
		switch ( $id ) {
			case 'identity':
				$title = sanitize_text_field( $input['site_title'] );
				if ( '' === $title ) {
					return false;
				}
				$p['kind']  = $input['kind'];
				$p['owner'] = $input['owner'];
				$identity   = array(
					'blogname'        => $title,
					'blogdescription' => sanitize_text_field( $input['tagline'] ),
				);
				break;
			case 'pictures':
				foreach ( array( 'logo', 'share' ) as $key ) {
					$n = (int) $input[ $key ];
					if ( 'share' === $key && (string) $s['social']['image'] === (string) $input[ $key ] ) {
						continue;
					}
					if ( ! ctype_digit( (string) $input[ $key ] ) || ( $n && ( ! wp_attachment_is_image( $n ) || ! current_user_can( 'read_post', $n ) ) ) ) {
						return false;
					}
				}
				$p['logo']            = (int) $input['logo'];
				$p['picked']          = true;
				$s['social']['image'] = (int) $input['share'];
				break;
			case 'profiles':
				$links = array();
				foreach ( preg_split( '/\R/', trim( $input['links'] ) ) as $line ) {
					$line = trim( $line );
					if ( '' === $line ) {
						continue;
					}
					if ( ! filter_var( $line, FILTER_VALIDATE_URL ) || ! preg_match( '~^https?://~i', $line ) || ! wp_parse_url( $line, PHP_URL_HOST ) || wp_parse_url( $line, PHP_URL_USER ) ) {
						return false;
					}
					$link = esc_url_raw( $line, array( 'https', 'http' ) );
					if ( in_array( $link, $links, true ) ) {
						continue;
					}
					if ( count( $links ) >= 20 ) {
						return false;
					}
					$links[] = $link;
				}
				$p['links'] = $links;
				break;
			case 'search':
				$s['title_templates']['contexts']['home'] = self::FORMATS[ $input['format'] ] ?? $s['title_templates']['contexts']['home'];
				break;
			case 'visibility':
				if ( 'custom' !== $input['archives'] ) {
					$s['appearance']['indexing']['author'] = 'show' === $input['archives'] ? 'leave' : 'noindex';
					$s['appearance']['indexing']['date']   = 'hide' === $input['archives'];
				}
				break;
			case 'cleanup':
				$clean = array_fill_keys( array_keys( Presets::CLEAN ), (bool) $input['clean'] );
				if ( array_intersect_key( $s['cleanup'], $clean ) !== $clean ) {
					$s['cleanup'] = array_replace( $s['cleanup'], $clean );
				}
				break;
			case 'moves':
				$s['modules']['redirects'] = (bool) $input['forward'];
				break;
			case 'images':
				$s['image-seo']['alt'] = (bool) $input['describe'];
				break;
			default:
				return true;
		}
		if ( $p && get_option( 'mrqseo_profile', array() ) !== $p && ! update_option( 'mrqseo_profile', $p ) ) {
			return false;
		}
		if ( Settings::site()->get() !== $s && ! update_option( Settings::OPTION, $s ) ) {
			return false;
		}
		if ( $previous !== $p && get_option( 'mrqseo_profile', array() ) === $p ) {
			Activity::log(
				'schema',
				Copy::text( 'schema.profile' ),
				'profile',
				array(
					'before' => $previous,
					'after'  => hash( 'sha256', wp_json_encode( $p ) ),
				)
			);
		}
		$updated = array();
		foreach ( $identity as $key => $value ) {
			$before = (string) get_option( $key );
			if ( $before === $value ) {
				continue;
			}
			if ( ! update_option( $key, $value ) ) {
				foreach ( $updated as $restore_key => $restore_before ) {
					update_option( $restore_key, $restore_before );
				}
				return false;
			}
			$updated[ $key ] = $before;
		}
		foreach ( $updated as $key => $before ) {
			Activity::log(
				'schema',
				Copy::text( 'schema.saved' ),
				'identity_field',
				array(
					'key'    => $key,
					'value'  => get_option( $key ),
					'before' => $before,
				)
			);
		}
		Activity::log( 'health', Copy::text( 'wizard.saved' ) . ' ' . Copy::text( 'wizard.' . $id ) );
		return true;
	}

	/**
	 * Draw a single step inside the signed form.
	 *
	 * @param string $id Step.
	 * @param array  $values Live field values.
	 */
	private static function draw( string $id, array $values ): void {
		$defaults = self::values( $id, true );
		$modules  = Settings::site()->get()['modules'];
		$feature  = self::module( $id );
		if ( isset( $modules[ $feature ] ) && ! $modules[ $feature ] ) {
			echo '<p>' . esc_html( Copy::text( 'wizard.paused' ) ) . '</p>';
		}
		if ( 'visibility' === $id ) {
			echo '<p>' . esc_html( Copy::text( get_option( 'blog_public' ) ? 'wizard.public' : 'wizard.private' ) ) . '</p>';
			if ( ! get_option( 'blog_public' ) ) {
				Field::register(
					'wizard.confirm',
					array(
						'level'       => 'basic',
						'recommended' => false,
						'risk'        => 'high',
					)
				);
				Field::render(
					'wizard.confirm',
					'checkbox',
					array(
						'record' => true,
						'name'   => 'confirm',
						'value'  => false,
					)
				);
				Wizard::button( 'allow' );
			}
		}
		if ( 'cleanup' === $id ) {
			echo '<ul class="ul-disc"><li>' . esc_html( Copy::text( 'wizard.version' ) ) . '</li><li>' . esc_html( Copy::text( 'wizard.short' ) ) . '</li></ul>';
		}
		foreach ( $values as $key => $value ) {
			$copy = match ( $key ) {
				'site_title' => 'schema.title',
				'tagline' => 'schema.tagline',
				default => 'wizard.' . $key,
			};
			$type = match ( $key ) {
				'links' => 'textarea',
				'logo', 'share' => 'image',
				'clean', 'forward', 'describe' => 'checkbox',
				default => isset( self::CHOICES[ $key ] ) ? 'select' : 'text',
			};
			Field::register(
				$copy,
				array(
					'level'       => 'basic',
					'recommended' => $defaults[ $key ],
				)
			);
			$args = array(
				'name'     => 'answers[' . $key . ']',
				'value'    => $value,
				'required' => 'site_title' === $key,
				'record'   => true,
			);
			foreach ( self::CHOICES[ $key ] ?? array() as $choice ) {
				if ( 'custom' !== $choice || 'custom' === $value ) {
					$args['choices'][ $choice ] = Copy::text( 'wizard.' . $choice );
				}
			}
			if ( 'image' === $type ) {
				echo '<div data-mrqseo-social>';
				$args['image'] = $value ? wp_get_attachment_image_url( $value, 'medium' ) : '';
				Field::render( $copy, $type, $args );
				echo '</div><noscript><p>' . esc_html( Copy::text( 'wizard.media' ) ) . '</p>';
				Field::render( $copy, 'number', $args );
				echo '</noscript>';
			} else {
				Field::render( $copy, $type, $args );
			}
		}
		if ( 'search' === $id ) {
			$identity = Schema::values();
			$tokens   = array(
				'sitename' => $identity['site_title'],
				'tagline'  => $identity['tagline'],
				'sep'      => '-',
			);
			$titles   = array();
			foreach ( self::FORMATS + array( 'custom' => Settings::site()->get()['title_templates']['contexts']['home'] ) as $key => $template ) {
				$titles[ $key ] = TitleTemplate::render( $template, static fn( $name ) => $tokens[ $name ] ?? '' );
			}
			echo '<aside class="mrqseo-example"><h3>' . esc_html( Copy::text( 'wizard.preview' ) ) . '</h3><small>' . esc_html( home_url( '/' ) ) . '</small><p aria-live="polite" data-example="' . esc_attr( wp_json_encode( $titles ) ) . '">' . esc_html( $titles[ $values['format'] ] ) . '</p>' . esc_html( $identity['tagline'] ) . '</aside>';
		}
		if ( in_array( $id, array( 'pages', 'scan' ), true ) && $modules['health'] ) {
			Wizard::results( $id );
		}
	}
}
