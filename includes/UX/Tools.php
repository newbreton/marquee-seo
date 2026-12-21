<?php
/**
 * Flagship SEO admin framework.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

use FlagshipSEO\Analysis\Worker;
use FlagshipSEO\Settings;

/** Navigation destinations for existing site and editor data. */
final class Tools {
	/**
	 * Use the same option validator as the settings tabs.
	 *
	 * @param Settings $settings Site settings.
	 */
	public function __construct( private Settings $settings ) {}

	/**
	 * Direct editors to the post and page metaboxes.
	 *
	 * @param array $settings Saved site options.
	 */
	public static function overview( array $settings ): void {
		Field::intro( 'editor', $settings['modules']['editor'] );
		echo '<p>' . esc_html( Copy::text( 'editor.overview' ) ) . '</p><a class="button" href="' . esc_url( admin_url( 'edit.php' ) ) . '">' . esc_html( Copy::text( 'ui.posts' ) ) . '</a> <a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=page' ) ) . '">' . esc_html( Copy::text( 'ui.pages_link' ) ) . '</a>';
	}

	/** Page through saved results without reading or reprocessing post bodies. */
	public static function reports(): void {
		$page  = max( 1, absint( Navigation::param( 'paged' ) ) );
		$query = new \WP_Query(
			array(
				'post_type'           => array_values( get_post_types( array( 'public' => true ) ) ),
				'post_status'         => 'publish',
				'has_password'        => false,
				'posts_per_page'      => 20,
				'ignore_sticky_posts' => true,
				'paged'               => $page,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Paginated admin report using existing saved check keys.
				'meta_query'          => array(
					array(
						'key'     => Worker::RESULT,
						'compare' => 'EXISTS',
					),
					array(
						'key'     => Worker::PENDING,
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);
		echo '<p>' . esc_html( Copy::text( 'ui.reports_help' ) ) . '</p><table class="widefat striped"><thead><tr>';
		foreach ( array( 'page', 'internal', 'external' ) as $label ) {
			echo '<th scope="col">' . esc_html( Copy::text( 'ui.' . $label ) ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		$count = 0;
		foreach ( $query->posts as $post ) {
			if ( ! current_user_can( 'edit_post', $post->ID ) ) {
				continue;
			}
			$report = get_post_meta( $post->ID, Worker::RESULT, true );
			$rows   = array_column( array_map( array( \FlagshipSEO\Analysis\Report::class, 'describe' ), $report['checks'] ?? array() ), 'message', 'id' );
			if ( ! isset( $rows['internal-links'], $rows['external-links'] ) ) {
				continue;
			}
			++$count;
			echo '<tr><th scope="row"><a href="' . esc_url( get_edit_post_link( $post->ID, 'raw' ) . '#mrqseo-editor-analysis' ) . '">' . esc_html( get_the_title( $post ) ) . '</a></th><td>' . esc_html( $rows['internal-links'] ) . '</td><td>' . esc_html( $rows['external-links'] ) . '</td></tr>';
		}
		if ( ! $count ) {
			echo '<tr><td colspan="3">' . esc_html( Copy::text( 'ui.no_reports' ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
		self::pages( 'reports', $page, $page < $query->max_num_pages );
	}

	/**
	 * Render bounded navigation.
	 *
	 * @param string $tab Report ID.
	 * @param int    $page Current page.
	 * @param bool   $more More records.
	 */
	public static function pages( string $tab, int $page, bool $more ): void {
		foreach ( array(
			-1 => 'ui.previous',
			1  => 'ui.next',
		) as $delta => $copy ) {
			if ( $delta < 0 ? $page > 1 : $more ) {
				echo ' <a class="button" href="' . esc_url( add_query_arg( 'paged', $page + $delta, Navigation::url( $tab ) ) ) . '">' . esc_html( Copy::text( $copy ) ) . '</a>';
			}
		}
	}

	/** Backup on the user's device. No files on the site. */
	public static function form(): void {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'mrqseo_transfer' ); ?>
			<input type="hidden" name="action" value="mrqseo_transfer">
			<input type="hidden" name="mrqseo_scoped" value="1">
			<p><?php echo esc_html( Copy::text( 'ui.backup' ) ); ?></p>
			<p><?php echo esc_html( Copy::text( 'ui.secrets' ) ); ?></p>
			<fieldset><legend><strong><?php echo esc_html( Copy::text( 'ui.scope' ) ); ?></strong></legend><p><?php echo esc_html( Copy::text( 'ui.scope-help' ) ); ?></p>
			<?php foreach ( array_keys( self::scopes() ) as $id ) : ?>
				<label><input type="checkbox" name="scope[]" value="<?php echo esc_attr( $id ); ?>" checked> <?php echo esc_html( Copy::text( $id . '.switch' ) ); ?></label><br>
			<?php endforeach; ?>
			</fieldset>
			<button name="operation" value="export" class="button"><?php echo esc_html( Copy::text( 'ui.export' ) ); ?></button>
			<p><label for="mrqseo-transfer"><?php echo esc_html( Copy::text( 'ui.paste' ) ); ?></label></p>
			<textarea rows="8" class="large-text code" name="backup" id="mrqseo-transfer"></textarea>
			<p><?php echo esc_html( Copy::text( 'ui.replace' ) ); ?></p>
			<button class="button button-primary" name="operation" value="import"><?php echo esc_html( Copy::text( 'ui.import' ) ); ?></button>
		</form>
		<?php
	}

	/**
	 * Settings groups belonging to each module.
	 *
	 * @return array<string, list<string>> Module to group map.
	 */
	public static function module_groups(): array {
		return array(
			'search-appearance' => array( 'appearance' ),
			'meta'              => array( 'title_templates' ),
			'social'            => array( 'social' ),
			'sitemaps'          => array( 'sitemaps' ),
			'image-seo'         => array( 'image-seo' ),
			'cleanup'           => array( 'cleanup' ),
			'redirects'         => array( 'redirects' ),
			'workspace'         => array( 'workspace' ),
			'blocks'            => array( 'blocks' ),
			'ai-discovery'      => array( 'ai-discovery' ),
			'broken-links'      => array( 'broken-links' ),
			'schema'            => array( 'schema' ),
			'woocommerce'       => array( 'woocommerce' ),
			'markdown'          => array( 'markdown' ),
			'auto-links'        => array( 'auto-links' ),
		);
	}

	/**
	 * Selectable modules, excluding private health preferences.
	 *
	 * @return array<string, bool> Module defaults.
	 */
	private static function scopes(): array {
		$modules = Settings::site()->defaults()['modules'];
		unset( $modules['health'] );
		return $modules;
	}

	/**
	 * Read the module selection when the scoped form was used.
	 *
	 * @return array<string, bool>|null Selected module IDs or null for legacy forms.
	 */
	private function selection(): ?array {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- transfer() checks the nonce before reading this selection.
		if ( ! isset( $_POST['mrqseo_scoped'] ) ) {
			return null;
		}
		if ( '1' !== sanitize_text_field( wp_unslash( $_POST['mrqseo_scoped'] ) ) ) {
			return array();
		}
		$valid    = array_keys( self::scopes() );
		$selected = array();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each selected ID is checked against the fixed module list.
		$input = isset( $_POST['scope'] ) && is_array( $_POST['scope'] ) ? wp_unslash( $_POST['scope'] ) : array();
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		foreach ( $input as $id ) {
			if ( is_string( $id ) && in_array( $id, $valid, true ) ) {
				$selected[ $id ] = true;
			}
		}
		return $selected;
	}

	/**
	 * Build a partial export containing only selected modules.
	 *
	 * @param array               $portable Full portable settings.
	 * @param array<string, bool> $selected Selected module IDs.
	 * @return array Partial payload.
	 */
	public static function subset( array $portable, array $selected ): array {
		$groups = self::module_groups();
		$result = array(
			'version' => $portable['version'],
			'modules' => array(),
		);
		foreach ( array_keys( array_intersect_key( array_filter( $selected ), self::scopes() ) ) as $id ) {
			if ( ! array_key_exists( $id, $portable['modules'] ) ) {
				continue;
			}
			$result['modules'][ $id ] = $portable['modules'][ $id ];
			foreach ( $groups[ $id ] ?? array() as $group ) {
				if ( array_key_exists( $group, $portable ) ) {
					$result[ $group ] = $portable[ $group ];
				}
			}
		}
		// Attachment IDs belong to the source site.
		unset( $result['social']['image'] );
		return $result;
	}

	/**
	 * Validate and apply a partial import for the selected modules.
	 *
	 * @param mixed               $data     Decoded payload.
	 * @param array               $portable Current portable settings.
	 * @param array<string, bool> $selected Selected module IDs.
	 */
	private function transfer_scoped( mixed $data, array $portable, array $selected ): void {
		if ( is_array( $data ) && 9 === ( $data['version'] ?? null ) && ! isset( $data['modules']['schema'] ) ) {
			$data['version'] = Settings::VERSION;
		}
		if ( ! $selected || ! is_array( $data ) || ! is_array( $data['modules'] ?? null ) || ( $data['version'] ?? null ) !== Settings::VERSION ) {
			wp_die( esc_html( Copy::text( 'ui.bad' ) ) );
		}
		$allowed = array(
			'version' => true,
			'modules' => true,
		);
		foreach ( self::module_groups() as $module => $groups ) {
			if ( ! isset( $data['modules'][ $module ] ) ) {
				continue;
			}
			foreach ( $groups as $group ) {
				$allowed[ $group ] = true;
			}
		}
		if ( array_diff_key( $data, $allowed ) || empty( $data['modules'] ) ) {
			wp_die( esc_html( Copy::text( 'ui.bad' ) ) );
		}
		$incoming = array();
		foreach ( $data['modules'] as $id => $value ) {
			if ( ! is_string( $id ) || ! array_key_exists( $id, $portable['modules'] ) || ! is_bool( $value ) ) {
				wp_die( esc_html( Copy::text( 'ui.bad' ) ) );
			}
			$incoming[ $id ] = $value;
		}
		if ( is_array( $data['social'] ?? null ) ) {
			// A backup from another site cannot identify an attachment here.
			$data['social'] = array( 'image' => $portable['social']['image'] ) + $data['social'];
		}
		if ( is_array( $data['title_templates'] ?? null ) && ! array_key_exists( 'taxonomies', $data['title_templates'] ) ) {
			$data['title_templates']['taxonomies'] = $portable['title_templates']['taxonomies'];
		}
		$candidate            = $portable;
		$candidate['modules'] = array_replace( $portable['modules'], $incoming );
		foreach ( $data as $key => $value ) {
			if ( 'version' !== $key && 'modules' !== $key ) {
				if ( ! array_key_exists( $key, $portable ) ) {
					wp_die( esc_html( Copy::text( 'ui.bad' ) ) );
				}
				$candidate[ $key ] = $value;
			}
		}
		$sanitized = $this->settings->sanitize( $candidate );
		foreach ( $incoming as $id => $value ) {
			if ( ( $sanitized['modules'][ $id ] ?? null ) !== $value ) {
				wp_die( esc_html( Copy::text( 'ui.bad' ) ) );
			}
		}
		foreach ( $data as $key => $value ) {
			if ( 'version' !== $key && 'modules' !== $key && $sanitized[ $key ] !== $value ) {
				wp_die( esc_html( Copy::text( 'ui.bad' ) ) );
			}
		}
		$final   = $portable;
		$applied = false;
		foreach ( $incoming as $id => $value ) {
			if ( isset( $selected[ $id ] ) ) {
				$final['modules'][ $id ] = $value;
				$applied                 = true;
			}
		}
		foreach ( array_keys( $selected ) as $id ) {
			foreach ( self::module_groups()[ $id ] ?? array() as $group ) {
				if ( array_key_exists( $group, $data ) ) {
					$final[ $group ] = $data[ $group ];
					$applied         = true;
				}
			}
		}
		if ( ! $applied ) {
			wp_die( esc_html( Copy::text( 'ui.bad' ) ) );
		}
		Changes::transfer( $this->settings, $portable, $final );
		if ( $this->portable() !== $final ) {
			wp_die( esc_html( Copy::text( 'ui.bad' ) ) );
		}
		wp_safe_redirect( Navigation::url( 'modules' ) );
		exit;
	}

	/** Only portable module settings belong in a backup. */
	public function portable(): array {
		return array_diff_key( $this->settings->get(), array_flip( array( 'delete_data', 'health', 'access' ) ) );
	}

	/** Reject foreign schemas and unrecognized keys before normalizing the payload. */
	public function transfer(): void {
		check_admin_referer( 'mrqseo_transfer' );
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) || ! Mode::advanced() ) {
			wp_die( esc_html( Copy::text( 'ui.denied' ) ) );
		}
		$operation = isset( $_POST['operation'] ) ? sanitize_key( wp_unslash( $_POST['operation'] ) ) : '';
		$portable  = $this->portable();
		$selection = $this->selection();
		if ( 'export' === $operation ) {
			if ( null !== $selection && ! $selection ) {
				wp_die( esc_html( Copy::text( 'ui.no-modules' ) ) );
			}
			$export = self::subset( $portable, $selection ?? array_fill_keys( array_keys( self::scopes() ), true ) );
			// Even public templates and paths can contain pasted account details.
			array_walk_recursive(
				$export,
				static function ( $value ): void {
					if ( is_string( $value ) && preg_match( '~[^\s@]+@[^\s@]+\.[^\s@]+|(?:token|password|secret|api[_-]?key|signature|nonce|auth)\s*[=:]|://[^/\s]+@~i', rawurldecode( $value ) ) ) {
						wp_die( esc_html( Copy::text( 'ui.private-export' ) ) );
					}
				}
			);
			nocache_headers();
			header( 'Content-Type: application/json; charset=UTF-8' );
			header( 'Content-Disposition: attachment; filename="flagship-seo-settings.json"' );
			echo wp_json_encode( $export, JSON_PRETTY_PRINT | JSON_HEX_TAG );
			exit;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Decode structured JSON before the settings allowlist and field sanitizers.
		$json = isset( $_POST['backup'] ) && is_string( $_POST['backup'] ) ? wp_unslash( $_POST['backup'] ) : '';
		$data = strlen( $json ) <= 2 * MB_IN_BYTES ? json_decode( $json, true, 20 ) : null;
		// A new download can also be submitted by the older, unscoped form.
		if ( null === $selection && is_array( $data['modules'] ?? null ) && ! array_key_exists( 'health', $data['modules'] ) ) {
			$selection = array_fill_keys( array_keys( self::scopes() ), true );
		}
		if ( null !== $selection ) {
			if ( 'import' !== $operation ) {
				wp_die( esc_html( Copy::text( 'ui.bad' ) ) );
			}
			$this->transfer_scoped( $data, $portable, $selection );
			return;
		}
		// Schema 9 backups predate site identity. Preserve the destination site's choice.
		if ( is_array( $data ) && 9 === ( $data['version'] ?? null ) && is_array( $data['modules'] ?? null ) && ! array_key_exists( 'schema', $data['modules'] ) && isset( $portable['modules']['schema'] ) ) {
			$data['version']           = Settings::VERSION;
			$data['modules']['schema'] = $portable['modules']['schema'];
			$data['modules']           = array_replace( array_intersect_key( $portable['modules'], $data['modules'] ), $data['modules'] );
		}
		// Keep the local switch when restoring a backup from before locations.
		if ( is_array( $data['modules'] ?? null ) && ! array_key_exists( 'local', $data['modules'] ) && isset( $portable['modules']['local'] ) ) {
			$data['modules']['local'] = $portable['modules']['local'];
			$data['modules']          = array_replace( array_intersect_key( $portable['modules'], $data['modules'] ), $data['modules'] );
		}
		// Keep the WooCommerce switch when restoring a backup from before the module.
		if ( is_array( $data['modules'] ?? null ) && ! array_key_exists( 'woocommerce', $data['modules'] ) && isset( $portable['modules']['woocommerce'] ) ) {
			$data['modules']['woocommerce'] = $portable['modules']['woocommerce'];
			$data['modules']                = array_replace( array_intersect_key( $portable['modules'], $data['modules'] ), $data['modules'] );
		}
		// Backups made before WooCommerce settings existed preserve the destination choices.
		if ( is_array( $data ) && ! array_key_exists( 'woocommerce', $data ) && in_array( $data['version'] ?? null, array( 9, Settings::VERSION ), true ) && isset( $portable['woocommerce'] ) ) {
			$data['woocommerce'] = $portable['woocommerce'];
		}
		// Keep the Markdown switch when restoring a backup from before the module.
		if ( is_array( $data['modules'] ?? null ) && ! array_key_exists( 'markdown', $data['modules'] ) && isset( $portable['modules']['markdown'] ) ) {
			$data['modules']['markdown'] = $portable['modules']['markdown'];
			$data['modules']             = array_replace( array_intersect_key( $portable['modules'], $data['modules'] ), $data['modules'] );
		}
		// Backups made before Markdown settings existed preserve the destination choices.
		if ( is_array( $data ) && ! array_key_exists( 'markdown', $data ) && in_array( $data['version'] ?? null, array( 9, Settings::VERSION ), true ) && isset( $portable['markdown'] ) ) {
			$data['markdown'] = $portable['markdown'];
		}
		// Keep the automatic links switch when restoring a backup from before the module.
		if ( is_array( $data['modules'] ?? null ) && ! array_key_exists( 'auto-links', $data['modules'] ) && isset( $portable['modules']['auto-links'] ) ) {
			$data['modules']['auto-links'] = $portable['modules']['auto-links'];
			$data['modules']               = array_replace( array_intersect_key( $portable['modules'], $data['modules'] ), $data['modules'] );
		}
		// Backups made before automatic link settings existed preserve the destination choices.
		if ( is_array( $data ) && ! array_key_exists( 'auto-links', $data ) && in_array( $data['version'] ?? null, array( 9, Settings::VERSION ), true ) && isset( $portable['auto-links'] ) ) {
			$data['auto-links'] = $portable['auto-links'];
		}
		// Backups made before taxonomy title patterns existed preserve the destination choices.
		if ( is_array( $data ) && is_array( $data['title_templates'] ?? null ) && ! array_key_exists( 'taxonomies', $data['title_templates'] ) && in_array( $data['version'] ?? null, array( 9, Settings::VERSION ), true ) && isset( $portable['title_templates']['taxonomies'] ) ) {
			$data['title_templates']['taxonomies'] = $portable['title_templates']['taxonomies'];
		}
		// Backups made before the blocks module existed preserve the destination choice.
		if ( is_array( $data ) && ! array_key_exists( 'blocks', $data ) && in_array( $data['version'] ?? null, array( 9, Settings::VERSION ), true ) && isset( $portable['blocks'] ) ) {
			$data['blocks'] = $portable['blocks'];
		}
		// Backups made before the AI tools module existed preserve the destination choice.
		if ( is_array( $data ) && ! array_key_exists( 'ai-discovery', $data ) && in_array( $data['version'] ?? null, array( 9, Settings::VERSION ), true ) && isset( $portable['ai-discovery'] ) ) {
			$data['ai-discovery'] = $portable['ai-discovery'];
		}
		// Backups made before the broken links module existed preserve the destination choice.
		if ( is_array( $data ) && ! array_key_exists( 'broken-links', $data ) && in_array( $data['version'] ?? null, array( 9, Settings::VERSION ), true ) && isset( $portable['broken-links'] ) ) {
			$data['broken-links'] = $portable['broken-links'];
		}
		// Backups made before page details settings existed preserve the destination choice.
		if ( is_array( $data ) && ! array_key_exists( 'schema', $data ) && in_array( $data['version'] ?? null, array( 9, Settings::VERSION ), true ) && isset( $portable['schema'] ) ) {
			$data['schema'] = $portable['schema'];
		}
		// Restore key order after adding missing groups so strict comparisons match normalized data.
		if ( 'import' === $operation && is_array( $data ) && count( $data ) === count( $portable ) && ! array_diff_key( $data, $portable ) && array_keys( $data ) !== array_keys( $portable ) ) {
			$ordered = array();
			foreach ( array_keys( $portable ) as $key ) {
				$ordered[ $key ] = $data[ $key ];
			}
			$data = $ordered;
		}
		if ( 'import' === $operation && is_array( $data ) && isset( $data['modules'], $portable['modules'] ) && is_array( $data['modules'] ) && is_array( $portable['modules'] ) && count( $data['modules'] ) === count( $portable['modules'] ) && ! array_diff_key( $data['modules'], $portable['modules'] ) ) {
			$data['modules'] = array_replace( array_intersect_key( $portable['modules'], $data['modules'] ), $data['modules'] );
		}
		if ( 'import' !== $operation || ! is_array( $data ) || ( $data['version'] ?? null ) !== Settings::VERSION || array_diff_key( $data, $portable ) || array_diff_key( $portable, $data ) || array_intersect_key( $this->settings->sanitize( $data ), $portable ) !== $data || $this->settings->sanitize_submission( $data )['social']['image'] !== $data['social']['image'] ) {
			wp_die( esc_html( Copy::text( 'ui.bad' ) ) );
		}
		Changes::transfer( $this->settings, $portable, $data );
		if ( $this->portable() !== $data ) {
			wp_die( esc_html( Copy::text( 'ui.bad' ) ) );
		}
		wp_safe_redirect( Navigation::url( 'modules' ) );
		exit;
	}
}
