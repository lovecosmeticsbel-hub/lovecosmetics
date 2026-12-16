<?php
/**
 * How often a login code may be sent: per address (one a minute, five an hour) and for the whole
 * site (a fuse against mass sending). Per-IP limits use Forms\Rate_Limit in the controller.
 */

namespace LoveCosmetics\Widgets\Passwordless;

defined( 'ABSPATH' ) || exit;

final class Throttle {

	public const COOLDOWN = 60;

	private const PER_HOUR  = 5;
	private const SITE_HOUR = 300;
	private const HOUR      = 3600;
	private const SITE_KEY  = 'lcw_otp_site';

	/** Seconds to wait before the next code to this address; 0 — may send now. */
	public static function wait( string $email ): int {
		$sent = self::sent( $email );
		if ( ! $sent ) {
			return 0;
		}
		$now  = time();
		$wait = max( 0, (int) max( $sent ) + self::COOLDOWN - $now );
		if ( count( $sent ) >= self::PER_HOUR ) {
			$wait = max( $wait, (int) min( $sent ) + self::HOUR - $now );
		}
		return $wait;
	}

	/** False when the site has sent too many codes this hour. */
	public static function site_allows(): bool {
		return (int) get_transient( self::SITE_KEY ) < self::SITE_HOUR;
	}

	public static function record( string $email ): void {
		$sent   = self::sent( $email );
		$sent[] = time();
		set_transient( self::key( $email ), $sent, self::HOUR );
		$count = (int) get_transient( self::SITE_KEY );
		set_transient( self::SITE_KEY, $count + 1, self::HOUR );
	}

	public static function reset( string $email ): void {
		delete_transient( self::key( $email ) );
	}

	/** @return int[] Send times within the last hour. */
	private static function sent( string $email ): array {
		$since = time() - self::HOUR;
		return array_values( array_filter( array_map( 'intval', (array) get_transient( self::key( $email ) ) ), static fn( int $t ): bool => $t > $since ) );
	}

	private static function key( string $email ): string {
		return 'lcw_otp_t_' . substr( hash( 'sha256', $email ), 0, 38 );
	}
}
