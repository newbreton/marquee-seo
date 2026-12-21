<?php
/**
 * Admin-initiated local sitemap diagnostics.
 *
 * @package FlagshipSEO
 */

namespace FlagshipSEO\Sitemaps;

use FlagshipSEO\UX\Copy;

/** Inspect one XML document per authenticated request. */
final class Health {
	private const CACHE = 'mrqseo_sitemap_health';

	/** Start a new check or resume the server-owned queue. */
	public static function check(): void {
		check_ajax_referer( 'mrqseo_sitemap_health' );
		if ( ! current_user_can( \FlagshipSEO\Access\Roles::CAPABILITY ) ) {
			wp_send_json_error( esc_html( Copy::text( 'ui.denied' ) ), 403 );
		}
		$token = isset( $_POST['token'] ) && is_string( $_POST['token'] ) ? sanitize_key( wp_unslash( $_POST['token'] ) ) : '';
		$new   = '' === $token;
		$token = $new ? wp_generate_uuid4() : $token;
		if ( ! wp_is_uuid( $token, 4 ) ) {
			wp_send_json_error( Copy::text( 'sitemaps.invalid' ), 400 );
		}
		$cache = self::CACHE . '_' . get_current_user_id() . '_' . $token;
		$state = get_transient( $cache );
		if ( $new ) {
			$state = array(
				'token'     => $token,
				'cursor'    => 0,
				'remaining' => 0,
				'failed'    => 0,
				'count'     => 0,
				'errors'    => array(),
				'status'    => 0,
			);
		} elseif ( ! $state || $state['token'] !== $token ) {
			wp_send_json_error( Copy::text( 'sitemaps.expired' ) );
		}
		$url = get_sitemap_url( 'index' );
		if ( ! $new ) {
			$key   = $cache . '_' . intdiv( $state['cursor'], 250 );
			$chunk = get_transient( $key );
			$url   = $chunk[ $state['cursor'] % 250 ] ?? null;
			if ( ! $url ) {
				wp_send_json_error( Copy::text( 'sitemaps.missing' ) );
			}
			++$state['cursor'];
			--$state['remaining'];
			if ( ! $state['remaining'] || 0 === $state['cursor'] % 250 ) {
				delete_transient( $key );
			}
		}
		$result = self::read( (string) $url, ! $state['status'] );
		if ( ! $state['status'] ) {
			$state['status'] = $result['status'];
		}
		if ( isset( $result['error'] ) ) {
			++$state['failed'];
			if ( $state['failed'] <= 20 ) {
				$state['errors'][] = $url . ' — ' . $result['error'];
			}
		} elseif ( isset( $result['children'] ) ) {
			$state['remaining'] = count( $result['children'] );
			foreach ( array_chunk( $result['children'], 250 ) as $number => $chunk ) {
				set_transient( $cache . '_' . $number, $chunk, DAY_IN_SECONDS );
			}
		} else {
			$state['count'] += $result['count'];
		}
		if ( empty( $state['remaining'] ) ) {
			delete_transient( $cache );
			$state['token'] = '';
		} else {
			set_transient( $cache, $state, 10 * MINUTE_IN_SECONDS );
		}
		/* translators: 1: Index HTTP status, 2: Page URLs, 3: Remaining files, 4: Errors. */
		$message = sprintf( Copy::text( 'sitemaps.status' ), $state['status'] ? $state['status'] : Copy::text( 'sitemaps.unknown' ), $state['count'], $state['remaining'], $state['failed'] );
		if ( $state['failed'] > 20 ) {
			$message .= ' ' . Copy::text( 'sitemaps.first' );
		}
		wp_send_json_success(
			array(
				'token'   => $state['token'],
				'message' => implode( "\n", array_merge( array( $message ), $state['errors'] ) ),
			)
		);
	}

	/**
	 * Fetch only the local index and WordPress sitemap paths without redirects.
	 *
	 * @param string $url   Index or provider URL.
	 * @param bool   $index Whether to expect a sitemap index.
	 */
	public static function read( string $url, bool $index ): array {
		$home = home_url( '/' );
		if ( ! str_starts_with( $url, $home ) || ! preg_match( '/^(?:wp-sitemap(?:-[a-z0-9_-]+)?\.xml|\?sitemap=[a-z0-9_-]+(?:&(?:sitemap-subtype|paged)=[a-z0-9_-]+)*)$/Di', substr( $url, strlen( $home ) ) ) ) {
			return array(
				'status' => 0,
				'error'  => Copy::text( 'sitemaps.outside' ),
			);
		}
		$response = wp_remote_get(
			$url,
			array(
				'timeout'             => 10,
				'redirection'         => 0,
				'limit_response_size' => 8 * MB_IN_BYTES,
			)
		);
		if ( is_wp_error( $response ) ) {
			return array(
				'status' => 0,
				'error'  => $response->get_error_message(),
			);
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		$body   = wp_remote_retrieve_body( $response );
		if ( 200 !== $status ) {
			return array(
				'status' => $status,

				/* translators: %d: HTTP response code. */
				'error'  => sprintf( Copy::text( 'sitemaps.http' ), $status ),
			);
		}
		if ( ! function_exists( 'simplexml_load_string' ) || false !== stripos( $body, '<!DOCTYPE' ) ) {
			return array(
				'status' => $status,
				'error'  => Copy::text( 'sitemaps.reader' ),
			);
		}
		$xml      = simplexml_load_string( $body, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
		$expected = $index ? 'sitemapindex' : 'urlset';
		$element  = $index ? 'sitemap' : 'url';
		if ( false === $xml || $expected !== $xml->getName() || ! isset( $xml->$element ) ) {
			return array(
				'status' => $status,
				'error'  => Copy::text( 'sitemaps.bad' ),
			);
		}
		$locations = array();
		foreach ( $xml->$element as $item ) {
			$location = trim( (string) $item->loc );
			if ( ! filter_var( $location, FILTER_VALIDATE_URL ) ) {
				return array(
					'status' => $status,
					'error'  => Copy::text( 'sitemaps.location' ),
				);
			}
			$locations[] = $location;
		}
		return $index ? array(
			'status'   => $status,
			'children' => array_values( array_unique( $locations ) ),
		) : array(
			'status' => $status,
			'count'  => count( $locations ),
		);
	}
}
