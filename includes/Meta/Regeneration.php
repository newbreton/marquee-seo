<?php
/**
 * Resumable description regeneration for existing content.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Meta;

use FlagshipSEO\UX\Copy;

use FlagshipSEO\Background\Manager;

/** A single site-wide queue with a durable cursor, separate from user settings. */
final class Regeneration {
	public const JOB   = 'mrqseo_regenerate_descriptions';
	public const STATE = 'mrqseo_description_progress';

	/** Register the worker and administrator-only controls. */
	public static function register(): void {
		add_action( 'wp_ajax_mrqseo_progress', array( self::class, 'progress' ) );
		add_action( 'mrqseo_recover_descriptions', array( self::class, 'recover' ) );
		add_action( self::JOB, array( self::class, 'run' ) );
		add_action( 'admin_post_' . self::JOB, array( self::class, 'submit' ) );
		add_action( 'mrqseo_diagnostics', array( self::class, 'render' ) );
	}

	/** Repair a lost continuation, including one lost to a worker timeout. */
	public static function recover(): void {
		$state = get_option( self::STATE );
		if ( $state && ! $state['complete'] ) {
			self::schedule( $state['token'] );
		}
	}

	/** Return the current administrator controls for a live status update. */
	public static function progress(): void {
		check_ajax_referer( 'mrqseo_progress' );
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			wp_send_json_error( null, 403 );
		}
		ob_start();
		self::render();
		wp_send_json_success( ob_get_clean() );
	}

	/** Show progress even when the conflict notice module is disabled. */
	public static function render(): void {
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			return;
		}
		$state   = get_option( self::STATE );
		$running = $state && ! $state['complete'];
		if ( $running && ! wp_doing_ajax() ) {
			$file = dirname( __DIR__, 2 ) . '/flagship-seo.php';
			wp_enqueue_script( 'mrqseo-progress', plugins_url( 'assets/progress.js', $file ), array(), get_file_data( $file, array( 'version' => 'Version' ) )['version'], true );
		}
		?>
		<section id="mrqseo-progress" data-nonce="<?php echo esc_attr( wp_create_nonce( 'mrqseo_progress' ) ); ?>" data-active="<?php echo $running ? '1' : '0'; ?>">
		<h2><?php echo esc_html( Copy::text( 'meta.refresh' ) ); ?></h2>
		<p><?php echo esc_html( Copy::text( 'meta.explain' ) ); ?></p>
		<?php if ( $state ) : ?>
			<p role="status">
				<strong><?php echo esc_html( $running ? Copy::text( 'meta.running' ) : Copy::text( 'meta.done' ) ); ?></strong>
				<?php
				printf(
					/* translators: 1: Generated descriptions, 2: Skipped posts, 3: Unavailable posts. */
					esc_html( Copy::text( 'meta.result' ) ),
					(int) $state['generated'],
					(int) $state['skipped'],
					(int) $state['unavailable']
				);
				?>
			</p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( self::JOB ); ?>">
			<?php wp_nonce_field( self::JOB ); ?>
			<?php if ( ! $running ) : ?>
				<button class="button button-primary" name="operation" value="start"><?php echo esc_html( Copy::text( 'meta.start' ) ); ?></button>
			<?php else : ?>
				<?php if ( ! wp_next_scheduled( self::JOB, array( $state['token'] ) ) ) : ?>
					<button class="button" name="operation" value="resume"><?php echo esc_html( Copy::text( 'meta.resume' ) ); ?></button>
				<?php endif; ?>
				<button class="button" name="operation" value="cancel"><?php echo esc_html( Copy::text( 'meta.cancel' ) ); ?></button>
			<?php endif; ?>
		</form>
		</section>
		<h2><?php echo esc_html( Copy::text( 'meta.conflicts' ) ); ?></h2>
		<?php
	}

	/** Only queue work here. Reading post content is reserved for Cron. */
	public static function submit(): void {
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			wp_die( esc_html( Copy::text( 'ui.denied' ) ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::JOB );
		$operation = isset( $_POST['operation'] ) && is_string( $_POST['operation'] ) ? sanitize_key( wp_unslash( $_POST['operation'] ) ) : '';
		if ( ! self::control( $operation ) ) {
			wp_die( esc_html( Copy::text( 'meta.busy' ) ), '', array( 'response' => 409 ) );
		}
		wp_safe_redirect( \FlagshipSEO\UX\Navigation::url( 'diagnostics' ) );
		exit;
	}

	/**
	 * Serialize requests with active batches.
	 *
	 * @param string $operation Requested command.
	 */
	private static function control( string $operation ): bool {
		return Manager::exclusive(
			self::JOB,
			static function () use ( $operation ) {
				wp_cache_delete( self::STATE, 'options' );
				$state = get_option( self::STATE );
				if ( 'cancel' === $operation && $state ) {
					if ( ! delete_option( self::STATE ) ) {
						return false;
					}
					wp_clear_scheduled_hook( 'mrqseo_recover_descriptions' );
					wp_clear_scheduled_hook( self::JOB, array( $state['token'] ) );
				} elseif ( 'start' === $operation && ( ! $state || $state['complete'] ) ) {
					return self::start();
				} elseif ( 'resume' === $operation && $state && ! $state['complete'] ) {
					self::schedule( $state['token'] );
				}
				return true;
			}
		);
	}

	/** Initialize an empty cursor. */
	public static function start(): bool {
		$token = wp_generate_uuid4();
		update_option(
			self::STATE,
			array(
				'token'       => $token,
				'cursor'      => 0,
				'generated'   => 0,
				'skipped'     => 0,
				'unavailable' => 0,
				'complete'    => false,
			),
			false
		);
		if ( ( get_option( self::STATE )['token'] ?? null ) !== $token ) {
			return false;
		}
		delete_option( self::JOB . '_failures' );
		self::schedule( $token );
		return true;
	}

	/** Retry from the durable cursor twice, then leave the resume control available. */
	private static function failed(): void {
		$key   = self::JOB . '_failures';
		$count = 1 + (int) get_option( $key, 0 );
		update_option( self::JOB . '_error', time(), false );
		if ( ! update_option( $key, $count, false ) || $count > 2 ) {
			wp_clear_scheduled_hook( 'mrqseo_recover_descriptions' );
		} elseif ( ! wp_next_scheduled( 'mrqseo_recover_descriptions' ) ) {
			wp_schedule_single_event( time() + 180, 'mrqseo_recover_descriptions' );
		}
	}

	/**
	 * Queue one continuation per run.
	 *
	 * @param string $token Run identifier.
	 */
	private static function schedule( string $token ): void {
		Manager::schedule( self::JOB, array( $token ) );
		if ( ! wp_next_scheduled( 'mrqseo_recover_descriptions' ) ) {
			wp_schedule_single_event( time() + 180, 'mrqseo_recover_descriptions' );
		}
	}

	/**
	 * Process at most five posts, stopping early after slow loopback reads.
	 *
	 * @param string $token Run identifier.
	 */
	public static function run( string $token ): void {
		Manager::run( self::JOB, static fn() => self::batch( $token ) );
	}

	/**
	 * Process a single exclusively claimed batch.
	 *
	 * @param string $token Run identifier.
	 */
	private static function batch( string $token ): void {
		global $wpdb;
		$state = get_option( self::STATE );
		if ( ! wp_doing_cron() || ! $state || $state['complete'] || $token !== $state['token'] ) {
			return;
		}
		$limit   = max( 1, min( 5, (int) apply_filters( 'mrqseo_description_batch_size', 5 ) ) );
		$started = microtime( true );
		$after   = static function ( $where, $query ) use ( $state, $wpdb ) {
			if ( $query->get( 'mrqseo_regeneration' ) ) {
				$where .= $wpdb->prepare( " AND {$wpdb->posts}.ID > %d", $state['cursor'] );
			}
			return $where;
		};
		$types   = array_filter( get_post_types( array( 'public' => true ), 'objects' ), 'is_post_type_viewable' );
		unset( $types['attachment'] );
		add_filter( 'posts_where', $after, 10, 2 );
		try {
			$posts = get_posts(
				array(
					'mrqseo_regeneration'    => true,
					'post_type'              => array_keys( $types ),
					'post_status'            => 'publish',
					'has_password'           => false,
					'orderby'                => 'ID',
					'order'                  => 'ASC',
					'posts_per_page'         => $limit + 1,
					'suppress_filters'       => false,
					'update_post_term_cache' => false,
				)
			);
		} finally {
			remove_filter( 'posts_where', $after, 10 );
		}
		if ( ! $posts && '' !== $wpdb->last_error ) {
			self::failed();
			return;
		}
		$processed = 0;
		foreach ( $posts as $post ) {
			if ( $limit === $processed || ( $processed && 8 <= microtime( true ) - $started ) ) {
				break;
			}
			wp_cache_delete( self::STATE, 'options' );
			if ( ( get_option( self::STATE )['token'] ?? null ) !== $token ) {
				return;
			}
			if ( '' === Fields::get( $post, 'description' ) ) {
				\FlagshipSEO\Content_Source::expire( $post );
			}
			$result = Descriptions::regenerate( $post );
			if ( 'unavailable' === $result ) {
				wp_schedule_single_event( time() + 6 * MINUTE_IN_SECONDS, Descriptions::JOB, array( $post->ID, true ) );
			}
			++$state[ $result ];
			++$processed;
			$state['cursor'] = $post->ID;
		}
		wp_cache_delete( self::STATE, 'options' );
		if ( ( get_option( self::STATE )['token'] ?? null ) !== $token ) {
			return;
		}
		$state['complete'] = count( $posts ) === $processed;
		if ( ! update_option( self::STATE, $state, false ) && get_option( self::STATE ) !== $state ) {
			self::failed();
			return;
		}
		delete_option( self::JOB . '_failures' );
		delete_option( self::JOB . '_error' );
		if ( $state['complete'] ) {
			wp_clear_scheduled_hook( 'mrqseo_recover_descriptions' );
		} else {
			self::schedule( $token );
		}
	}
}
