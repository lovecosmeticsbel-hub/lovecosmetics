<?php
/**
 * One-time login codes: issue, check, burn. A code is 6 digits from PHP's CSPRNG, kept only as
 * an HMAC (with the site's auth salt and the address), so neither the database nor a log ever
 * holds it in the clear. It lives 10 minutes, allows 5 wrong tries and works once; a new code
 * for the same address replaces the old one.
 */

namespace LoveCosmetics\Widgets\Passwordless;

defined( 'ABSPATH' ) || exit;

final class Code_Store {

	public const LENGTH       = 6;
	public const TTL          = 600;
	public const MAX_ATTEMPTS = 5;

	public const OK      = 'ok';
	public const INVALID = 'invalid';
	public const EXPIRED = 'expired';

	/** A fresh code for the address; the previous one stops working. */
	public static function issue( string $email ): string {
		$code = str_pad( (string) random_int( 0, 10 ** self::LENGTH - 1 ), self::LENGTH, '0', STR_PAD_LEFT );
		set_transient(
			self::key( $email ),
			array(
				'hash'     => self::hash( $email, $code ),
				'expires'  => time() + self::TTL,
				'attempts' => 0,
			),
			self::TTL
		);
		return $code;
	}

	/** OK burns the code; INVALID counts a try; EXPIRED — no live code (never sent, used, too old or too many tries). */
	public static function check( string $email, string $code ): string {
		$key    = self::key( $email );
		$record = get_transient( $key );
		if ( ! is_array( $record ) || (int) ( $record['expires'] ?? 0 ) < time() ) {
			delete_transient( $key );
			return self::EXPIRED;
		}
		if ( hash_equals( (string) $record['hash'], self::hash( $email, self::digits( $code ) ) ) ) {
			delete_transient( $key );
			return self::OK;
		}
		$record['attempts'] = (int) $record['attempts'] + 1;
		if ( $record['attempts'] >= self::MAX_ATTEMPTS ) {
			delete_transient( $key );
			return self::EXPIRED;
		}
		set_transient( $key, $record, max( 1, (int) $record['expires'] - time() ) );
		return self::INVALID;
	}

	/** Digits only: «123 456» and «123-456» from a paste still match. */
	public static function digits( string $code ): string {
		return substr( (string) preg_replace( '/\D/', '', $code ), 0, self::LENGTH );
	}

	private static function hash( string $email, string $code ): string {
		return hash_hmac( 'sha256', $code . '|' . $email, wp_salt( 'auth' ) );
	}

	/** The address is not readable in the option name. */
	private static function key( string $email ): string {
		return 'lcw_otp_' . substr( hash( 'sha256', $email ), 0, 40 );
	}
}
