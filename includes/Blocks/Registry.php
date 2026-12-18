<?php
/**
 * Block type, asset and hook registration.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Blocks;

use FlagshipSEO\UX\Copy;

/** Register the nine blocks, their assets and supporting hooks. */
final class Registry {

	/** Block folder slugs in display order. */
	public const SLUGS = array(
		'quick-answer',
		'key-facts',
		'questions-answers',
		'sources',
		'reviewed-date',
		'table-of-contents',
		'hide-from-previews',
		'breadcrumbs',
		'page-list',
	);

	/**
	 * Use the main plugin file for asset URLs and version.
	 *
	 * @param string $file Main plugin file.
	 */
	public function __construct( private string $file ) {}

	/** Register WordPress hooks. */
	public function boot(): void {
		add_action( 'init', array( $this, 'register' ) );
		add_filter( 'block_categories_all', array( $this, 'category' ) );
		add_filter( 'the_content', array( Toc::class, 'filter' ), 20 );
		PageList::register();
		Shortcodes::register();
	}

	/**
	 * Add the Flagship SEO block category when missing.
	 *
	 * @param array $categories Existing block categories.
	 * @return array Modified categories.
	 */
	public function category( array $categories ): array {
		foreach ( $categories as $category ) {
			if ( isset( $category['slug'] ) && 'flagship-seo' === $category['slug'] ) {
				return $categories;
			}
		}
		array_unshift(
			$categories,
			array(
				'slug'  => 'flagship-seo',
				'title' => Copy::text( 'blocks.category' ),
			)
		);
		return $categories;
	}

	/** Register block types, shared assets and editor strings. */
	public function register(): void {
		$data    = get_file_data( $this->file, array( 'version' => 'Version' ) );
		$version = (string) ( $data['version'] ?? '0.9.0' );

		wp_register_style( 'mrqseo-blocks', plugins_url( 'assets/blocks.css', $this->file ), array(), $version );
		wp_register_style( 'mrqseo-blocks-editor-style', plugins_url( 'assets/blocks-editor.css', $this->file ), array( 'mrqseo-blocks' ), $version );
		wp_register_script( 'mrqseo-builder-toc', plugins_url( 'assets/builder-toc.js', $this->file ), array(), $version, true );
		wp_register_script( 'mrqseo-blocks-editor', plugins_url( 'assets/blocks.js', $this->file ), array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ), $version, true );
		wp_add_inline_script( 'mrqseo-blocks-editor', 'window.mrqseoBlocks = ' . wp_json_encode( self::strings() ) . ';', 'before' );

		foreach ( self::SLUGS as $slug ) {
			register_block_type(
				__DIR__ . '/blocks/' . $slug,
				array(
					'title'       => Copy::text( 'blocks.name-' . $slug ),
					'description' => Copy::text( 'blocks.desc-' . $slug ),
				)
			);
		}
	}

	/**
	 * Build the editor string bundle from the copy dictionary.
	 *
	 * @return array{help: array<string, string>, text: array<string, string>} Editor strings.
	 */
	public static function strings(): array {
		$help = array();
		foreach ( self::SLUGS as $slug ) {
			$help[ $slug ] = Copy::text( 'blocks.help-' . $slug );
		}

		return array(
			'help' => $help,
			'text' => array(
				'panel'                 => Copy::text( 'blocks.editor-panel' ),
				'title'                 => Copy::text( 'blocks.editor-title' ),
				'tocPreview'            => Copy::text( 'blocks.editor-toc-preview' ),
				'breadcrumbsPreview'    => Copy::text( 'blocks.editor-breadcrumbs-preview' ),
				'pageListPreview'       => Copy::text( 'blocks.editor-page-list-preview' ),
				'fact'                  => Copy::text( 'blocks.editor-fact' ),
				'addFact'               => Copy::text( 'blocks.editor-add-fact' ),
				'removeFact'            => Copy::text( 'blocks.remove-fact' ),
				'removeQuestion'        => Copy::text( 'blocks.remove-question' ),
				'removeSource'          => Copy::text( 'blocks.remove-source' ),
				'remove'                => Copy::text( 'blocks.editor-remove' ),
				'question'              => Copy::text( 'blocks.editor-question' ),
				'answer'                => Copy::text( 'blocks.editor-answer' ),
				'addQuestion'           => Copy::text( 'blocks.editor-add-question' ),
				'sourceLabel'           => Copy::text( 'blocks.editor-source-label' ),
				'sourceUrl'             => Copy::text( 'blocks.editor-source-url' ),
				'addSource'             => Copy::text( 'blocks.editor-add-source' ),
				'date'                  => Copy::text( 'blocks.editor-date' ),
				'datePlaceholder'       => Copy::text( 'blocks.editor-date-placeholder' ),
				'dateHelp'              => Copy::text( 'blocks.editor-date-help' ),
				'answerPlaceholder'     => Copy::text( 'blocks.editor-answer-placeholder' ),
				'tocHeadingPlaceholder' => Copy::text( 'blocks.editor-toc-heading-placeholder' ),
			),
		);
	}
}
