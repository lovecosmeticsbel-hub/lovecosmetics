<?php
/**
 * Map embed address for the contacts widget: accepts a URL or a pasted <iframe> code,
 * keeps it only when it points to a known map service over https.
 */

namespace LoveCosmetics\Widgets\Contacts;

defined( 'ABSPATH' ) || exit;

final class Map_Embed {

	/** Hosts (and their subdomains) allowed in the map frame. */
	public const HOSTS = array( 'yandex.ru', 'yandex.by', 'google.com', 'maps.google.com', 'openstreetmap.org' );

	/** Clean https URL, or '' when the address is not an allowed map. */
	public static function sanitize( string $raw ): string {
		$url = trim( html_entity_decode( self::from_iframe( trim( $raw ) ), ENT_QUOTES ) );
		if ( str_starts_with( $url, '//' ) ) {
			$url = 'https:' . $url;
		}
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] ) ) {
			return '';
		}
		if ( ! in_array( strtolower( $parts['scheme'] ?? '' ), array( 'http', 'https' ), true ) || ! self::allowed_host( strtolower( $parts['host'] ) ) ) {
			return '';
		}
		$clean = 'https://' . strtolower( $parts['host'] ) . ( $parts['path'] ?? '/' ) . ( isset( $parts['query'] ) ? '?' . $parts['query'] : '' );
		return esc_url_raw( $clean, array( 'https' ) );
	}

	private static function allowed_host( string $host ): bool {
		foreach ( self::HOSTS as $allowed ) {
			if ( $host === $allowed || str_ends_with( $host, '.' . $allowed ) ) {
				return true;
			}
		}
		return false;
	}

	/** The src of a pasted <iframe …> code; anything else is returned as is. */
	private static function from_iframe( string $raw ): string {
		if ( ! str_contains( $raw, '<' ) ) {
			return $raw;
		}
		return preg_match( '/<iframe[^>]*\ssrc\s*=\s*["\']([^"\']+)["\']/i', $raw, $m ) ? $m[1] : '';
	}
}
