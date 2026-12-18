<?php
/**
 * "До бесплатной доставки осталось …": reads the chosen delivery rate of the cart. LC deliveries
 * (Tiers) put the next cheaper tier into the rate meta; WooCommerce free shipping has min_amount.
 */

namespace LoveCosmetics\Widgets\Cart;

defined( 'ABSPATH' ) || exit;

final class Shipping_Progress {

	/**
	 * @return array{left:float, target:float, cost:float, percent:int}|null left = 0: an LC delivery
	 *         is already free; null when there is nothing to show.
	 */
	public static function get(): ?array {
		$cart = WC()->cart;
		if ( ! $cart || ! $cart->needs_shipping() ) {
			return null;
		}
		$sum  = (float) $cart->get_cart_contents_total() + (float) $cart->get_cart_contents_tax();
		$rate = self::chosen_rate();
		$meta = $rate ? $rate->get_meta_data() : array();
		if ( isset( $meta['lc_next_from'] ) ) {
			return self::view( $sum, (float) $meta['lc_next_from'], (float) ( $meta['lc_next_cost'] ?? 0 ) );
		}
		if ( $rate && in_array( $rate->get_method_id(), \LoveCosmetics\Widgets\Shipping\Tiered_Method::ids(), true ) && (float) $rate->get_cost() <= 0 ) {
			return array( 'left' => 0.0, 'target' => $sum, 'cost' => 0.0, 'percent' => 100 );
		}
		return null;
	}

	private static function view( float $sum, float $target, float $cost ): ?array {
		if ( $target <= $sum ) {
			return null;
		}
		return array(
			'left'    => $target - $sum,
			'target'  => $target,
			'cost'    => $cost,
			'percent' => (int) min( 100, round( $sum / $target * 100 ) ),
		);
	}

	private static function chosen_rate(): ?\WC_Shipping_Rate {
		$chosen   = (array) WC()->session->get( 'chosen_shipping_methods', array() );
		$packages = WC()->shipping()->get_packages();
		foreach ( $packages as $i => $package ) {
			$id = $chosen[ $i ] ?? '';
			if ( isset( $package['rates'][ $id ] ) ) {
				return $package['rates'][ $id ];
			}
			if ( ! empty( $package['rates'] ) ) {
				return reset( $package['rates'] );
			}
		}
		return null;
	}
}
