<?php
/**
 * Guided setup and reversible recommendations.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

use FlagshipSEO\Analysis\Worker;
use FlagshipSEO\Background\Manager;
use FlagshipSEO\Health\Runner;
use FlagshipSEO\Images\Templates;
use FlagshipSEO\Modules\Schema;
use FlagshipSEO\Settings;

/** Only server-registered proposals can be reviewed or applied. */
final class Fixes {
	/**
	 * Issue keys mapped to a proposal and an optional writer.
	 *
	 * @var array
	 */
	private static array $issues = array();

	/**
	 * A proposal returns a description and the state required by the writer.
	 *
	 * @param string        $scope Health or analysis.
	 * @param string        $id Issue identifier.
	 * @param callable      $proposal Returns an array or an empty array when unsafe.
	 * @param callable|null $fix Apply the reviewed proposal.
	 */
	public static function register( string $scope, string $id, callable $proposal, ?callable $fix = null ): void {
		self::$issues[ $scope . '-' . $id ] = array( $proposal, $fix );
	}

	/**
	 * Register local fixes and the admin endpoint.
	 *
	 * @param Settings $settings Registered settings service.
	 */
	public static function boot( Settings $settings ): void {
		self::register(
			'health',
			'sitemap',
			static function () use ( $settings ) {
				return get_option( 'blog_public' ) && ! $settings->get()['modules']['sitemaps'] ? array( 'text' => Copy::text( 'sitemaps.enable' ) ) : array();
			},
			static function () use ( $settings ) {
				$options                        = $settings->get();
				$options['modules']['sitemaps'] = true;
				return update_option( Settings::OPTION, $options );
			}
		);
		self::register( 'health', 'identity', array( self::class, 'identity' ), array( self::class, 'save_identity' ) );
		self::register( 'analysis', 'image-alt', array( self::class, 'picture' ), array( self::class, 'fill' ) );
		self::register(
			'health',
			'duplicate-move',
			static function () use ( $settings ) {
				$options = $settings->get();
				if ( ! $options['modules']['redirects'] ) {
					return array();
				}
				$rules = $options['redirects'];
				foreach ( $rules as $key => $row ) {
					$path = explode( '?', $key, 2 )[0];
					if ( $path !== $key && $row['enabled'] && isset( $rules[ $path ] ) && array_replace( $row, array( 'source' => $path ) ) === $rules[ $path ] ) {
						return array(
							'text' => Copy::text( 'redirects.redundant' ) . ' ' . $key,
							'key'  => $key,
							'row'  => $row,
						);
					}
				}
				return array();
			},
			static function ( $plan ) use ( $settings ) {
				$rules = $settings->get()['redirects'];
				unset( $rules[ $plan['key'] ] );
				$settings->restore( array( 'redirects' => $rules ) );
				return $rules === $settings->get()['redirects'];
			}
		);
		do_action( 'mrqseo_register_fixes' );
		add_action( 'admin_post_mrqseo_fix', array( self::class, 'submit' ) );
	}

	/** Prefer the original WordPress identity. Never replace a filled field. */
	public static function identity(): array {
		if ( ! current_user_can( 'manage_options' ) ) {
			return array();
		}
		$defaults = get_option( Detection::STATE )['identity'] ?? array();
		$values   = Schema::values();
		$title    = $values['site_title'];
		if ( '' === $title ) {
			$title = ! empty( $defaults['site_title'] ) ? $defaults['site_title'] : wp_parse_url( home_url(), PHP_URL_HOST );
		}
		$changes = array();
		if ( '' === $values['site_title'] && $title ) {
			$changes['blogname'] = $title;
		}
		if ( '' === $values['tagline'] && $title ) {
			$changes['blogdescription'] = ! empty( $defaults['tagline'] ) ? $defaults['tagline'] : str_replace( '{site}', $title, Copy::text( 'schema.welcome' ) );
		}
		return $changes ? array(
			'text'    => Copy::text( 'schema.proposal' ) . ' ' . implode( ' / ', $changes ),
			'changes' => $changes,
		) : array();
	}

	/**
	 * Record each separate WordPress setting for guarded undo.
	 *
	 * @param array $plan Confirmed identity.
	 */
	public static function save_identity( array $plan ): bool {
		$changes = is_array( $plan['changes'] ?? null ) ? $plan['changes'] : array();
		if ( ! current_user_can( 'manage_options' ) || ! $changes ) {
			return false;
		}
		$values = array();
		foreach ( $changes as $key => $value ) {
			if ( ! in_array( $key, array( 'blogname', 'blogdescription' ), true ) || '' !== trim( (string) get_option( $key ) ) ) {
				return false;
			}
			$clean = sanitize_text_field( $value );
			if ( '' === $clean ) {
				return false;
			}
			$values[ $key ] = $clean;
		}
		$written = array();
		foreach ( $values as $key => $value ) {
			$before = get_option( $key );
			if ( ! update_option( $key, $value ) ) {
				foreach ( $written as $written_key => $written_before ) {
					update_option( $written_key, $written_before );
				}
				return false;
			}
			$written[ $key ] = $before;
		}
		foreach ( $written as $key => $before ) {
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
		return true;
	}

	/**
	 * Use only local attachments identified in a background check.
	 *
	 * @param int $post Reviewed page.
	 */
	public static function picture( int $post ): array {
		if ( ! $post || ! current_user_can( 'edit_post', $post ) || ! current_user_can( 'upload_files' ) || get_post_meta( $post, Worker::PENDING, true ) || in_array( 'image-alt', (array) get_post_meta( $post, Worker::IGNORED, true ), true ) ) {
			return array();
		}
		$report   = get_post_meta( $post, Worker::RESULT, true );
		$warnings = array_filter( $report['checks'] ?? array(), static fn( $row ) => 'image-alt' === $row['id'] && 'warning' === $row['severity'] );
		if ( ! $warnings || '' !== get_post_field( 'post_password', $post, 'raw' ) ) {
			return array();
		}
		$settings = Settings::site()->get();
		if ( ! $settings['modules']['image-seo'] || ! $settings['modules']['analysis'] || ( $report['modified'] ?? null ) !== get_post_field( 'post_modified_gmt', $post, 'raw' ) ) {
			return array();
		}
		foreach ( $report['pictures'] ?? array() as $id ) {
			if ( ! wp_attachment_is_image( $id ) || ! current_user_can( 'edit_post', $id ) || metadata_exists( 'post', $id, Templates::ALT ) ) {
				continue;
			}
			$url   = wp_get_attachment_url( $id );
			$value = sanitize_text_field( Templates::expand( $settings['image-seo']['alt_template'], Templates::values( (string) $url, get_post( $post ), get_post( $id ) ) ) );
			if ( $value && $url && mb_strlen( $value ) <= 500 ) {
				return array(
					'text'  => Copy::text( 'image-seo.proposal' ) . ' ' . $value,
					'value' => $value,
					'id'    => $id,
					'post'  => $post,
					'url'   => $url,
				);
			}
		}
		return array();
	}

	/**
	 * Only the exact missing state may receive a suggested description.
	 *
	 * @param array $plan Reviewed attachment.
	 */
	public static function fill( array $plan ): bool {
		$id    = $plan['id'];
		$value = $plan['value'];
		$ok    = \FlagshipSEO\Images\Library::write( $id, hash( 'sha256', wp_json_encode( array() ) ), $value );
		if ( ! $ok ) {
			return false;
		}
		Activity::log(
			'image-seo',
			Copy::text( 'image-seo.filled' ) . ' #' . $id,
			'picture_text',
			array(
				'id'    => $id,
				'value' => $value,
				'post'  => $plan['post'],
			)
		);
		$post = get_post( $plan['post'] );
		if ( $post instanceof \WP_Post ) {
			\FlagshipSEO\Content_Source::expire( $post );
			Worker::queue( $post->ID );
		}
		return true;
	}

	/**
	 * Never accept a callback or proposed content from a request.
	 *
	 * @param string $key Registered issue.
	 * @param int    $post Page ID.
	 */
	public static function plan( string $key, int $post = 0 ): array {
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) || empty( self::$issues[ $key ][1] ) ) {
			return array();
		}
		return call_user_func( self::$issues[ $key ][0], $post );
	}

	/**
	 * An ordinary link also works inside the WordPress post form.
	 *
	 * @param string $key Registered issue.
	 * @param int    $post Page ID.
	 */
	public static function button( string $key, int $post = 0 ): bool {
		if ( ! self::plan( $key, $post ) ) {
			return false;
		}
		$url = add_query_arg(
			array(
				'review_fix' => '1',
				'issue'      => $key,
				'page_id'    => $post,
				'_wpnonce'   => wp_create_nonce( 'review_' . $key . '_' . $post ),
			),
			Navigation::url()
		);
		echo '<a class="button" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( Copy::text( 'ui.fix-now' ) ) . '</a>';
		return true;
	}

	/** Review on GET. Rebuild and verify the exact proposal before a signed POST. */
	public static function submit(): void {
		$key   = isset( $_REQUEST['issue'] ) ? sanitize_key( wp_unslash( $_REQUEST['issue'] ) ) : '';
		$post  = isset( $_REQUEST['page_id'] ) ? absint( $_REQUEST['page_id'] ) : 0;
		$write = isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) );
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			wp_die( esc_html( Copy::text( 'ui.denied' ) ) );
		}
		if ( ! $write ) {
			check_admin_referer( 'review_' . $key . '_' . $post );
		}
		$plan = self::plan( $key, $post );
		if ( ! $plan ) {
			wp_die( esc_html( Copy::text( 'ui.stale-fix' ) ) );
		}
		$nonce = 'apply_' . $key . '_' . $post . '_' . hash( 'sha256', wp_json_encode( $plan ) );
		if ( $write ) {
			check_admin_referer( $nonce );
			if ( ! call_user_func( self::$issues[ $key ][1], $plan ) ) {
				wp_die( esc_html( Copy::text( 'ui.stale-fix' ) ) );
			}
			if ( Settings::site()->get()['modules']['health'] ) {
				Manager::schedule( Runner::JOB );
			}
			wp_safe_redirect( Navigation::url( 'activity' ) );
			exit;
		}
		if ( 'dashboard' !== Navigation::screen() || '1' !== Navigation::param( 'review_fix' ) ) {
			wp_die( esc_html( Copy::text( 'ui.denied' ) ) );
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( Copy::text( 'ui.review-fix' ) ); ?></h1>
			<?php if ( 'analysis-image-alt' === $key ) : ?>
				<?php echo wp_kses_post( wp_get_attachment_image( $plan['id'], 'medium' ) ); ?>
			<?php endif; ?>
			<p><?php echo esc_html( $plan['text'] ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="mrqseo_fix">
				<input type="hidden" name="issue" value="<?php echo esc_attr( $key ); ?>">
				<input type="hidden" name="page_id" value="<?php echo absint( $post ); ?>">
				<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( $nonce ) ); ?>">
				<button class="button button-primary"><?php echo esc_html( Copy::text( 'ui.confirm-fix' ) ); ?></button>
				<a class="button" href="<?php echo esc_url( Navigation::url() ); ?>"><?php echo esc_html( Copy::text( 'ui.cancel-fix' ) ); ?></a>
			</form>
		</div>
		<?php
	}
}
