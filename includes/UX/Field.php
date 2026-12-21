<?php
/**
 * Flagship SEO admin framework.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

use FlagshipSEO\Appearance\Rules;
use FlagshipSEO\Settings;
use FlagshipSEO\Social\Options;
use FlagshipSEO\Sitemaps\Policy;

/** Validate settings before rendering shared controls. */
final class Field {
	/**
	 * Registered settings by copy ID.
	 *
	 * @var array
	 */
	private static array $items = array();

	/** Register shared recommendations and the settings on each supported screen. */
	public static function defaults(): void {
		$identity = function_exists( 'get_option' ) ? \FlagshipSEO\Modules\Schema::values() : array(
			'site_title' => '',
			'tagline'    => '',
		);
		$basic    = array(
			'local.switch'             => false,
			'local.visits'             => false,
			'schema.title'             => $identity['site_title'],
			'schema.tagline'           => $identity['tagline'],
			'health.digest'            => false,
			'image-seo.alt'            => false,
			'image-seo.description'    => '',
			'image-seo.missing-only'   => false,
			'redirects.source'         => '',
			'redirects.target'         => '',
			'redirects.code'           => 302,
			'redirects.enabled'        => true,
			'redirects.filter'         => '',
			'redirects.response'       => 0,
			'editor.title'             => '',
			'editor.description'       => '',
			'editor.keyphrases'        => '',
			'editor.noindex'           => false,
			'social.image'             => Options::settings( null )['image'],
			'social.override'          => 0,
			'search-appearance.preset' => 'all',
			'cleanup.recommended'      => true,
			'help.search'              => '',
			'workspace.search'         => '',
			'workspace.filter'         => '',
			'workspace.priority'       => false,
			'migration.replace'        => false,
			'ai-discovery.preset'      => \FlagshipSEO\Ai\Options::DEFAULT_PRESET,
		);
		foreach ( \FlagshipSEO\Health\Options::REVIEWS as $review ) {
			$basic[ 'health.review-' . $review ] = false;
		}
		$advanced = array(
			'image-seo.find'             => '',
			'image-seo.replace'          => '',
			'editor.primary'             => '',
			'editor.canonical'           => '',
			'editor.nofollow'            => false,
			'editor.priority'            => false,
			'meta.type'                  => '',
			'social.card'                => Options::settings( null )['card'],
			'social.title'               => '',
			'social.description'         => '',
			'sitemaps.posts'             => true,
			'sitemaps.taxonomies'        => true,
			'sitemaps.authors'           => Policy::settings( null )['authors'],
			'sitemaps.exclude'           => Policy::settings( null )['exclude'],
			'search-appearance.taxonomy' => false,
			'workspace.months'           => \FlagshipSEO\Workspace\Options::DEFAULT_MONTHS,
			'blocks.schema'              => \FlagshipSEO\Blocks\Options::DEFAULT_SCHEMA,
			'ai-discovery.llms'          => \FlagshipSEO\Ai\Options::DEFAULT_LLMS,
			'broken-links.external'      => \FlagshipSEO\BrokenLinks\Options::DEFAULT_EXTERNAL,
		);
		foreach ( \FlagshipSEO\Cleanup\Rules::settings( Presets::CLEAN ) as $key => $value ) {
			$advanced[ 'cleanup.' . $key ] = $value;
		}
		foreach ( \FlagshipSEO\Images\Templates::defaults() as $key => $value ) {
			if ( 'alt' !== $key ) {
				$advanced[ 'image-seo.' . $key ] = $value;
			}
		}
		foreach ( \FlagshipSEO\Images\Templates::FIELDS as $key ) {
			$advanced[ 'image-seo.match-' . $key ] = false;
		}
		foreach ( Settings::TITLE_TEMPLATES as $key => $template ) {
			$advanced[ 'meta.' . $key ] = $template;
		}
		foreach ( Rules::SNIPPETS as $key => $default ) {
			if ( ! isset( $basic[ 'search-appearance.' . $key ] ) ) {
				$advanced[ 'search-appearance.' . $key ] = $default;
			}
			$advanced[ 'search-appearance.override-' . $key ] = '';
		}
		foreach ( Rules::INDEXING as $key => $default ) {
			if ( 'taxonomies' !== $key ) {
				$advanced[ 'search-appearance.' . $key ] = $default;
			}
		}
		foreach ( \FlagshipSEO\Ai\Options::bots() as $id => $bot ) {
			$advanced[ 'ai-discovery.bot-' . $id ] = 'search' === $bot['group'];
		}
		foreach ( \FlagshipSEO\Schema\Options::TOPICS as $topic ) {
			$basic[ 'schema.publish-' . $topic ] = 'blog' === $topic;
		}
		$advanced['schema.entities'] = \FlagshipSEO\Schema\Options::DEFAULT_ENTITIES;
		foreach ( array( 'name', 'street', 'city', 'region', 'postal', 'country', 'phone', 'email', 'area' ) as $field ) {
			$basic[ 'local.' . $field ] = '';
		}
		$advanced['local.latitude']     = '';
		$advanced['local.longitude']    = '';
		$advanced['woocommerce.switch'] = false;
		foreach ( \FlagshipSEO\Woo\Options::DEFAULTS as $key => $default ) {
			$advanced[ 'woocommerce.' . $key ] = $default;
		}
		$advanced['markdown.switch']         = false;
		$advanced['markdown.accept']         = \FlagshipSEO\Markdown\Options::DEFAULT_ACCEPT;
		$advanced['auto-links.switch']       = false;
		$advanced['auto-links.rules']        = '';
		$advanced['auto-links.page-limit']   = \FlagshipSEO\AutoLinks\Options::spec()['defaults']['page-limit'];
		$advanced['auto-links.phrase-limit'] = \FlagshipSEO\AutoLinks\Options::spec()['defaults']['phrase-limit'];
		$advanced['auto-links.exclude']      = '';
		$advanced['access.preset']           = \FlagshipSEO\Access\Options::DEFAULT_PRESET;
		$advanced['access.role']             = false;
		foreach ( $basic + $advanced as $id => $recommended ) {
			self::register(
				$id,
				array(
					'recommended' => $recommended,
					'level'       => array_key_exists( $id, $basic ) ? 'basic' : 'advanced',
					'risk'        => in_array( $id, array( 'editor.noindex', 'search-appearance.author', 'redirects.code', 'cleanup.patterns', 'cleanup.full_page', 'migration.replace', 'auto-links.rules', 'auto-links.exclude' ), true ) ? 'high' : 'none',
				)
			);
		}
		self::register(
			'ui.mode',
			array(
				'recommended' => 'simple',
				'level'       => 'basic',
			)
		);
		self::register(
			'ui.remove',
			array(
				'recommended' => false,
				'level'       => 'advanced',
				'risk'        => 'high',
			)
		);
		foreach ( array( 'schema', 'meta', 'health', 'editor', 'blocks', 'ai-discovery', 'internal-links', 'broken-links', 'analysis', 'social', 'sitemaps', 'image-seo', 'search-appearance', 'seo-conflicts', 'redirects', 'cleanup', 'workspace', 'migration' ) as $module ) {
			self::register(
				$module . '.switch',
				array(
					'recommended' => true,
					'level'       => 'basic',
					'risk'        => 'redirects' === $module ? 'low' : 'none',
				)
			);
		}
	}

	/**
	 * Require explicit defaults even for unchecked settings.
	 *
	 * @param string $id Qualified ID.
	 * @param array  $definition Recommended value, level and optional risk.
	 * @throws \InvalidArgumentException If the definition is incomplete.
	 */
	public static function register( string $id, array $definition ): void {
		$definition += array( 'risk' => 'none' );
		if ( ! is_scalar( $definition['recommended'] ?? null ) || ! in_array( $definition['level'] ?? '', array( 'basic', 'advanced' ), true ) || ! in_array( $definition['risk'], array( 'none', 'low', 'high' ), true ) ) {
			throw new \InvalidArgumentException( 'Invalid field definition.' );
		}
		self::$items[ $id ] = $definition;
	}

	/**
	 * Explain a section without implying a paused module is active.
	 *
	 * @param string $module Copy group.
	 * @param bool   $enabled Module state.
	 */
	public static function intro( string $module, bool $enabled = true ): void {
		echo '<div class="mrqseo-intro"><h2>' . esc_html( Copy::text( 'ui.section' ) ) . '</h2><p>';
		echo wp_kses( Glossary::render( Copy::get( $module . '.intro' )['label'] ), Glossary::tags() );
		echo '</p><p><strong>' . esc_html( Copy::text( $enabled ? 'ui.ready' : 'ui.inactive' ) ) . '</strong></p></div>';
	}

	/** All registered settings for inspection and tests. */
	public static function all(): array {
		return self::$items;
	}

	/**
	 * Render one validated input. The calling form owns saving and authorization.
	 *
	 * @param string $id Copy key.
	 * @param string $type Checkbox, text, number, URL, email, select, textarea or image.
	 * @param array  $args Name, HTML ID, current value and choices.
	 */
	public static function render( string $id, string $type, array $args = array() ): void {
		$item = self::$items[ $id ] ?? null;
		$copy = Copy::get( $id );
		if ( ! $item || '' === trim( $copy['label'] ?? '' ) || '' === trim( $copy['help'] ?? '' ) || ! in_array( $type, array( 'checkbox', 'radio', 'text', 'number', 'url', 'email', 'select', 'textarea', 'image' ), true ) ) {
			_doing_it_wrong( __METHOD__, esc_html( Copy::text( 'ui.invalid' ) . ' ' . $id ), '0.7.0' );
			return;
		}
		if ( 'advanced' === $item['level'] && ! Mode::advanced() ) {
			return;
		}
		$label       = str_replace( '{name}', $args['subject'] ?? '', Glossary::plain( $copy['label'] ) );
		$key         = $args['id'] ?? wp_unique_id( 'mrqseo-field-' );
		$name        = $args['name'] ?? $id;
		$value       = $args['value'] ?? $item['recommended'];
		$recommended = 'checkbox' === $type ? (int) $item['recommended'] : $item['recommended'];
		$editable    = ! empty( $args['record'] );
		$matches     = 'checkbox' === $type ? (bool) $value === (bool) $recommended : (string) $value === (string) $recommended;
		?>
		<div class="mrqseo-field" data-risk="<?php echo esc_attr( $item['risk'] ); ?>" data-recommended="<?php echo esc_attr( (string) $recommended ); ?>">
			<?php if ( 'radio' === $type ) : ?>
				<fieldset aria-describedby="<?php echo esc_attr( $key . '-help' ); ?>">
					<legend><strong><?php echo esc_html( $label ); ?></strong></legend>
					<?php echo wp_kses( Glossary::render( $copy['label'], true ), Glossary::tags() ); ?>
					<?php foreach ( $args['choices'] ?? array() as $option => $option_label ) : ?>
						<label for="<?php echo esc_attr( $key . '-' . sanitize_key( (string) $option ) ); ?>"><input type="radio" id="<?php echo esc_attr( $key . '-' . sanitize_key( (string) $option ) ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $option ); ?>" <?php checked( (string) $value, (string) $option ); ?>><?php echo esc_html( (string) $option_label ); ?></label>
					<?php endforeach; ?>
				</fieldset>
			<?php else : ?>
				<?php if ( 'image' === $type ) : ?>
				<strong id="<?php echo esc_attr( $key . '-label' ); ?>"><?php echo esc_html( $label ); ?></strong>
			<?php else : ?>
				<label for="<?php echo esc_attr( $key ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label>
			<?php endif; ?>
				<?php echo wp_kses( Glossary::render( $copy['label'], true ), Glossary::tags() ); ?>
				<?php if ( 'image' === $type ) : ?>
				<input id="<?php echo esc_attr( $key ); ?>" type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo absint( $value ); ?>" data-social-image-id data-image-url="<?php echo esc_url( $args['image'] ?? '' ); ?>" data-fallback-url="<?php echo esc_url( $args['fallback'] ?? '' ); ?>">
				<img data-social-preview-image hidden alt="" style="max-width:100%;max-height:240px">
					<?php if ( current_user_can( 'upload_files' ) ) : ?>
					<button type="button" id="<?php echo esc_attr( $key . '-choose' ); ?>" class="button" data-social-choose aria-labelledby="<?php echo esc_attr( $key . '-label ' . $key . '-choose' ); ?>" data-use="<?php echo esc_attr( Copy::text( 'social.use' ) ); ?>" aria-describedby="<?php echo esc_attr( $key . '-help' ); ?>"><?php echo esc_html( Copy::text( 'social.choose' ) ); ?></button>
				<?php endif; ?>
				<button type="button" class="button" data-social-clear <?php echo $value ? '' : 'hidden'; ?>><?php echo esc_html( Copy::text( 'social.clear' ) ); ?></button>
			<?php elseif ( 'checkbox' === $type ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="0">
				<input id="<?php echo esc_attr( $key ); ?>" type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="1" aria-describedby="<?php echo esc_attr( $key . '-help' ); ?>" <?php checked( (bool) $value ); ?>>
			<?php elseif ( 'select' === $type ) : ?>
				<select id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>" aria-describedby="<?php echo esc_attr( $key . '-help' ); ?>">
					<?php foreach ( $args['choices'] ?? array() as $option => $label ) : ?>
						<option value="<?php echo esc_attr( $option ); ?>" <?php selected( $value, $option ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php elseif ( 'textarea' === $type ) : ?>
				<textarea rows="<?php echo absint( $args['rows'] ?? 3 ); ?>" placeholder="<?php echo esc_attr( $args['placeholder'] ?? '' ); ?>" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>" aria-describedby="<?php echo esc_attr( $key . '-help' ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
			<?php else : ?>
				<input placeholder="<?php echo esc_attr( $args['placeholder'] ?? '' ); ?>"
					<?php if ( 'number' === $type ) : ?>
						min="-1" max="9999999999" step="1"
					<?php endif; ?>
					<?php if ( isset( $args['list'] ) ) : ?>
						list="<?php echo esc_attr( $args['list'] ); ?>"
					<?php endif; ?>
					<?php if ( ! empty( $args['required'] ) ) : ?>
						required
					<?php endif; ?>
					<?php if ( isset( $args['maxlength'] ) ) : ?>
						maxlength="<?php echo absint( $args['maxlength'] ); ?>"
					<?php endif; ?>
					type="<?php echo esc_attr( $type ); ?>" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" aria-describedby="<?php echo esc_attr( $key . '-help' ); ?>">
			<?php endif; ?>
			<?php endif; ?>
			<?php if ( isset( $args['limit'] ) && 'radio' !== $type ) : ?>
				<output class="mrqseo-meter" id="<?php echo esc_attr( $key . '-count' ); ?>" for="<?php echo esc_attr( $key ); ?>" data-limit="<?php echo absint( $args['limit'] ); ?>" aria-live="polite"></output>
			<?php endif; ?>
			<?php if ( ! $editable ) : ?>
			<span class="mrqseo-badge" <?php echo $matches ? '' : 'hidden'; ?>><?php echo esc_html( Copy::text( 'ui.recommended' ) ); ?></span>
			<button class="button-link" type="button" data-mrqseo-reset><?php echo esc_html( Copy::text( 'ui.reset' ) ); ?></button>
			<?php endif; ?>
			<div class="description" id="<?php echo esc_attr( $key . '-help' ); ?>">
			<?php
			echo wp_kses( Glossary::render( $copy['help'] ), Glossary::tags() );
			foreach ( array( 'why', 'example', 'warning' ) as $part ) {
				if ( ! empty( $copy[ $part ] ) ) {
					$why = 'why' === $part;
					echo $why ? '<details><summary>' : '<div><strong>';
					echo esc_html( Copy::text( 'ui.' . $part ) );
					echo $why ? '</summary>' : '</strong> ';
					echo wp_kses( Glossary::render( $copy[ $part ] ), Glossary::tags() );
					echo $why ? '</details>' : '</div>';
				}
			}
			?>
			</div>
		</div>
		<?php
	}
}
