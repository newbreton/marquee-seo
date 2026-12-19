<?php
/**
 * Page details settings. @package FlagshipSEO
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Schema;

/** Normalize published content choices and reusable entity switch. */
final class Options {

	/** Reusable entity post types are off by default. */
	public const DEFAULT_ENTITIES = false;

	/** Topics asked in setup. */
	public const TOPICS = array( 'blog', 'events', 'recipes', 'courses', 'jobs', 'videos', 'products', 'services' );

	/**
	 * Accept only explicit truthy values.
	 *
	 * @param mixed $value Submitted switch.
	 */
	public static function flag( mixed $value ): bool {
		return in_array( $value, array( true, 1, '1' ), true );
	}

	/**
	 * Recommended topic choices.
	 *
	 * @return array<string, bool> Topic map.
	 */
	public static function topics(): array {
		$topics         = array_fill_keys( self::TOPICS, false );
		$topics['blog'] = true;
		return $topics;
	}

	/**
	 * Normalize stored settings.
	 *
	 * @param mixed $raw Saved values.
	 * @return array{entities: bool, publish: array<string, bool>} Settings.
	 */
	public static function settings( mixed $raw ): array {
		$raw    = is_array( $raw ) ? $raw : array();
		$input  = isset( $raw['publish'] ) && is_array( $raw['publish'] ) ? $raw['publish'] : self::topics();
		$topics = array();
		foreach ( self::TOPICS as $topic ) {
			$topics[ $topic ] = array_key_exists( $topic, $input ) ? self::flag( $input[ $topic ] ) : ( 'blog' === $topic );
		}
		return array(
			'entities' => self::flag( $raw['entities'] ?? null ),
			'publish'  => $topics,
		);
	}

	/**
	 * Template ids enabled by a chosen topic.
	 *
	 * @param string $topic Topic key.
	 * @return list<string> Template ids.
	 */
	public static function templates_for( string $topic ): array {
		return match ( $topic ) {
			'blog'     => array( 'how-to', 'book', 'podcast', 'dataset', 'software-application' ),
			'events'   => array( 'event' ),
			'recipes'  => array( 'recipe' ),
			'courses'  => array( 'course' ),
			'jobs'     => array( 'job-posting' ),
			'videos'   => array( 'video-object' ),
			'products' => array( 'product' ),
			'services' => array( 'service' ),
			default    => array(),
		};
	}
}
