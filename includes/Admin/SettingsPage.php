<?php
/**
 * Flagship SEO settings screen.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Admin;

use FlagshipSEO\ModuleLoader;
use FlagshipSEO\Access\Controls as AccessControls;
use FlagshipSEO\Modules\SeoConflicts;
use FlagshipSEO\Settings;
use FlagshipSEO\UX\Activity;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Field;
use FlagshipSEO\UX\Glossary;
use FlagshipSEO\UX\Help;
use FlagshipSEO\UX\Mode;
use FlagshipSEO\UX\Navigation;
use FlagshipSEO\UX\Tools;

/** Renders the settings and diagnostics tabs in the site dashboard. */
final class SettingsPage {

	/** Menu and settings page slug. */
	private const SLUG = 'flagship-seo';

	/** Capability checked by both the menu and the Settings API. */
	private const CAPABILITY = \FlagshipSEO\Access\Roles::CAPABILITY;

	/**
	 * Initialize the page dependencies.
	 *
	 * @param Settings     $settings  Site settings.
	 * @param ModuleLoader $modules   Registered modules.
	 * @param SeoConflicts $conflicts Conflict diagnostics provider.
	 * @param string       $version   Plugin version from the WordPress header.
	 * @param string       $file Plugin file.
	 */
	public function __construct(
		private Settings $settings,
		private ModuleLoader $modules,
		private SeoConflicts $conflicts,
		private string $version,
		private string $file
	) {}

	/** Register the main menu and its six screens. */
	public function register(): void {
		Navigation::register_page( 'tools', 'modules', 'ui.modules', fn( $options ) => $this->render_modules( $options['modules'], $options['delete_data'] ) );
		foreach ( $this->modules->all() as $module ) {
			if ( is_callable( array( $module, 'register_pages' ) ) ) {
				$module->register_pages();
			}
		}
		Navigation::register_page( 'dashboard', 'activity', 'ui.activity', array( Activity::class, 'render' ) );
		Navigation::register_page( 'appearance', 'meta', 'meta.page', fn( $options ) => $this->render_meta( $options['title_templates'], $options['modules']['meta'] ), 'advanced' );
		Navigation::register_page( 'tools', 'transfer', 'ui.transfer', array( Tools::class, 'form' ), 'advanced' );
		Navigation::register_page( 'tools', 'diagnostics', 'ui.diagnostics', fn( $options ) => $this->render_diagnostics( $options['modules'][ $this->conflicts->id() ] ?? false ), 'advanced' );
		Navigation::register_page( 'tools', 'access', 'access.page', static fn() => AccessControls::page(), 'advanced' );
		Help::register_pages();
		do_action( 'mrqseo_register_pages' );
		$name   = Copy::text( 'ui.name' );
		$parent = self::SLUG . '-dashboard';
		add_menu_page( $name, $name, self::CAPABILITY, $parent, array( $this, 'render' ), self::icon() );
		foreach ( Navigation::SCREENS as $screen ) {
			$label = Copy::text( 'ui.' . $screen );
			$hook  = add_submenu_page( $parent, $label . ' - ' . $name, $label, self::CAPABILITY, self::SLUG . '-' . $screen, array( $this, 'render' ) );
			if ( $hook ) {
				add_action( 'load-' . $hook, array( $this, 'load' ) );
			}
		}
		if ( self::SLUG === Navigation::param( 'page' ) ) {
			add_action( 'admin_init', array( $this, 'legacy' ) );
		}
	}

	/** WordPress recolors a monochrome copy of the bundled sailboat for each admin theme. */
	private static function icon(): string {
		// Pre-encoded to avoid disk reads on every admin request. Verified against assets/icon.svg.
		return 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCA0OCA0OCIgd2lkdGg9IjQ4IiBoZWlnaHQ9IjQ4Ij4KICA8cGF0aCBmaWxsPSJibGFjayIgZD0iTTIwIDJoMmM1LTMgMTAgMyAxNyAwbC00IDQgNCAzYy03IDMtMTEtMi0xNiAwdjI0aC0zVjJaTTE3IDExdjIxSDRjNi01IDEwLTEyIDEzLTIxWiIvPgogIDxwYXRoIGZpbGw9ImJsYWNrIiBkPSJNMjYgMTFjOSA1IDE1IDEyIDE4IDE4LTctMS0xMyAxLTE4IDMgMy03IDMtMTQgMC0yMVoiLz4KICA8cGF0aCBmaWxsPSJibGFjayIgZD0iTTEgMzVjMTQgMiAzMi0xIDQ2LTRsLTggMTBjLTQtMi03IDItMTEgMGwtNS0yLTUgMmMtNCAyLTYtMi0xMSAwWm01IDljNy00IDEwIDQgMTctMiA3IDYgMTAtMiAxOCAyLTYgMC05IDYtMTggMS04IDUtMTEtMS0xNy0xWiIvPgo8L3N2Zz4K';
	}

	/** Old URLs are read-only navigation, with a fixed same-site destination. */
	public function legacy(): void {
		if ( current_user_can( self::CAPABILITY ) ) {
			wp_safe_redirect( Navigation::legacy_url() );
			exit;
		}
	}

	/** Load shared controls without forcing first-time setup. */
	public function load(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		Help::screen( Navigation::screen() );
		wp_enqueue_style( 'mrqseo-ux', plugins_url( 'assets/ux.css', $this->file ), array(), $this->version );
		wp_enqueue_script( 'mrqseo-ux', plugins_url( 'assets/ux.js', $this->file ), array(), $this->version, true );
		if ( 'access' === Navigation::current() ) {
			wp_enqueue_script( 'mrqseo-access', plugins_url( 'assets/access.js', $this->file ), array(), $this->version, true );
		}
	}

	/** Draw the shared header, screen navigation and selected module. */
	public function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html( Copy::text( 'ui.denied' ) ), '', array( 'response' => 403 ) );
		}
		if ( 'dashboard' === Navigation::screen() && '1' === Navigation::param( 'review_fix' ) ) {
			\FlagshipSEO\UX\Fixes::submit();
			return;
		}
		$screen   = Navigation::screen();
		$tabs     = Navigation::tabs( $screen );
		$selected = Navigation::current();
		?>
		<div class="wrap mrqseo-ux">
			<div class="mrqseo-header">
				<h1><img src="<?php echo esc_url( plugins_url( 'assets/icon.svg', $this->file ) ); ?>" width="32" height="32" alt=""><?php echo esc_html( Copy::text( 'ui.name' ) ); ?></h1>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'mrqseo_mode' ); ?>
					<input type="hidden" name="action" value="mrqseo_mode">
					<?php
					Field::render(
						'ui.mode',
						'select',
						array(
							'name'    => 'mode',
							'value'   => Mode::advanced() ? 'advanced' : 'simple',
							'choices' => array(
								'simple'   => Copy::text( 'ui.simple' ),
								'advanced' => Copy::text( 'ui.advanced' ),
							),
						)
					);
					?>
					<button class="button"><?php echo esc_html( Copy::text( 'ui.apply' ) ); ?></button>
				</form>
				<small><?php echo esc_html( Copy::text( 'ui.version' ) . ' ' . $this->version ); ?></small>
			</div>
			<?php if ( ! Mode::advanced() ) : ?>
				<p><?php echo esc_html( Copy::text( 'ui.note' ) ); ?></p>
			<?php endif; ?>
			<nav class="nav-tab-wrapper" aria-label="<?php echo esc_attr( Copy::text( 'ui.screens' ) ); ?>">
			<?php foreach ( Navigation::SCREENS as $name ) : ?>
				<a class="nav-tab<?php echo $name === $screen ? ' nav-tab-active' : ''; ?>" <?php echo $name === $screen ? 'aria-current="page"' : ''; ?> href="<?php echo esc_url( Navigation::url( (string) array_key_first( Navigation::tabs( $name ) ), $name ) ); ?>"><?php echo esc_html( Copy::text( 'ui.' . $name ) ); ?></a>
			<?php endforeach; ?>
			</nav>
			<nav class="mrqseo-tabs" aria-label="<?php echo esc_attr( Copy::text( 'ui.pages' ) ); ?>">
			<?php foreach ( $tabs as $id => $page ) : ?>
				<a <?php echo $id === $selected ? 'aria-current="page"' : ''; ?> href="<?php echo esc_url( Navigation::url( $id, $screen ) ); ?>"><?php echo esc_html( Copy::text( $page['copy'] ) ); ?></a>
				<?php echo wp_kses( Glossary::render( Copy::get( $page['copy'] )['label'] ?? '', true ), Glossary::tags() ); ?>
			<?php endforeach; ?>
			</nav>
			<?php
			if ( isset( $tabs[ $selected ] ) ) {
				$tabs[ $selected ]['render']( $this->settings->get(), $this->modules->all() );
			} else {
				echo '<p>' . esc_html( Copy::text( 'ui.advanced_only' ) ) . '</p>';
			}
			?>
		</div>
		<?php
	}

	/**
	 * Keep the original module names and route switches through the field registry.
	 *
	 * @param array $enabled Module switches.
	 * @param bool  $delete_data Uninstall choice.
	 */
	private function render_modules( array $enabled, bool $delete_data ): void {
		?>
		<form class="mrqseo-switches" method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
			<?php
			settings_fields( Settings::OPTION );
			foreach ( $this->modules->all() as $module ) {
				$id = $module->id();
				Field::render(
					$id . '.switch',
					'checkbox',
					array(
						'id'    => 'mrqseo-module-' . $id,
						'name'  => Settings::OPTION . '[modules][' . $id . ']',
						'value' => $enabled[ $id ],
					)
				);
			}
			if ( current_user_can( 'manage_options' ) ) {
				Field::render(
					'ui.remove',
					'checkbox',
					array(
						'id'    => 'mrqseo-delete-data',
						'name'  => Settings::OPTION . '[delete_data]',
						'value' => $delete_data,
					)
				);
			}
			submit_button( Copy::text( 'ui.save' ) );
			?>
		</form>
		<?php
	}

	/**
	 * Render title templates for query contexts and public content types.
	 *
	 * @param array $templates Saved templates.
	 * @param bool  $enabled Module state.
	 */
	private function render_meta( array $templates, bool $enabled ): void {
		Field::intro( 'meta', $enabled );
		?>
		<form class="mrqseo-options" method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
			<?php settings_fields( Settings::OPTION ); ?>
			<p>
			<?php
			echo esc_html(
				strtr(
					Copy::text( 'meta.tokens' ),
					array(
						'{title}'     => '%title%',
						'{separator}' => '%sep%',
						'{site}'      => '%sitename%',
					)
				)
			);
			?>
				<code>%title% %sitename% %tagline% %sep% %category% %author% %date% %modified% %year% %page% %excerpt% %term% %cf_{key}%</code></p>
			<?php
			foreach ( Settings::TITLE_TEMPLATES as $key => $default ) {
				Field::render(
					'meta.' . $key,
					'text',
					array(
						'name'  => Settings::OPTION . '[title_templates][contexts][' . $key . ']',
						'value' => $templates['contexts'][ $key ],
					)
				);
			}
			echo '<h2>' . esc_html( Copy::text( 'meta.types' ) ) . '</h2>';
			foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
				Field::render(
					'meta.type',
					'text',
					array(
						'name'        => Settings::OPTION . '[title_templates][post_types][' . $type->name . ']',
						'value'       => $templates['post_types'][ $type->name ] ?? '',
						'subject'     => $type->labels->name,
						'placeholder' => $templates['contexts']['singular'],
					)
				);
			}
			echo '<h2>' . esc_html( Copy::text( 'meta.taxonomies' ) ) . '</h2>';
			foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $taxonomy ) {
				Field::render(
					'meta.type',
					'text',
					array(
						'name'        => Settings::OPTION . '[title_templates][taxonomies][' . $taxonomy->name . ']',
						'value'       => $templates['taxonomies'][ $taxonomy->name ] ?? '',
						'subject'     => $taxonomy->labels->name,
						'placeholder' => $templates['contexts']['archive'],
					)
				);
			}
			submit_button( Copy::text( 'ui.save' ) );
			?>
		</form>
		<?php
	}

	/**
	 * Render the conflict check status for the current site.
	 *
	 * @param bool $enabled Whether the conflict module is enabled.
	 */
	private function render_diagnostics( bool $enabled ): void {
		do_action( 'mrqseo_diagnostics' );
		if ( ! $enabled ) {
			echo '<p>' . esc_html( Copy::text( 'ui.diag-off' ) ) . '</p>';
			return;
		}

		$active = $this->conflicts->active_plugins();
		if ( empty( $active ) ) {
			echo '<p>' . esc_html( Copy::text( 'ui.diag-none' ) ) . '</p>';
			return;
		}
		?>
		<p><?php echo esc_html( Copy::text( 'ui.diag-list' ) ); ?></p>
		<ul class="ul-disc">
			<?php foreach ( $active as $name ) : ?>
				<li><?php echo esc_html( $name ); ?></li>
			<?php endforeach; ?>
		</ul>
		<?php
	}
}
