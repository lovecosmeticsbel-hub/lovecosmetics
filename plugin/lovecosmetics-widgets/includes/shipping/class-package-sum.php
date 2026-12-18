<?php
/**
 * The order sum delivery prices depend on: all goods of the cart after discounts, electronic gift
 * certificates included. WooCommerce's own "contents_cost" counts only the items that are shipped, so
 * a cart of 95 Br + a 450 Br certificate missed "free from 100 Br". The sum is put into the package,
 * hence into the hash WooCommerce caches the rates by.
 */

namespace LoveCosmetics\Widgets\Shipping;

defined( 'ABSPATH' ) || exit;

final class Package_Sum {

	private const KEY = 'lc_order_sum';

	public static function register_hooks(): void {
		add_filter( 'woocommerce_cart_shipping_packages', array( self::class, 'add' ) );
	}

	public static function add( $packages ) {
		$cart = function_exists( 'WC' ) ? WC()->cart : null;
		if ( ! $cart || ! is_array( $packages ) ) {
			return $packages;
		}
		$sum = array_sum( wp_list_pluck( $cart->get_cart(), 'line_total' ) );
		foreach ( $packages as $i => $package ) {
			$packages[ $i ][ self::KEY ] = $sum;
		}
		return $packages;
	}

	public static function of( array $package ): float {
		return (float) ( $package[ self::KEY ] ?? $package['contents_cost'] ?? 0 );
	}
}
