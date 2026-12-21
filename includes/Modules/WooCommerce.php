<?php
/**
 * WooCommerce compatibility module.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Modules;

use FlagshipSEO\Module;
use FlagshipSEO\UX\Copy;
use FlagshipSEO\UX\Navigation;
use FlagshipSEO\Woo\Controls;
use FlagshipSEO\Woo\Options;
use FlagshipSEO\Woo\Pages;
use FlagshipSEO\Woo\ProductData;
use FlagshipSEO\Woo\Sitemap;
use FlagshipSEO\Woo\TitleTemplates;

/** Reuse WooCommerce product data and apply safe automatic defaults. */
final class WooCommerce implements Module {

	/** Module setting key. */
	public const ID = 'woocommerce';

	/** Stable settings key. */
	public function id(): string {
		return self::ID;
	}

	/** Display name. */
	public function label(): string {
		return Copy::text( 'woocommerce.switch' );
	}

	/** Attach helpers only while WooCommerce is loaded. */
	public function boot(): void {
		if ( ! Options::active() ) {
			return;
		}
		add_filter( 'wp_robots', array( Pages::class, 'robots' ), 20 );
		add_filter( 'wp_sitemaps_posts_query_args', array( Sitemap::class, 'query' ), 10, 2 );
		add_filter( 'woocommerce_structured_data_product', array( ProductData::class, 'merge' ), 10, 2 );
		add_filter( 'mrqseo_title_templates', array( TitleTemplates::class, 'filter' ) );
	}

	/** Register the advanced settings tab and dashboard card. */
	public function register_pages(): void {
		Navigation::register_page(
			'technical',
			'woocommerce',
			'woocommerce.page',
			static function ( array $options ): void {
				Controls::page( $options );
			},
			'advanced'
		);
		Navigation::register_page(
			'dashboard',
			'woocommerce-card',
			'woocommerce.card',
			static function ( array $options ): void {
				Controls::dashboard( $options );
			}
		);
	}
}
