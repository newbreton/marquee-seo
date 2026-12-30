<?php
/**
 * Flagship SEO admin framework.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

use FlagshipSEO\Settings;

/** A site-local journal with server-selected undo callbacks. */
final class Activity {
	public const VERSION = 'mrqseo_activity_schema';
	/**
	 * Named undo callbacks.
	 *
	 * @var array
	 */
	private static array $handlers = array();
	/**
	 * Prevent recursive journal entries while undoing.
	 *
	 * @var bool
	 */
	private static bool $undoing = false;

	/** Connect admin actions and automatic changes. */
	public static function boot(): void {
		add_action( 'admin_init', array( self::class, 'install' ) );
		add_action( 'admin_post_mrqseo_undo', array( self::class, 'submit' ) );
		add_action( 'add_option_' . Settings::OPTION, array( self::class, 'settings' ), 10, 2 );
		add_action( 'update_option_' . Settings::OPTION, array( self::class, 'settings' ), 10, 2 );
		add_action( 'added_post_meta', array( self::class, 'generated' ), 10, 4 );
		add_action( 'updated_post_meta', array( self::class, 'generated' ), 10, 4 );
		add_action(
			'set_transient_mrqseo_sitemap_html',
			static function ( $state ) {
				if ( ! empty( $state['complete'] ) && wp_doing_cron() ) {
					self::log( 'sitemaps', Copy::text( 'sitemaps.built' ) );
				}
			}
		);
		self::register_handler(
			'module',
			static function ( $context ) {
				$options = get_option( Settings::OPTION );
				$key     = $context['key'];
				if ( ( $options['modules'][ $key ] ?? null ) !== $context['after'] ) {
					return false;
				}
				$options['modules'][ $key ] = $context['before'];
				return update_option( Settings::OPTION, $options );
			}
		);
		self::register_handler(
			'generated',
			static function ( $context ) {
				$id  = $context['post'];
				$key = $context['key'];
				if ( ! current_user_can( 'edit_post', $id ) || ! in_array( $key, array( \FlagshipSEO\Meta\Fields::GENERATED, \FlagshipSEO\Social\Images::CACHE ), true ) ) {
					return false;
				}
				$current = get_post_meta( $id, $key, true );
				return hash( 'sha256', wp_json_encode( $current ) ) === $context['hash'] && delete_post_meta( $id, $key, $current );
			}
		);
		do_action( 'mrqseo_register_undo_handlers' );
	}

	/** Create or upgrade once on each site. */
	public static function install(): void {
		if ( '1' === get_option( self::VERSION ) ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$wpdb->prefix}mrqseo_activity (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created bigint(20) unsigned NOT NULL,
			module varchar(64) NOT NULL,
			description text NOT NULL,
			handler varchar(64) NOT NULL DEFAULT '',
			payload longtext NOT NULL,
			undone tinyint(1) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id)
		) $charset;"
		);
		if ( ! $wpdb->last_error ) {
			update_option( self::VERSION, '1', false );
		}
	}

	/**
	 * Register trusted code. No callback names are accepted from the browser.
	 *
	 * @param string   $id Handler ID.
	 * @param callable $callback Return true after a successful reversal.
	 */
	public static function register_handler( string $id, callable $callback ): void {
		self::$handlers[ sanitize_key( $id ) ] = $callback;
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery -- The journal is a dedicated mutable table, capped at 500 records.
	/**
	 * Append and trim by primary key, including when IDs have gaps.
	 *
	 * @param string $module Owning feature.
	 * @param string $description Plain translated text.
	 * @param string $handler Registered undo ID.
	 * @param array  $context Minimal server-owned data.
	 */
	public static function log( string $module, string $description, string $handler = '', array $context = array() ): int {
		if ( self::$undoing || ! trim( $description ) ) {
			return 0;
		}
		global $wpdb;
		self::install();
		$table  = $wpdb->prefix . 'mrqseo_activity';
		$result = $wpdb->insert(
			$table,
			array(
				'created'     => time(),
				'module'      => sanitize_key( $module ),
				'description' => sanitize_text_field( $description ),
				'handler'     => sanitize_key( $handler ),
				'payload'     => wp_json_encode( $context ),
				'undone'      => 0,
			)
		);
		if ( ! $result ) {
			return 0;
		}
		$id = (int) $wpdb->insert_id;
		if ( $id > 500 ) {
			$cutoff = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i ORDER BY id DESC LIMIT 1 OFFSET 499', $table ) );
			if ( $cutoff ) {
				$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE id < %d', $table, $cutoff ) );
			}
		}
		return $id;
	}

	/**
	 * Only fall back to a retained snapshot for rows older than the journal.
	 *
	 * @param int $id Activity ID.
	 */
	public static function expired( int $id ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Read the live retention boundary before undo.
		$first = $wpdb->get_var( $wpdb->prepare( 'SELECT MIN(id) FROM %i', $wpdb->prefix . 'mrqseo_activity' ) );
		return $id > 0 && $id < (int) $first;
	}

	/**
	 * Claim the row atomically so two requests cannot run the same undo.
	 *
	 * @param int $id Activity ID.
	 */
	public static function undo( int $id ): bool {
		global $wpdb;
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			return false;
		}
		$table = $wpdb->prefix . 'mrqseo_activity';
		$row   = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id=%d AND undone=0', $table, $id ) );
		if ( ! $row || ! isset( self::$handlers[ $row->handler ] ) || ! $wpdb->update(
			$table,
			array( 'undone' => 2 ),
			array(
				'id'     => $id,
				'undone' => 0,
			)
		) ) {
			return false;
		}
		$ok            = false;
		self::$undoing = true;
		try {
			$ok = true === self::$handlers[ $row->handler ]( json_decode( $row->payload, true ), $id );
		} catch ( \Throwable $failure ) {
			$ok = false;
		} finally {
			self::$undoing = false;
			$wpdb->update( $table, array( 'undone' => (int) $ok ), array( 'id' => $id ) );
		}
		return $ok;
	}

	/** Show only the current page, without exposing undo payloads. */
	public static function render(): void {
		self::table( false );
	}

	/**
	 * Show a short dashboard list or the full paged history.
	 *
	 * @param bool $recent Only the last ten entries.
	 */
	public static function table( bool $recent ): void {
		global $wpdb;
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			return;
		}
		self::install();
		$page = $recent ? 1 : min( 20, max( 1, absint( Navigation::param( 'paged' ) ) ) );
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id,created,module,description,handler,undone FROM %i ORDER BY id DESC LIMIT 26 OFFSET %d', $wpdb->prefix . 'mrqseo_activity', ( $page - 1 ) * 25 ) );
		if ( ! $recent ) {
			echo '<p>' . esc_html( Copy::text( 'ui.history' ) ) . '</p>';
		}
		echo '<table class="widefat striped"><thead><tr>';
		foreach ( array( 'time', 'module', 'change', 'undo' ) as $key ) {
			echo '<th scope="col">' . esc_html( Copy::text( 'ui.' . $key ) ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		if ( ! $rows ) {
			echo '<tr><td colspan="4">' . esc_html( Copy::text( 'ui.empty' ) ) . '</td></tr>';
		}
		foreach ( array_slice( $rows, 0, $recent ? 10 : 25 ) as $row ) {
			$label = Copy::text( $row->module . '.switch' );
			echo '<tr><td>' . esc_html( wp_date( 'Y-m-d H:i:s', $row->created ) ) . '</td><td>' . esc_html( $label ? $label : $row->module ) . '</td><td>' . esc_html( $row->description ) . '</td><td>';
			if ( 1 === (int) $row->undone ) {
				echo esc_html( Copy::text( 'picture_batch' === $row->handler ? 'image-seo.undo-requested' : 'ui.undone' ) );
			} elseif ( ! $row->undone && isset( self::$handlers[ $row->handler ] ) ) {
				?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'mrqseo_undo_' . $row->id ) ); ?>">
					<input type="hidden" name="action" value="mrqseo_undo">
					<input type="hidden" name="entry" value="<?php echo absint( $row->id ); ?>">
					<button class="button"><?php echo esc_html( Copy::text( 'ui.undo' ) ); ?></button>
				</form>
				<?php
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
		if ( ! $recent ) {
			Tools::pages( 'activity', $page, count( $rows ) > 25 );
		}
	}
	// phpcs:enable WordPress.DB.DirectDatabaseQuery

	/** Verify the action for this exact row. */
	public static function submit(): void {
		$id = isset( $_POST['entry'] ) ? absint( $_POST['entry'] ) : 0;
		check_admin_referer( 'mrqseo_undo_' . $id );
		$ok = self::undo( $id );
		wp_safe_redirect( add_query_arg( 'undo', $ok ? 'done' : 'failed', Navigation::url( 'activity' ) ) );
		exit;
	}

	/**
	 * Log individual switch changes without copying the site settings.
	 *
	 * @param mixed $old Old option.
	 * @param mixed $new_value New option.
	 */
	public static function settings( $old, $new_value ): void {
		// WordPress uses add_option when the prior value equals the registered default.
		if ( Detection::writing() ) {
			return;
		}
		if ( Settings::OPTION === $old ) {
			$old = Settings::site()->defaults();
		}
		if ( ! is_array( $new_value ) || ! Changes::settings( $old, $new_value ) ) {
			return;
		}
		foreach ( $new_value['modules'] ?? array() as $key => $value ) {
			$before = $old['modules'][ $key ] ?? Settings::site()->defaults()['modules'][ $key ] ?? true;
			if ( $before !== $value ) {
				self::log(
					$key,
					Copy::text( $value ? 'ui.enabled' : 'ui.disabled' ),
					'module',
					array(
						'key'    => $key,
						'before' => $before,
						'after'  => $value,
					)
				);
			}
		}
	}

	/**
	 * Track generated defaults only while they still match their recorded value.
	 *
	 * @param mixed  $meta_id Metadata ID.
	 * @param int    $id Post ID.
	 * @param string $key Meta key.
	 * @param mixed  $value Generated result.
	 */
	public static function generated( $meta_id, int $id, string $key, $value ): void {
		if ( ! wp_doing_cron() && ! is_admin() ) {
			return;
		}
		if ( \FlagshipSEO\Analysis\Worker::RESULT === $key ) {
			self::log( 'analysis', Copy::text( 'analysis.scan' ) . ' #' . $id );
			return;
		}
		$module = match ( $key ) {
			\FlagshipSEO\Meta\Fields::GENERATED => 'meta',
			\FlagshipSEO\Social\Images::CACHE => ! empty( $value['image'] ) ? 'social' : '',
			default => '',
		};
		if ( $module ) {
			self::log(
				$module,
				Copy::text( $module . '.generated' ) . ' #' . $id,
				'generated',
				array(
					'post' => $id,
					'key'  => $key,
					'hash' => hash( 'sha256', wp_json_encode( $value ) ),
				)
			);
		}
	}
}
