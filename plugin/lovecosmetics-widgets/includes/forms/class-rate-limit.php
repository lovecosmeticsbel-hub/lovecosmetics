<?php
/**
 * Simple per-IP rate limit kept in a transient: at most N hits per window for a scope.
 */

namespace LoveCosmetics\Widgets\Forms;

defined( 'ABSPATH' ) || exit;

final class Rate_Limit {

	/** Counts a hit; false when the limit for this IP is already reached. */
	public static function hit( string $scope, int $max, int $window ): bool {
		$key   = self::key( $scope );
		$count = (int) get_transient( $key );
		if ( $count >= $max ) {
			return false;
		}
		set_transient( $key, $count + 1, $window );
		return true;
	}

	public static function reset( string $scope ): void {
		delete_transient( self::key( $scope ) );
	}

	private static function key( string $scope ): string {
		return 'lcw_rl_' . md5( $scope . '|' . self::ip() );
	}

	private static function ip(): string {
		$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return '' !== $ip ? $ip : 'unknown';
	}
}
