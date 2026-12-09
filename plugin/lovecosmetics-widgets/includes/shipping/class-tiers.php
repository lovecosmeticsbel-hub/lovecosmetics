<?php
/**
 * Price tiers of a delivery method: "from order sum → delivery cost", one per line,
 * e.g. "0 = 7" and "100 = 0" (7 Br below 100 Br, free from 100 Br). Pure functions.
 */

namespace LoveCosmetics\Widgets\Shipping;

defined( 'ABSPATH' ) || exit;

final class Tiers {

	/** @return array<int, array{from:float, cost:float}> Sorted by "from", ascending. */
	public static function parse( string $text ): array {
		$tiers = array();
		foreach ( preg_split( '~\R~', $text ) as $line ) {
			if ( preg_match( '~^\s*([\d.,]+)\s*[=:→>-]+\s*([\d.,]+)\s*$~u', $line, $m ) ) {
				$tiers[] = array( 'from' => self::number( $m[1] ), 'cost' => self::number( $m[2] ) );
			}
		}
		usort( $tiers, static fn( $a, $b ) => $a['from'] <=> $b['from'] );
		return $tiers;
	}

	/** Cost for an order sum; null when the sum is below the first tier (method unavailable). */
	public static function cost( array $tiers, float $sum ): ?float {
		$cost = null;
		foreach ( $tiers as $tier ) {
			if ( $sum >= $tier['from'] ) {
				$cost = $tier['cost'];
			}
		}
		return $cost;
	}

	/** The next sum at which delivery gets cheaper, with that cost; null when it is already the cheapest. */
	public static function next( array $tiers, float $sum ): ?array {
		$current = self::cost( $tiers, $sum );
		foreach ( $tiers as $tier ) {
			if ( $tier['from'] > $sum && ( null === $current || $tier['cost'] < $current ) ) {
				return $tier;
			}
		}
		return null;
	}

	private static function number( string $raw ): float {
		return (float) str_replace( ',', '.', $raw );
	}
}
