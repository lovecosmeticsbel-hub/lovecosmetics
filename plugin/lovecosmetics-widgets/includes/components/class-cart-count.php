<?php
/**
 * Cart item count markup, kept current by WooCommerce's own cart fragments
 * (the same AJAX refresh that updates the mini cart after "add to cart").
 */

namespace LoveCosmetics\Widgets\Components;

defined( 'ABSPATH' ) || exit;

final class Cart_Count {

	public static function register_hooks(): void {
		add_filter( 'woocommerce_add_to_cart_fragments', array( self::class, 'fragment' ) );
	}

	public static function html(): string {
		$count = function_exists( 'WC' ) && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
		return sprintf( '<span class="lc-cart-count" data-count="%1$d">%1$d</span>', $count );
	}

	public static function fragment( $fragments ) {
		$fragments['span.lc-cart-count'] = self::html();
		return $fragments;
	}
}
