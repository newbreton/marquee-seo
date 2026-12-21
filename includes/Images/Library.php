<?php
/**
 * Image settings and Media Library tools.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Images;

use FlagshipSEO\UX\Copy;

use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Mode;

use FlagshipSEO\Settings;
use WP_Query;

/** Native Media screen and row editor. */
final class Library {
	public const PAGE = 'flagship-seo-images';
	/**
	 * Admin screen hook.
	 *
	 * @var string
	 */
	private string $hook = '';

	/**
	 * Connect settings and asset paths.
	 *
	 * @param Settings $settings Site settings.
	 * @param string   $file Main file.
	 */
	public function __construct( private Settings $settings, private string $file ) {}

	/** Register admin-only events. */
	public function register(): void {
		add_filter( 'manage_media_columns', array( $this, 'columns' ) );
		add_action( 'manage_media_custom_column', array( $this, 'column' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( $this, 'filter' ), 10, 2 );
		add_action( 'pre_get_posts', array( $this, 'query' ) );
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_ajax_mrqseo_image_alt', array( $this, 'save' ) );
		add_action( 'admin_post_mrqseo_images', array( Journal::class, 'submit' ) );
	}

	/** Field labels. */
	public static function labels(): array {
		return array(
			'alt'     => Copy::text( 'image-seo.alt-label' ),
			'title'   => Copy::text( 'image-seo.title-label' ),
			'caption' => Copy::text( 'image-seo.caption-label' ),
		);
	}

	/**
	 * Image SEO tab.
	 *
	 * @param array $values Template settings.
	 * @param bool  $enabled Module switch.
	 */
	public static function settings( array $values, bool $enabled ): void {
		Field::intro( 'image-seo', $enabled );
		echo '<form class="mrqseo-options" method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
		settings_fields( Settings::OPTION );
		if ( Mode::advanced() ) {
			echo '<p>' . esc_html(
				strtr(
					Copy::text( 'image-seo.codes' ),
					array(
						'{file}'  => '%filename%',
						'{title}' => '%title%',
						'{site}'  => '%sitename%',
						'{group}' => '%category%',
					)
				)
			) . '</p>';
		}
		foreach ( Templates::defaults() as $key => $default ) {
			Field::render(
				'image-seo.' . $key,
				is_bool( $default ) ? 'checkbox' : 'text',
				array(
					'name'      => Settings::OPTION . '[image-seo][' . $key . ']',
					'value'     => $values[ $key ],
					'maxlength' => 300,
				)
			);
		}
		submit_button( Copy::text( 'ui.save' ) );
		echo '</form>';
		if ( $enabled && current_user_can( 'upload_files' ) ) {
			echo '<a class="button" href="' . esc_url( self::url() ) . '">' . esc_html( Copy::text( 'image-seo.open' ) ) . '</a>';
		}
	}

	/**
	 * Append status to list view.
	 *
	 * @param array $columns Media columns.
	 */
	public function columns( array $columns ): array {
		$columns['mrqseo_alt'] = Copy::text( 'image-seo.status' );
		return $columns;
	}

	/**
	 * Keep an explicit blank distinct from absent metadata.
	 *
	 * @param int $id Attachment.
	 */
	public static function status( int $id ): string {
		if ( ! metadata_exists( 'post', $id, Templates::ALT ) ) {
			return Copy::text( 'image-seo.missing' );
		}
		return '' === trim( (string) get_post_meta( $id, Templates::ALT, true ) ) ? Copy::text( 'image-seo.decorative' ) : Copy::text( 'image-seo.provided' );
	}

	/**
	 * Output a status only for images.
	 *
	 * @param string $column Column ID.
	 * @param int    $id Attachment.
	 */
	public function column( string $column, int $id ): void {
		if ( 'mrqseo_alt' === $column && wp_attachment_is_image( $id ) ) {
			echo esc_html( self::status( $id ) );
		}
	}

	/**
	 * Read-only screen navigation.
	 *
	 * @param string $name Query parameter.
	 */
	public static function param( string $name ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation.
		return isset( $_GET[ $name ] ) && is_string( $_GET[ $name ] ) ? sanitize_key( wp_unslash( $_GET[ $name ] ) ) : '';
	}

	/**
	 * Media list controls.
	 *
	 * @param string $type Post type.
	 * @param string $where Toolbar.
	 */
	public function filter( $type, $where = 'top' ): void {
		if ( ( 'attachment' === $type || 'upload' === get_current_screen()?->id ) && 'top' === $where && current_user_can( 'upload_files' ) ) {
			Field::render(
				'image-seo.missing-only',
				'checkbox',
				array(
					'name'   => 'mrqseo_missing',
					'value'  => '1' === self::param( 'mrqseo_missing' ),
					'record' => true,
				)
			);
		}
	}

	/** Shared absence predicate for Media and the bulk editor. */
	public static function missing(): array {
		return array(
			'key'     => Templates::ALT,
			'compare' => 'NOT EXISTS',
		);
	}

	/**
	 * Narrow the admin's main attachment query only.
	 *
	 * @param WP_Query $query Admin query.
	 */
	public function query( WP_Query $query ): void {
		global $pagenow;
		if ( 'upload.php' !== $pagenow || ! $query->is_main_query() || 'attachment' !== $query->get( 'post_type' ) || '1' !== self::param( 'mrqseo_missing' ) || ! current_user_can( 'upload_files' ) ) {
			return;
		}
		$query->set( 'post_mime_type', 'image' );
		$previous = $query->get( 'meta_query' );
		$query->set( 'meta_query', $previous ? array( $previous, self::missing() ) : array( self::missing() ) );
	}

	/** Add a submenu under Media. */
	public function menu(): void {
		$this->hook = (string) add_media_page( Copy::text( 'image-seo.open' ), Copy::text( 'image-seo.page' ), 'upload_files', self::PAGE, array( $this, 'screen' ) );
	}

	/**
	 * Load the inline editor on this page only.
	 *
	 * @param string $hook Admin screen.
	 */
	public function enqueue( string $hook ): void {
		if ( $hook === $this->hook && '' !== $hook ) {
			$data = get_file_data( $this->file, array( 'version' => 'Version' ) );
			wp_enqueue_style( 'mrqseo-ux', plugins_url( 'assets/ux.css', $this->file ), array(), $data['version'] );
			wp_enqueue_script( 'mrqseo-ux', plugins_url( 'assets/ux.js', $this->file ), array(), $data['version'], true );
			wp_enqueue_script( 'mrqseo-images', plugins_url( 'assets/image-seo.js', $this->file ), array(), $data['version'], true );
		}
	}

	/**
	 * Admin link.
	 *
	 * @param array $args Screen arguments.
	 */
	public static function url( array $args = array() ): string {
		return add_query_arg( array( 'page' => self::PAGE ) + $args, admin_url( 'upload.php' ) );
	}

	/**
	 * Link to adjacent pages.
	 *
	 * @param array  $args Screen arguments.
	 * @param string $key Page variable.
	 * @param int    $page Page.
	 * @param int    $total Number of pages.
	 */
	public static function pages( array $args, string $key, int $page, int $total ): void {
		if ( $total > 1 ) {
			echo '<p>';
			if ( $page > 1 ) {
				echo '<a href="' . esc_url( self::url( $args + array( $key => $page - 1 ) ) ) . '">' . esc_html( Copy::text( 'ui.previous' ) ) . '</a> ';
			}
			/* translators: 1: current page, 2: page count. */
			echo esc_html( sprintf( Copy::text( 'image-seo.pages' ), $page, $total ) );
			if ( $page < $total ) {
				echo ' <a href="' . esc_url( self::url( $args + array( $key => $page + 1 ) ) ) . '">' . esc_html( Copy::text( 'ui.next' ) ) . '</a>';
			}
			echo '</p>';
		}
	}

	/** Paginated alt editor and administrator-only replacement tools. */
	public function screen(): void {
		if ( ! current_user_can( 'upload_files' ) ) {
			wp_die( esc_html( Copy::text( 'ui.denied' ) ) );
		}
		echo '<div class="wrap mrqseo-ux"><h1>' . esc_html( Copy::text( 'image-seo.page' ) ) . '</h1>';
		echo '<a class="button" href="' . esc_url( self::url() ) . '">' . esc_html( Copy::text( 'image-seo.open' ) ) . '</a> ';
		if ( current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) && Mode::advanced() ) {
			echo '<a class="button" href="' . esc_url( self::url( array( 'view' => 'replace' ) ) ) . '">' . esc_html( Copy::text( 'image-seo.journal' ) ) . '</a>';
			if ( 'replace' === self::param( 'view' ) ) {
				Journal::screen();
				echo '</div>';
				return;
			}
		}
		$page    = max( 1, absint( self::param( 'paged' ) ) );
		$missing = '1' === self::param( 'mrqseo_missing' );
		$args    = array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => 'image',
			'posts_per_page' => 20,
			'paged'          => $page,
		);
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			$args['author'] = get_current_user_id();
		}
		if ( $missing ) {
			$args['meta_query'] = array( self::missing() ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Explicit paginated admin filter.
		}
		$list     = new WP_Query( $args );
		$template = $this->settings->get()['image-seo']['alt_template'];
		?>
		<h2><?php echo esc_html( Copy::text( 'image-seo.open' ) ); ?></h2>
		<p><?php echo esc_html( Copy::text( 'image-seo.instructions' ) ); ?></p>
		<p><a href="<?php echo esc_url( self::url( array( 'mrqseo_missing' => (int) ! $missing ) ) ); ?>"><?php echo $missing ? esc_html( Copy::text( 'image-seo.show' ) ) : esc_html( Copy::text( 'image-seo.missing-view' ) ); ?></a></p>
		<table class="widefat striped" id="mrqseo-images" data-nonce="<?php echo esc_attr( wp_create_nonce( 'mrqseo_image_alt' ) ); ?>" data-error="<?php echo esc_attr( Copy::text( 'image-seo.error' ) ); ?>" data-saved="<?php echo esc_attr( Copy::text( 'image-seo.saved' ) ); ?>">
		<thead><tr><th><?php echo esc_html( Copy::text( 'image-seo.image' ) ); ?></th><th><?php echo esc_html( Copy::text( 'image-seo.alt-label' ) ); ?></th><th><?php echo esc_html( Copy::text( 'image-seo.status' ) ); ?></th></tr></thead><tbody>
		<?php
		$count = 0;
		foreach ( $list->posts as $image ) {
			$id = $image->ID;
			if ( ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			++$count;
			$parent     = $image->post_parent && current_user_can( 'read_post', $image->post_parent ) ? get_post( $image->post_parent ) : null;
			$suggestion = Templates::expand( $template, Templates::values( (string) wp_get_attachment_url( $id ), $parent, $image ) );
			?>
			<tr data-id="<?php echo absint( $id ); ?>" data-version="<?php echo esc_attr( self::revision( $id ) ); ?>">
			<th scope="row"><?php echo wp_kses_post( wp_get_attachment_image( $id, array( 64, 64 ) ) ); ?><br><label for="mrqseo-alt-<?php echo absint( $id ); ?>"><?php echo esc_html( $image->post_title . ' #' . $id ); ?></label></th>
			<td>
			<?php
			Field::render(
				'image-seo.description',
				'text',
				array(
					'id'     => 'mrqseo-alt-' . $id,
					'value'  => get_post_meta( $id, Templates::ALT, true ),
					'record' => true,
				)
			);
			?>
			<p><?php echo esc_html( $suggestion ); ?></p>
			<button type="button" class="button" data-suggestion="<?php echo esc_attr( $suggestion ); ?>" <?php disabled( '', $suggestion ); ?>><?php echo esc_html( Copy::text( 'image-seo.suggest' ) ); ?></button>
			<button type="button" class="button button-primary" data-save><?php echo esc_html( Copy::text( 'image-seo.save' ) ); ?></button></td>
			<td role="status"><?php echo esc_html( self::status( $id ) ); ?></td></tr>
			<?php
		}
		if ( ! $count ) {
			echo '<tr><td colspan="3">' . esc_html( Copy::text( 'image-seo.none' ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
		self::pages( array( 'mrqseo_missing' => (int) $missing ), 'paged', $page, $list->max_num_pages );
		echo '</div>';
	}

	/**
	 * Detect stale inline forms, including transitions from missing to empty.
	 *
	 * @param int $id Attachment.
	 */
	public static function revision( int $id ): string {
		return hash( 'sha256', (string) wp_json_encode( get_post_meta( $id, Templates::ALT, false ) ) );
	}

	/**
	 * Serialize reviewed changes with the replacement worker and verify the exact prior state.
	 *
	 * @param int         $id Attachment ID.
	 * @param string      $version Hash of the reviewed list of field values.
	 * @param string|null $value New description, or null to undo a fill.
	 */
	public static function write( int $id, string $version, ?string $value ): bool {
		if ( ! current_user_can( 'upload_files' ) || ! current_user_can( 'edit_post', $id ) || ! wp_attachment_is_image( $id ) ) {
			return false;
		}
		return \FlagshipSEO\Background\Manager::exclusive(
			Replace::JOB,
			static function () use ( $id, $version, $value ) {
				global $wpdb;
				$sqlite = defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE;
				// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Lock metadata until the reviewed revision is saved. SQLite already holds the worker transaction.
				if ( ! $sqlite && false === $wpdb->query( 'START TRANSACTION' ) ) {
					return false;
				}
				$commit = false;
				try {
					if ( ! $sqlite && ( ! $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID = %d FOR UPDATE", $id ) ) || false === $wpdb->query( $wpdb->prepare( "SELECT meta_id FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s FOR UPDATE", $id, Templates::ALT ) ) ) ) {
						return false;
					}
					wp_cache_delete( $id, 'post_meta' );
					if ( ! hash_equals( self::revision( $id ), $version ) || count( get_post_meta( $id, Templates::ALT, false ) ) > 1 ) {
						return false;
					}
					if ( null === $value ) {
						if ( ! delete_post_meta( $id, Templates::ALT ) || metadata_exists( 'post', $id, Templates::ALT ) ) {
							return false;
						}
					} else {
						update_post_meta( $id, Templates::ALT, wp_slash( $value ) );
						if ( ! metadata_exists( 'post', $id, Templates::ALT ) || get_post_meta( $id, Templates::ALT, true ) !== $value ) {
							return false;
						}
					}
					$commit = $sqlite || false !== $wpdb->query( 'COMMIT' );
					return $commit;
				} finally {
					if ( ! $sqlite && ! $commit ) {
						$wpdb->query( 'ROLLBACK' );
					}
					wp_cache_delete( $id, 'post_meta' );
				}
				// phpcs:enable WordPress.DB.DirectDatabaseQuery
			}
		);
	}

	/** Save a single reviewed alt field. */
	public function save(): void {
		check_ajax_referer( 'mrqseo_image_alt' );
		$id      = isset( $_POST['id'] ) && is_string( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$version = isset( $_POST['version'] ) ? sanitize_key( wp_unslash( $_POST['version'] ) ) : '';
		if ( ! $id || ! current_user_can( 'upload_files' ) || ! current_user_can( 'edit_post', $id ) || 'attachment' !== get_post_type( $id ) || ! wp_attachment_is_image( $id ) || ! isset( $_POST['alt'] ) || ! is_string( $_POST['alt'] ) || ! hash_equals( self::revision( $id ), $version ) ) {
			wp_send_json_error();
		}
		$before = get_post_meta( $id, Templates::ALT, false );
		$value  = sanitize_text_field( wp_unslash( $_POST['alt'] ) );
		$saved  = self::write( $id, $version, $value );
		if ( ! $saved ) {
			wp_send_json_error();
		}
		if ( ! $before && '' !== $value ) {
			\FlagshipSEO\UX\Activity::log(
				'image-seo',
				Copy::text( 'image-seo.filled' ) . ' #' . $id,
				'picture_text',
				array(
					'id'    => $id,
					'value' => $value,
				)
			);
		}
		wp_send_json_success(
			array(
				'status'  => self::status( $id ),
				'version' => self::revision( $id ),
				'alt'     => $value,
			)
		);
	}
}
