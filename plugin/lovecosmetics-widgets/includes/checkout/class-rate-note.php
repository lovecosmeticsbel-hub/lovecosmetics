<?php
/**
 * Shows the delivery term of an LC delivery ("Завтра, 10:00–22:00") under its name wherever
 * WooCommerce lists shipping rates (classic cart and checkout).
 */

namespace LoveCosmetics\Widgets\Checkout;

defined( 'ABSPATH' ) || exit;

final class Rate_Note {

	public static function register_hooks(): void {
		add_action( 'woocommerce_after_shipping_rate', array( self::class, 'render' ) );
		add_filter( 'woocommerce_hidden_order_itemmeta', array( self::class, 'hide_meta' ) );
	}

	/** Tier hints are for the cart only: not shown in the order's shipping line. */
	public static function hide_meta( $keys ) {
		return array_merge( (array) $keys, array( 'lc_next_from', 'lc_next_cost' ) );
	}

	public static function render( $rate ): void {
		$meta = $rate instanceof \WC_Shipping_Rate ? $rate->get_meta_data() : array();
		if ( ! empty( $meta['lc_note'] ) ) {
			echo '<small class="lc-rate-note">' . esc_html( $meta['lc_note'] ) . '</small>';
		}
	}
}
