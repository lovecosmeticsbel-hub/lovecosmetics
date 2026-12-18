<?php
/**
 * The order sum from which delivery is free: the shop's own setting (Free_Threshold_Setting), else
 * the lowest positive one among enabled methods of all zones — a free tier of an LC delivery (Tiers)
 * or the minimum of WooCommerce's free shipping. A delivery free from 0 is not a threshold.
 */

namespace LoveCosmetics\Widgets\Shipping;

defined( 'ABSPATH' ) || exit;

final class Free_Threshold {

	/** Per-method readers of "free from" sums; a method without one gives none. */
	private const READERS = array(
		Tiered_Method::ID                               => 'tiered',
		\LoveCosmetics\Widgets\Evropochta\Method::ID => 'tiered',
		'free_shipping'                                 => 'woo_free',
	);

	private static ?float $cached = null;

	/** Null when no enabled delivery ever becomes free. */
	public static function lowest(): ?float {
		if ( null === self::$cached ) {
			$own          = Free_Threshold_Setting::get();
			$sums         = null !== $own ? array( $own ) : array_filter( self::sums(), static fn( $sum ) => $sum > 0 );
			self::$cached = $sums ? min( $sums ) : -1.0;
		}
		return self::$cached >= 0 ? self::$cached : null;
	}

	/** @return float[] */
	private static function sums(): array {
		$sums = array();
		foreach ( self::methods() as $method ) {
			$reader = self::READERS[ $method->id ] ?? null;
			if ( $reader && 'yes' === $method->enabled ) {
				$sum = self::$reader( $method );
				if ( null !== $sum ) {
					$sums[] = $sum;
				}
			}
		}
		return $sums;
	}

	/** @return \WC_Shipping_Method[] */
	private static function methods(): array {
		$zones   = \WC_Shipping_Zones::get_zones();
		$zones[] = array( 'shipping_methods' => ( new \WC_Shipping_Zone( 0 ) )->get_shipping_methods( true ) );
		return array_merge( ...array_map( static fn( $zone ) => array_values( (array) $zone['shipping_methods'] ), $zones ) );
	}

	private static function tiered( \WC_Shipping_Method $method ): ?float {
		foreach ( $method->tiers() as $tier ) {
			if ( $tier['cost'] <= 0 ) {
				return $tier['from'];
			}
		}
		return null;
	}

	private static function woo_free( \WC_Shipping_Method $method ): ?float {
		$requires = (string) $method->get_option( 'requires' );
		return in_array( $requires, array( 'min_amount', 'either' ), true ) ? (float) $method->get_option( 'min_amount' ) : null;
	}
}
