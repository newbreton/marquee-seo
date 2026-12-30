<?php
/**
 * Guided setup and reversible recommendations.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

use FlagshipSEO\Settings;
use FlagshipSEO\Images\Templates;

/** Record persistent effects once, never on each public page view. */
final class Changes {
	/**
	 * A backup has a single, combined undo.
	 *
	 * @var bool
	 */
	private static bool $importing = false;

	/**
	 * Register the same Settings instance used by the Settings API.
	 *
	 * @param Settings $settings Settings service.
	 */
	public static function boot( Settings $settings ): void {
		Activity::register_handler(
			'settings_group',
			static function ( $context ) use ( $settings ) {
				$before = $context['before'];
				if ( isset( $before['access'] ) && ! current_user_can( 'manage_options' ) ) {
					return false;
				}
				$current = array_intersect_key( $settings->get(), $before );
				if ( ! $before || array_diff_key( $before, array_flip( array( 'cleanup', 'redirects', 'appearance', 'modules', 'image-seo', 'title_templates', 'social', 'sitemaps', 'health', 'workspace', 'blocks', 'ai-discovery', 'broken-links', 'schema', 'woocommerce', 'markdown', 'auto-links', 'access', 'version' ) ) ) || ! hash_equals( $context['after'], self::digest( $current ) ) ) {
					return false;
				}
				if ( isset( $before['social']['image'] ) && $before['social']['image'] !== $settings->sanitize_submission( $before )['social']['image'] ) {
					return false;
				}
				$settings->restore( $before );
				return array_intersect_key( $settings->get(), $before ) === $before;
			}
		);
		Activity::register_handler(
			'picture_batch',
			static fn( $context ) => current_user_can( 'upload_files' ) && \FlagshipSEO\Images\Replace::transition( $context['token'], 'undo' )
		);
		Activity::register_handler(
			'picture_text',
			static function ( $context ) use ( $settings ) {
				$id = $context['id'];
				if ( ! current_user_can( 'upload_files' ) || ! current_user_can( 'edit_post', $id ) || ! wp_attachment_is_image( $id ) || get_post_meta( $id, Templates::ALT, false ) !== array( $context['value'] ) ) {
					return false;
				}
				$ok = \FlagshipSEO\Images\Library::write( $id, self::digest( array( $context['value'] ) ), null );
				if ( $ok && ! empty( $context['post'] ) && current_user_can( 'edit_post', $context['post'] ) && get_post( $context['post'] ) ) {
					\FlagshipSEO\Content_Source::expire( get_post( $context['post'] ) );
					if ( $settings->get()['modules']['analysis'] ) {
						\FlagshipSEO\Analysis\Worker::queue( $context['post'] );
					}
				}
				return $ok;
			}
		);
		Activity::register_handler(
			'identity_field',
			static function ( $context ) {
				$key = $context['key'];
				return current_user_can( 'manage_options' ) && in_array( $key, array( 'blogname', 'blogdescription' ), true ) && get_option( $key ) === $context['value'] && update_option( $key, $context['before'] );
			}
		);
		Activity::register_handler(
			'profile',
			static function ( $context ) {
				$current = get_option( 'mrqseo_profile', array() );
				if ( empty( $context['after'] ) || ! hash_equals( (string) $context['after'], hash( 'sha256', wp_json_encode( $current ) ) ) ) {
					return false;
				}
				if ( empty( $context['before'] ) ) {
					update_option( 'mrqseo_profile', array(), true );
					return array() === get_option( 'mrqseo_profile' );
				}
				return update_option( 'mrqseo_profile', $context['before'] );
			}
		);
	}

	/**
	 * Compare the exact state of the affected groups.
	 *
	 * @param array $values Settings groups.
	 */
	private static function digest( array $values ): string {
		return hash( 'sha256', wp_json_encode( $values ) );
	}

	/**
	 * Keep only the old values and a fingerprint of the new values.
	 *
	 * @param array $before Previous settings.
	 * @param array $after Updated settings.
	 */
	public static function context( array $before, array $after ): array {
		return array(
			'before' => $before,
			'after'  => self::digest( $after ),
		);
	}

	/**
	 * Group an import into one activity row.
	 *
	 * @param Settings $settings Registered service.
	 * @param array    $before Exportable groups.
	 * @param array    $data Validated replacement.
	 */
	public static function transfer( Settings $settings, array $before, array $data ): void {
		self::$importing = true;
		try {
			$settings->restore( $data );
		} finally {
			self::$importing = false;
		}
		$after = array_intersect_key( $settings->get(), $before );
		if ( $after === $data ) {
			self::record( 'ui', 'ui.imported', $before, $after );
		}
	}

	/**
	 * Bound storage for unusually large backups.
	 *
	 * @param string $module Feature key.
	 * @param string $copy Description key.
	 * @param array  $before Previous values.
	 * @param array  $after Updated values.
	 */
	private static function record( string $module, string $copy, array $before, array $after ): void {
		if ( $before !== $after && strlen( wp_json_encode( $before ) ) <= 2 * MB_IN_BYTES ) {
			Activity::log( $module, Copy::text( $copy ), 'settings_group', self::context( $before, $after ) );
		} else {
			Activity::log( $module, Copy::text( $copy ) );
		}
	}

	/**
	 * Observe validated writes, including manual and automatic changes.
	 *
	 * @param mixed $old Previous option.
	 * @param array $updated New option.
	 */
	public static function settings( $old, array $updated ): bool {
		if ( ! is_array( $old ) ) {
			return false;
		}
		foreach ( $old['modules'] ?? array() as $id => $before ) {
			if ( isset( $updated['modules'][ $id ] ) && $before !== $updated['modules'][ $id ] ) {
				Detection::forget( $id );
			}
		}
		if ( self::$importing ) {
			return false;
		}
		foreach ( array(
			'cleanup'         => 'cleanup',
			'appearance'      => 'search-appearance',
			'redirects'       => 'redirects',
			'image-seo'       => 'image-seo',
			'title_templates' => 'meta',
			'social'          => 'social',
			'sitemaps'        => 'sitemaps',
			'health'          => 'health',
			'workspace'       => 'workspace',
			'blocks'          => 'blocks',
			'ai-discovery'    => 'ai-discovery',
			'broken-links'    => 'broken-links',
			'schema'          => 'schema',
			'woocommerce'     => 'woocommerce',
			'markdown'        => 'markdown',
			'auto-links'      => 'auto-links',
			'access'          => 'access',
		) as $key => $module ) {
			if ( ! isset( $old[ $key ], $updated[ $key ] ) || $old[ $key ] === $updated[ $key ] ) {
				continue;
			}
			$label = $module . '.applied';
			if ( 'redirects' === $key ) {
				$label = match ( count( $updated[ $key ] ) <=> count( $old[ $key ] ) ) {
					1 => 'redirects.created',
					-1 => 'redirects.deleted',
					default => 'redirects.applied',
				};
			}
			self::record( $module, $label, array( $key => $old[ $key ] ), array( $key => $updated[ $key ] ) );
		}
		return true;
	}
}
