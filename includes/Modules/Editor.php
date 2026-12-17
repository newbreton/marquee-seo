<?php
/**
 * Post and term SEO editor module.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\UX\Copy;

use FlagshipSEO\UX\Navigation;
use FlagshipSEO\UX\Mode;

use FlagshipSEO\Editor\Focus;
use FlagshipSEO\Editor\KeyphraseIndex;
use FlagshipSEO\Editor\Panel;
use FlagshipSEO\Meta\Fields;
use FlagshipSEO\Module;
use FlagshipSEO\Settings;
use WP_Post;
use WP_Screen;
use WP_Term;

/** Connects the shared editor form to WordPress's edit screens and save hooks. */
final class Editor implements Module {

	/** Module setting key. */
	public const ID = 'editor';

	/**
	 * The shared PHP panel.
	 *
	 * @var Panel
	 */
	private Panel $panel;

	/**
	 * Set up the editor module.
	 *
	 * @param Settings $settings    Plugin settings.
	 * @param string   $plugin_file Main plugin file for asset URLs.
	 */
	public function __construct( Settings $settings, private string $plugin_file ) {
		$this->panel = new Panel( $settings );
	}

	/** Return the stable setting key. */
	public function id(): string {
		return self::ID;
	}

	/** Return the module label for the settings screen. */
	public function label(): string {
		return Copy::text( 'editor.switch' );
	}

	/** Register the editor screens, saves, and authenticated lookup. */
	public function boot(): void {
		add_action( 'init', array( KeyphraseIndex::class, 'register' ), 99 );
		add_action( 'admin_init', array( KeyphraseIndex::class, 'schedule' ) );
		add_action( KeyphraseIndex::JOB, array( KeyphraseIndex::class, 'prune' ) );
		add_action( 'add_meta_boxes', array( $this, 'metabox' ), 10, 2 );
		add_action( 'current_screen', array( $this, 'term_screen' ) );
		add_action( 'show_user_profile', array( Mode::class, 'profile' ) );
		add_action( 'personal_options_update', array( Mode::class, 'save_profile' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'save_post', array( $this, 'save_post' ), 20, 2 );
		add_action( 'edited_term', array( $this, 'save_term' ), 20, 3 );
		add_action( 'wp_ajax_mrqseo_editor_lookup', array( $this, 'lookup' ) );
	}

	/**
	 * Register a block-compatible metabox for the edited public post type.
	 *
	 * @param string $post_type Current post type.
	 * @param mixed  $post      Edit screen object.
	 */
	public function metabox( string $post_type, mixed $post ): void {
		if ( ! $post instanceof WP_Post || ! $this->can_edit( $post ) ) {
			return;
		}
		add_meta_box(
			'mrqseo-editor',
			Copy::text( 'ui.name' ),
			array( $this->panel, 'render' ),
			$post_type,
			'normal',
			'default',
			array( '__block_editor_compatible_meta_box' => true )
		);
	}

	/**
	 * Add the matching panel to the current term edit form.
	 *
	 * @param WP_Screen $screen Current admin screen.
	 */
	public function term_screen( WP_Screen $screen ): void {
		if ( 'term' === $screen->base && $screen->taxonomy ) {
			add_action( $screen->taxonomy . '_edit_form_fields', array( $this, 'render_term' ) );
		}
	}

	/**
	 * Wrap the shared fields in a WordPress term form row.
	 *
	 * @param WP_Term $term Edited term.
	 */
	public function render_term( WP_Term $term ): void {
		if ( ! $this->can_edit( $term ) ) {
			return;
		}
		?>
		<tr class="form-field mrqseo-term-panel">
			<th scope="row"><?php echo esc_html( Copy::text( 'ui.name' ) ); ?></th>
			<td><?php $this->panel->render( $term ); ?></td>
		</tr>
		<?php
	}

	/** Load the hand-written preview assets on the supported edit screens. */
	public function assets(): void {
		$screen = get_current_screen();
		if ( $screen && in_array( $screen->base, array( 'post', 'term', 'profile' ), true ) ) {
			foreach ( array( 'css', 'js' ) as $extension ) {
				$asset   = 'assets/ux.' . $extension;
				$url     = plugins_url( $asset, $this->plugin_file );
				$version = (string) filemtime( dirname( $this->plugin_file ) . '/' . $asset );
				if ( 'css' === $extension ) {
					wp_enqueue_style( 'mrqseo-ux', $url, array(), $version );
				} else {
					wp_enqueue_script( 'mrqseo-ux', $url, array(), $version, true );
				}
			}
		}
		if ( ! $screen || ( 'term' !== $screen->base && ( 'post' !== $screen->base || empty( get_post_type_object( $screen->post_type )->public ) ) ) ) {
			return;
		}
		$root = dirname( $this->plugin_file );
		wp_enqueue_style( 'mrqseo-editor', plugins_url( 'assets/editor.css', $this->plugin_file ), array(), (string) filemtime( $root . '/assets/editor.css' ) );
		wp_enqueue_script( 'mrqseo-editor', plugins_url( 'assets/editor.js', $this->plugin_file ), array( 'wp-i18n', 'wp-data' ), (string) filemtime( $root . '/assets/editor.js' ), true );
		wp_set_script_translations( 'mrqseo-editor', 'flagship-seo' );
	}

	/**
	 * Persist fields from a normal post edit form or the block editor metabox loader.
	 *
	 * @param int     $post_id Edited post ID.
	 * @param WP_Post $post    Edited post.
	 */
	public function save_post( int $post_id, WP_Post $post ): void {
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		$values = $this->submission( $post );
		if ( null !== $values ) {
			Fields::save( $post, $values );
			Focus::save( $post, $values );
			KeyphraseIndex::sync( $post );
			do_action( 'mrqseo_editor_save', $post, $values );
		}
	}

	/**
	 * Persist fields from the full term edit form.
	 *
	 * @param int    $term_id  Edited term ID.
	 * @param int    $tt_id    Term taxonomy ID supplied by core.
	 * @param string $taxonomy Edited taxonomy.
	 */
	public function save_term( int $term_id, int $tt_id, string $taxonomy ): void {
		$term = get_term( $term_id, $taxonomy );
		if ( ! $term instanceof WP_Term ) {
			return;
		}
		$values = $this->submission( $term );
		if ( null !== $values ) {
			Fields::save( $term, $values );
			Focus::save( $term, $values );
			do_action( 'mrqseo_editor_save', $term, $values );
		}
	}

	/** Respond to authenticated indexed keyphrase lookups from an edit screen. */
	public function lookup(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Read only the scope of the nonce before verifying it.
		$type = isset( $_POST['type'] ) && is_string( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
		$id   = isset( $_POST['id'] ) && is_scalar( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		if ( ! in_array( $type, array( 'post', 'term' ), true ) || ! $id ) {
			wp_send_json_error( array(), 400 );
		}
		check_ajax_referer( Panel::nonce_action( 'lookup', $type, $id ), 'nonce' );
		$subject = 'post' === $type ? get_post( $id ) : get_term( $id );
		if ( ( ! $subject instanceof WP_Post && ! $subject instanceof WP_Term ) || ! $this->can_edit( $subject ) ) {
			wp_send_json_error( array(), 403 );
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Focus::phrase sanitizes and bounds the phrase.
		$phrase = isset( $_POST['phrase'] ) && is_string( $_POST['phrase'] ) ? Focus::phrase( wp_unslash( $_POST['phrase'] ) ) : '';
		wp_send_json_success( array( 'duplicate' => KeyphraseIndex::has_match( $phrase, 'post' === $type ? $id : 0 ) ) );
	}

	/**
	 * Check the capability and matching edit form before accepting any fields.
	 *
	 * @param WP_Post|WP_Term $subject Edited object.
	 * @return array|null Unslashed values for field-by-field sanitization, or null.
	 */
	private function submission( WP_Post|WP_Term $subject ): ?array {
		if ( ! isset( $_POST[ Panel::NONCE ], $_POST['mrqseo_editor'] ) || ! is_string( $_POST[ Panel::NONCE ] ) || ! is_array( $_POST['mrqseo_editor'] ) || ! $this->can_edit( $subject ) ) {
			return null;
		}
		$type  = $subject instanceof WP_Post ? 'post' : 'term';
		$id    = $subject instanceof WP_Post ? $subject->ID : $subject->term_id;
		$nonce = sanitize_text_field( wp_unslash( $_POST[ Panel::NONCE ] ) );
		if ( ! wp_verify_nonce( $nonce, Panel::nonce_action( 'save', $type, $id ) ) ) {
			return null;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The field writers sanitize each value using its schema.
		return wp_unslash( $_POST['mrqseo_editor'] );
	}

	/**
	 * Check access to an object supported by the editor.
	 *
	 * @param WP_Post|WP_Term $subject Requested object.
	 * @return bool Whether its current user can edit it.
	 */
	private function can_edit( WP_Post|WP_Term $subject ): bool {
		if ( $subject instanceof WP_Post ) {
			return ! empty( get_post_type_object( $subject->post_type )->public ) && current_user_can( 'edit_post', $subject->ID );
		}
		return ! empty( get_taxonomy( $subject->taxonomy )->show_ui ) && current_user_can( 'edit_term', $subject->term_id );
	}

	/** Register admin navigation even when the feature is paused. */
	public function register_pages(): void {
		Navigation::register_page( 'content', 'overview', 'ui.overview', array( \FlagshipSEO\UX\Tools::class, 'overview' ) );
	}
}
