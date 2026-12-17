<?php
/**
 * Host matching and anchor attributes for external links.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Cleanup;

use FlagshipSEO\Html;
use WP_HTML_Tag_Processor;

/** Compile host rules once per request. */
final class Links {
	/**
	 * Internal domains, including the WordPress installation URL.
	 *
	 * @var array
	 */
	private array $internal = array();

	/**
	 * Relationship flags indexed by domain.
	 *
	 * @var array
	 */
	private array $domains = array();

	/**
	 * Build indexes from normalized settings.
	 *
	 * @param array $options Cleanup settings.
	 * @param array $hosts   Site hostnames.
	 */
	public function __construct( private array $options, array $hosts ) {
		foreach ( $hosts as $host ) {
			$host = self::hostname( (string) $host );
			$this->internal[ str_starts_with( $host, 'www.' ) ? substr( $host, 4 ) : $host ] = true;
		}
		foreach ( Rules::REL as $rel ) {
			if ( $options[ $rel ] ) {
				foreach ( explode( "\n", $options[ $rel . '_domains' ] ) as $domain ) {
					$this->domains[ $domain ][ $rel ] = true;
				}
			}
		}
	}

	/**
	 * Normalize a host for comparison, refusing ambiguous international names.
	 *
	 * @param string $host Parsed host without a port.
	 */
	private static function hostname( string $host ): string {
		$host = rtrim( $host, '.' );
		if ( preg_match( '/[^\x00-\x7f]/', $host ) ) {
			$host = function_exists( 'idn_to_ascii' ) ? (string) idn_to_ascii( $host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46 ) : '';
		}
		$ip = trim( $host, '[]' );
		if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return inet_ntop( inet_pton( $ip ) );
		}
		return strtolower( $host );
	}

	/**
	 * Return only requested changes. A local host always wins over a list entry.
	 *
	 * @param string $url Decoded href.
	 */
	public function attributes( string $url ): array {
		if ( ! preg_match( '~^(?:https?:)?//~i', $url ) || str_contains( $url, '\\' ) || preg_match( '/[\x00-\x1f\x7f]/', $url ) ) {
			return array();
		}
		$parts = wp_parse_url( $url );
		if ( empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
			return array();
		}
		$host = self::hostname( $parts['host'] );
		if ( isset( $this->internal[''] ) || isset( $this->internal[ $host ] ) ) {
			return array();
		}
		if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
			return $this->options['new_tab'] ? array( 'noopener' ) : array();
		}
		if ( '' === Rules::domain( $host ) ) {
			return array();
		}
		$flags = $this->options['new_tab'] ? array( 'noopener' => true ) : array();
		do {
			if ( isset( $this->internal[ $host ] ) ) {
				return array();
			}
			$flags += $this->domains[ $host ] ?? array();
			$dot    = strpos( $host, '.' );
			if ( false === $dot ) {
				break;
			}
			$host = substr( $host, $dot + 1 );
		} while ( '' !== $host );
		return array_keys( $flags );
	}

	/**
	 * Preserve unrelated tokens and make repeated passes idempotent.
	 *
	 * @param string $html Filtered content or an HTML document.
	 */
	public function rewrite( string $html ): string {
		return Html::links(
			$html,
			function ( WP_HTML_Tag_Processor $tag, string $href ) {
				$add = $this->attributes( $href );
				if ( ! $add ) {
					return;
				}
				$old    = (string) $tag->get_attribute( 'rel' );
				$tokens = array();
				foreach ( preg_split( '/\s+/', $old, -1, PREG_SPLIT_NO_EMPTY ) as $token ) {
					$tokens[ strtolower( $token ) ] ??= $token;
				}
				if ( $this->options['new_tab'] ) {
					unset( $tokens['opener'] );
					if ( '_blank' !== $tag->get_attribute( 'target' ) ) {
						$tag->set_attribute( 'target', '_blank' );
					}
				}
				foreach ( $add as $token ) {
					$tokens[ $token ] ??= $token;
				}
				$rel = implode( ' ', $tokens );
				if ( $old !== $rel ) {
					$tag->set_attribute( 'rel', $rel );
				}
			}
		);
	}
}
