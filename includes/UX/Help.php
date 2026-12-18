<?php
/**
 * Flagship SEO admin framework.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\UX;

use FlagshipSEO\Blocks\Registry;
use FlagshipSEO\Settings;

/** Help pages, searchable glossary and contextual WordPress help tabs. */
final class Help {
	private const VIEWS     = array( 'glossary', 'automatic', 'questions', 'blocks', 'internal-links' );
	private const FAQ_COUNT = 10;

	/** Register the Help tab under Tools. */
	public static function register_pages(): void {
		Navigation::register_page( 'tools', 'help', 'help.page', array( self::class, 'render' ) );
	}

	/** Add the contextual help tab on supported editor screens. */
	public static function boot(): void {
		add_action( 'current_screen', array( self::class, 'editor_screen' ) );
	}

	/**
	 * Add the contextual help tab for one of the six plugin screens.
	 *
	 * @param string $screen Screen key.
	 */
	public static function screen( string $screen ): void {
		if ( ! in_array( $screen, Navigation::SCREENS, true ) ) {
			return;
		}
		$wp_screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $wp_screen instanceof \WP_Screen ) {
			self::tab( $wp_screen, $screen );
		}
	}

	/**
	 * Add the editor help tab where the editor box appears.
	 *
	 * @param \WP_Screen $screen Current WordPress screen.
	 */
	public static function editor_screen( \WP_Screen $screen ): void {
		if ( empty( Settings::site()->get()['modules']['editor'] ) ) {
			return;
		}
		$type = 'post' === $screen->base ? get_post_type_object( (string) $screen->post_type ) : null;
		if ( ( $type && ! empty( $type->public ) ) || 'term' === $screen->base ) {
			self::tab( $screen, 'editor' );
		}
	}

	/**
	 * Draw the Help tab with its three plain-language pages.
	 *
	 * @param array $settings Site settings.
	 */
	public static function render( array $settings ): void {
		$view = Navigation::param( 'view' );
		if ( ! in_array( $view, self::VIEWS, true ) ) {
			$view = 'glossary';
		}
		echo '<nav class="mrqseo-tabs" aria-label="' . esc_attr( Copy::text( 'help.nav' ) ) . '">';
		foreach ( self::VIEWS as $item ) {
			echo '<a ' . ( $item === $view ? 'aria-current="page"' : '' ) . ' href="' . esc_url( add_query_arg( array( 'view' => $item ), Navigation::url( 'help' ) ) ) . '">' . esc_html( Copy::text( 'help.view-' . $item ) ) . '</a>';
		}
		echo '</nav>';
		if ( 'automatic' === $view ) {
			self::automatic( $settings );
		} elseif ( 'questions' === $view ) {
			self::questions();
		} elseif ( 'blocks' === $view ) {
			self::blocks();
		} elseif ( 'internal-links' === $view ) {
			self::internal_links();
		} else {
			self::glossary();
		}
	}

	/**
	 * Filter glossary terms by a plain substring of the word or meaning.
	 *
	 * @param string $query Search text.
	 * @return array Original terms and definitions in display order.
	 */
	public static function search( string $query ): array {
		$terms = Glossary::definitions();
		ksort( $terms, SORT_NATURAL | SORT_FLAG_CASE );
		$query = trim( $query );
		if ( '' === $query ) {
			return $terms;
		}
		$needle = function_exists( 'mb_strtolower' ) ? mb_strtolower( $query, 'UTF-8' ) : strtolower( $query );
		return array_filter(
			$terms,
			static function ( $definition, $term ) use ( $needle ): bool {
				$haystack = (string) $term . ' ' . $definition;
				return false !== strpos( function_exists( 'mb_strtolower' ) ? mb_strtolower( $haystack, 'UTF-8' ) : strtolower( $haystack ), $needle );
			},
			ARRAY_FILTER_USE_BOTH
		);
	}

	/** Searchable word list built from data/glossary.php. */
	private static function glossary(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only search filter.
		$search = isset( $_GET['mrqseo_search'] ) && is_string( $_GET['mrqseo_search'] ) ? sanitize_text_field( wp_unslash( $_GET['mrqseo_search'] ) ) : '';
		$total  = count( Glossary::definitions() );
		$terms  = self::search( $search );
		echo '<h2>' . esc_html( Copy::text( 'help.glossary-title' ) ) . '</h2><p>' . esc_html( Copy::text( 'help.glossary-intro' ) ) . '</p>';
		echo '<form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '">';
		echo '<input type="hidden" name="page" value="flagship-seo-tools"><input type="hidden" name="tab" value="help"><input type="hidden" name="view" value="glossary">';
		Field::render(
			'help.search',
			'text',
			array(
				'id'     => 'mrqseo-help-search',
				'name'   => 'mrqseo_search',
				'value'  => $search,
				'record' => true,
			)
		);
		echo '<button class="button">' . esc_html( Copy::text( 'help.search-button' ) ) . '</button>';
		if ( '' !== $search ) {
			echo ' <a href="' . esc_url( add_query_arg( array( 'view' => 'glossary' ), Navigation::url( 'help' ) ) ) . '">' . esc_html( Copy::text( 'help.search-reset' ) ) . '</a>';
		}
		echo '</form>';
		echo '<p role="status">' . esc_html( sprintf( Copy::text( 'help.glossary-count' ), count( $terms ), $total ) ) . '</p>';
		if ( ! $terms ) {
			echo '<p>' . esc_html( Copy::text( 'help.glossary-empty' ) ) . '</p>';
			return;
		}
		echo '<dl class="mrqseo-glossary">';
		foreach ( $terms as $term => $definition ) {
			echo '<dt>' . esc_html( (string) $term ) . '</dt><dd>' . esc_html( $definition ) . '</dd>';
		}
		echo '</dl>';
	}

	/**
	 * Live automatic behavior list from the shared Wizard registry.
	 *
	 * @param array $settings Site settings.
	 */
	private static function automatic( array $settings ): void {
		$items = Wizard::behaviors( $settings );
		echo '<h2>' . esc_html( Copy::text( 'help.automatic-title' ) ) . '</h2><p>' . esc_html( Copy::text( 'help.automatic-intro' ) ) . '</p>';
		if ( ! $items ) {
			echo '<p>' . esc_html( Copy::text( 'help.automatic-empty' ) ) . '</p>';
			return;
		}
		$working = count( array_filter( array_column( $items, 'active' ) ) );
		echo '<p role="status">' . esc_html( sprintf( Copy::text( 'help.automatic-count' ), $working, count( $items ) ) ) . '</p><ul class="ul-disc">';
		foreach ( $items as $item ) {
			echo '<li><strong>' . esc_html( Glossary::plain( (string) $item['label'] ) ) . '</strong> <span>' . esc_html( Copy::text( $item['active'] ? 'help.automatic-on' : 'help.automatic-off' ) ) . '</span></li>';
		}
		echo '</ul><p><a class="button" href="' . esc_url( Navigation::url( 'modules' ) ) . '">' . esc_html( Copy::text( 'ui.modules' ) ) . '</a></p>';
	}

	/** Ten short plain-language answers from the copy registry. */
	private static function questions(): void {
		echo '<h2>' . esc_html( Copy::text( 'help.questions-title' ) ) . '</h2><p>' . esc_html( Copy::text( 'help.questions-intro' ) ) . '</p><ol class="mrqseo-faq">';
		for ( $index = 1; $index <= self::FAQ_COUNT; ++$index ) {
			$copy = Copy::get( 'help.faq-' . $index );
			echo '<li><h3>' . esc_html( Glossary::plain( (string) ( $copy['label'] ?? '' ) ) ) . '</h3><p>' . esc_html( Glossary::plain( (string) ( $copy['help'] ?? '' ) ) ) . '</p></li>';
		}
		echo '</ol>';
	}

	/** List every block with its plain name, description and help text. */
	private static function blocks(): void {
		echo '<h2>' . esc_html( Copy::text( 'help.blocks-title' ) ) . '</h2><p>' . esc_html( Copy::text( 'help.blocks-intro' ) ) . '</p>';
		echo '<dl class="mrqseo-blocks">';
		foreach ( Registry::SLUGS as $slug ) {
			echo '<dt>' . esc_html( Copy::text( 'blocks.name-' . $slug ) ) . '</dt><dd>' . esc_html( Copy::text( 'blocks.desc-' . $slug ) ) . ' ' . esc_html( Copy::text( 'blocks.help-' . $slug ) ) . '</dd>';
		}
		echo '</dl><p>' . esc_html( Copy::text( 'help.blocks-shortcodes' ) ) . '</p>';
	}

	/** Explain why links between pages help visitors and search engines. */
	private static function internal_links(): void {
		echo '<h2>' . esc_html( Copy::text( 'help.internal-links-title' ) ) . '</h2>';
		echo '<p>' . esc_html( Copy::text( 'help.internal-links-intro' ) ) . '</p>';
	}

	/**
	 * Register one contextual help tab and its Help sidebar.
	 *
	 * @param \WP_Screen $screen Current screen.
	 * @param string     $id Help copy key suffix.
	 */
	private static function tab( \WP_Screen $screen, string $id ): void {
		$copy = Copy::get( 'help.tab-' . $id );
		if ( '' === trim( (string) ( $copy['label'] ?? '' ) ) || '' === trim( (string) ( $copy['help'] ?? '' ) ) ) {
			return;
		}
		$content = '<p>' . esc_html( Glossary::plain( $copy['help'] ) ) . '</p>';
		if ( ! empty( $copy['why'] ) ) {
			$content .= '<p>' . esc_html( Glossary::plain( $copy['why'] ) ) . '</p>';
		}
		$screen->add_help_tab(
			array(
				'id'      => 'mrqseo-' . $id,
				'title'   => $copy['label'],
				'content' => $content,
			)
		);
		$screen->set_help_sidebar( '<p>' . esc_html( Copy::text( 'help.sidebar' ) ) . '</p><p><a href="' . esc_url( Navigation::url( 'help' ) ) . '">' . esc_html( Copy::text( 'help.open' ) ) . '</a></p>' );
	}
}
