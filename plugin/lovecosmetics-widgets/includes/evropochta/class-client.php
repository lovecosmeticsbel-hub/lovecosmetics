<?php
/**
 * HTTP client of the Европочта API (REST, JSON, key in the "Token" header). Returns the decoded
 * answer, or the raw body for files (labels); any failure — not configured, network, HTTP 4xx/5xx —
 * is a WP_Error with the API's own message.
 */

namespace LoveCosmetics\Widgets\Evropochta;

defined( 'ABSPATH' ) || exit;

final class Client {

	private const BASE    = '/api/external';
	private const TIMEOUT = 20;

	/** @return array|\WP_Error Decoded JSON (an empty array for an empty body). */
	public static function json( string $method, string $path, ?array $body = null, array $query = array() ) {
		$response = self::send( $method, $path, $body, $query );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		return is_array( $data ) ? $data : array();
	}

	/** @return array{body:string, type:string}|\WP_Error A file (PDF label). */
	public static function file( string $path ) {
		$response = self::send( 'GET', $path );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		return array(
			'body' => (string) wp_remote_retrieve_body( $response ),
			'type' => (string) wp_remote_retrieve_header( $response, 'content-type' ),
		);
	}

	/** @return array|\WP_Error The raw WordPress HTTP response of a successful call. */
	private static function send( string $method, string $path, ?array $body = null, array $query = array() ) {
		if ( ! Settings::configured() ) {
			return new \WP_Error( 'lc_ep_config', __( 'Европочта: не заданы адрес API и ключ (WooCommerce → Настройки → Доставка → Европочта).', 'lovecosmetics-widgets' ) );
		}
		$url  = add_query_arg( $query, Settings::api_url() . self::BASE . $path );
		$args = array(
			'method'  => $method,
			'timeout' => self::TIMEOUT,
			'headers' => array(
				'Token'  => Settings::token(),
				'Accept' => 'application/json',
			),
		);
		if ( null !== $body ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $body );
		}
		$response = wp_remote_request( $url, $args );
		if ( is_wp_error( $response ) ) {
			/* translators: %s transport error */
			return new \WP_Error( 'lc_ep_http', sprintf( __( 'Европочта не отвечает: %s', 'lovecosmetics-widgets' ), $response->get_error_message() ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code >= 200 && $code < 300 ) {
			return $response;
		}
		return new \WP_Error( 'lc_ep_' . $code, self::error_text( $code, (string) wp_remote_retrieve_body( $response ) ), array( 'status' => $code ) );
	}

	private static function error_text( int $code, string $body ): string {
		$data    = json_decode( $body, true );
		$message = is_array( $data ) ? (string) ( $data['message'] ?? '' ) : '';
		if ( '' === $message && is_array( $data['unprocessed'] ?? null ) ) {
			$message = implode( '; ', array_filter( array_column( $data['unprocessed'], 'message' ) ) );
		}
		if ( '' === $message && is_array( $data['errors'] ?? null ) ) {
			$message = implode( '; ', array_map( static fn( $e ) => is_array( $e ) ? implode( ', ', $e ) : (string) $e, $data['errors'] ) );
		}
		/* translators: 1: HTTP status, 2: API message */
		return sprintf( __( 'Европочта (%1$d): %2$s', 'lovecosmetics-widgets' ), $code, '' !== $message ? $message : __( 'ошибка без описания', 'lovecosmetics-widgets' ) );
	}
}
