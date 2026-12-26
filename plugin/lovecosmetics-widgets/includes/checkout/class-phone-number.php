<?php
/**
 * Phone numbers of the checkout as pure functions: a number typed for a chosen country becomes
 * the international form WooCommerce stores (+375291234567), a stored number is split back into
 * country and national part for the form, and a national part is grouped for display.
 * Rules per country come from Phone_Countries; mirrored by assets/js/phone-input.js.
 */

namespace LoveCosmetics\Widgets\Checkout;

defined( 'ABSPATH' ) || exit;

final class Phone_Number {

	/** What a typed number may contain besides digits: «+375 (29) 123-45-67». */
	private const ALLOWED = '/^[\d\s().+\-]*$/';

	/**
	 * International form (+ and digits) of a number typed for country $iso, or null when it is
	 * not a valid number. A number typed with «+» (or «00») picks its own country by its code.
	 */
	public static function normalize( string $input, string $iso = Phone_Countries::DEFAULT ): ?string {
		$input = trim( $input );
		if ( '' === $input || ! preg_match( self::ALLOWED, $input ) ) {
			return null;
		}
		$digits = (string) preg_replace( '/\D/', '', $input );
		if ( str_starts_with( $input, '+' ) || str_starts_with( $digits, '00' ) ) {
			$digits = str_starts_with( $input, '+' ) ? $digits : substr( $digits, 2 );
			$found  = self::match_international( $digits, $iso );
			return $found ? '+' . $found['dial'] . $found['national'] : null;
		}
		$country = Phone_Countries::get( $iso ) ?? Phone_Countries::get( Phone_Countries::DEFAULT );
		$national = self::national( $digits, $country );
		return null !== $national ? '+' . $country['dial'] . $national : null;
	}

	/** True for a number in the stored form: «+», a known country code and a valid national number. */
	public static function is_international( string $phone ): bool {
		return 1 === preg_match( '/^\+\d+$/', $phone ) && null !== self::match_international( substr( $phone, 1 ), '' );
	}

	/**
	 * Country and national digits of a stored or typed number, for the form. Unknown or broken
	 * numbers keep their digits under the default country so the buyer sees what was saved.
	 *
	 * @return array{iso:string,national:string}
	 */
	public static function split( string $phone ): array {
		$normal = self::normalize( $phone );
		if ( null !== $normal ) {
			$found = self::match_international( substr( $normal, 1 ), Phone_Countries::DEFAULT );
			if ( $found ) {
				return array( 'iso' => $found['iso'], 'national' => $found['national'] );
			}
		}
		return array( 'iso' => Phone_Countries::DEFAULT, 'national' => (string) preg_replace( '/\D/', '', $phone ) );
	}

	/** «291234567» → «29 123-45-67» by the country's groups; extra digits stay at the end. */
	public static function format( string $national, string $iso ): string {
		$country = Phone_Countries::get( $iso );
		$digits  = (string) preg_replace( '/\D/', '', $national );
		if ( ! $country || '' === $digits ) {
			return $digits;
		}
		$parts = array();
		$pos   = 0;
		foreach ( $country['groups'] as $size ) {
			if ( $pos >= strlen( $digits ) ) {
				break;
			}
			$parts[] = substr( $digits, $pos, $size );
			$pos    += $size;
		}
		if ( $pos < strlen( $digits ) ) {
			$parts[ count( $parts ) - 1 ] .= substr( $digits, $pos );
		}
		$first = array_shift( $parts );
		return $first . ( $parts ? ' ' . implode( '-', $parts ) : '' );
	}

	/** Placeholder for the national part: «29 123-45-67». */
	public static function example( string $iso ): string {
		$country = Phone_Countries::get( $iso );
		if ( ! $country ) {
			return '';
		}
		$lead = array(
			'BY' => '29',
			'RU' => '912',
			'KZ' => '701',
			'LV' => '21',
			'GE' => '555',
			'UA' => '50',
			'US' => '201',
			'TR' => '501',
		)[ $country['iso'] ] ?? '5';
		$digits = substr( $lead . '1234567890123', 0, $country['max'] );
		return self::format( $digits, $country['iso'] );
	}

	/** National digits for a country, after dropping a typed country code or trunk prefix; null if invalid. */
	private static function national( string $digits, array $country ): ?string {
		$candidates = array( $digits );
		if ( '' !== $country['trunk'] && str_starts_with( $digits, $country['trunk'] ) ) {
			$candidates[] = substr( $digits, strlen( $country['trunk'] ) );
		}
		if ( str_starts_with( $digits, $country['dial'] ) ) {
			$candidates[] = substr( $digits, strlen( $country['dial'] ) );
		}
		foreach ( $candidates as $candidate ) {
			if ( self::valid( $candidate, $country ) ) {
				return $candidate;
			}
		}
		return null;
	}

	private static function valid( string $national, array $country ): bool {
		$length = strlen( $national );
		return $length >= $country['min'] && $length <= $country['max'] && 1 === preg_match( '/^(?:' . $country['lead'] . ')/', $national );
	}

	/**
	 * Country whose code starts $digits and whose rules the rest passes. Countries sharing a code
	 * (+7: Russia, Kazakhstan) are told apart by the leading digits; $prefer wins a tie.
	 *
	 * @return array{iso:string,dial:string,national:string}|null
	 */
	private static function match_international( string $digits, string $prefer ): ?array {
		$found = null;
		foreach ( Phone_Countries::all() as $country ) {
			if ( ! str_starts_with( $digits, $country['dial'] ) ) {
				continue;
			}
			$national = substr( $digits, strlen( $country['dial'] ) );
			if ( ! self::valid( $national, $country ) ) {
				continue;
			}
			if ( null === $found || $country['iso'] === $prefer ) {
				$found = array( 'iso' => $country['iso'], 'dial' => $country['dial'], 'national' => $national );
			}
		}
		return $found;
	}
}
