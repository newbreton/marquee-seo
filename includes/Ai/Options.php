<?php
/**
 * AI tool settings.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Ai;

/** Normalize the AI discovery preset, per-bot choices and guide switch. */
final class Options {

	/** Recommended preset: allow search tools, block training tools. */
	public const DEFAULT_PRESET = 'search';

	/** Available presets. */
	public const PRESETS = array( 'search', 'allow', 'block' );

	/** Recommended value for the guide file. */
	public const DEFAULT_LLMS = false;

	/**
	 * Cached bot list.
	 *
	 * @var array<string, array{agent: string, group: string}>|null
	 */
	private static ?array $cached = null;

	/**
	 * Load the bot list from the data directory.
	 *
	 * @return array<string, array{agent: string, group: string}> Bot definitions.
	 */
	public static function bots(): array {
		if ( null !== self::$cached ) {
			return self::$cached;
		}
		$file = dirname( __DIR__, 2 ) . '/data/ai-bots.php';
		$raw  = is_readable( $file ) ? require $file : array();
		$list = array();
		foreach ( is_array( $raw ) ? $raw : array() as $id => $entry ) {
			if ( is_array( $entry ) && is_string( $entry['agent'] ?? null ) && in_array( $entry['group'] ?? '', array( 'search', 'training' ), true ) ) {
				$list[ (string) $id ] = array(
					'agent' => $entry['agent'],
					'group' => $entry['group'],
				);
			}
		}
		self::$cached = $list;
		return $list;
	}

	/**
	 * Normalize a preset name.
	 *
	 * @param mixed $value Submitted preset.
	 */
	public static function preset( mixed $value ): string {
		return is_string( $value ) && in_array( $value, self::PRESETS, true ) ? $value : self::DEFAULT_PRESET;
	}

	/**
	 * Accept only explicit truthy values.
	 *
	 * @param mixed $value Submitted switch.
	 */
	public static function flag( mixed $value ): bool {
		return in_array( $value, array( true, 1, '1' ), true );
	}

	/**
	 * Bot permissions implied by a preset.
	 *
	 * @param string $preset Preset name.
	 * @return array<string, bool> Allowed state per bot.
	 */
	public static function defaults( string $preset ): array {
		$defaults = array();
		foreach ( self::bots() as $id => $bot ) {
			$defaults[ $id ] = match ( $preset ) {
				'allow' => true,
				'block' => false,
				default => 'search' === $bot['group'],
			};
		}
		return $defaults;
	}

	/**
	 * Preserve custom choices until the editor actually changes the preset.
	 *
	 * @param array $current Saved AI options.
	 * @param array $input Submitted fields.
	 */
	public static function merge( array $current, array $input ): array {
		if ( ! in_array( $input['preset'] ?? null, self::PRESETS, true ) ) {
			unset( $input['preset'] );
		} elseif ( $current['preset'] !== $input['preset'] ) {
			$current['bots'] = self::defaults( $input['preset'] );
		}
		return self::settings( array_replace_recursive( $current, $input ) );
	}

	/**
	 * Normalize stored or submitted settings.
	 *
	 * @param mixed $raw Saved settings.
	 * @return array{preset: string, bots: array<string, bool>, llms: bool} Settings.
	 */
	public static function settings( mixed $raw ): array {
		$raw    = is_array( $raw ) ? $raw : array();
		$preset = self::preset( $raw['preset'] ?? null );
		$bots   = self::defaults( $preset );
		$input  = $raw['bots'] ?? null;
		if ( is_array( $input ) ) {
			foreach ( $bots as $id => $default ) {
				$value = $input[ $id ] ?? null;
				if ( in_array( $value, array( true, 1, '1' ), true ) ) {
					$bots[ $id ] = true;
				} elseif ( in_array( $value, array( false, 0, '0' ), true ) ) {
					$bots[ $id ] = false;
				} else {
					$bots[ $id ] = $default;
				}
			}
		}
		return array(
			'preset' => $preset,
			'bots'   => $bots,
			'llms'   => self::flag( $raw['llms'] ?? null ),
		);
	}

	/**
	 * Whether one bot is allowed by the stored map.
	 *
	 * @param array  $settings Normalized settings.
	 * @param string $bot      Bot ID.
	 */
	public static function allowed( array $settings, string $bot ): bool {
		return ! empty( $settings['bots'][ $bot ] );
	}

	/**
	 * User-agent token for one bot.
	 *
	 * @param string $bot Bot ID.
	 */
	public static function agent( string $bot ): string {
		return self::bots()[ $bot ]['agent'] ?? '';
	}
}
