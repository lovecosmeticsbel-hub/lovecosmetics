<?php
/**
 * Order summary rows of the WooCommerce cart, formatted by WooCommerce:
 * subtotal, each coupon (with its remove link), shipping, fees, taxes, total.
 * The coupon link works in the LC cart (data-lc-cart-link) and in WooCommerce's checkout script
 * (woocommerce-remove-coupon); without JavaScript it is a plain WooCommerce link.
 */

namespace LoveCosmetics\Widgets\Cart;

defined( 'ABSPATH' ) || exit;

final class Totals {

	/**
	 * @param array  $labels subtotal, discount, shipping, shipping_later, free, total.
	 * @param string $base   Page URL for coupon remove links.
	 * @return array<int, array{label:string, value:string, class:string}> value is HTML.
	 */
	public static function rows( array $labels, string $base ): array {
		$cart = WC()->cart;
		$rows = array( array( 'label' => $labels['subtotal'], 'value' => $cart->get_cart_subtotal(), 'class' => 'subtotal' ) );
		foreach ( $cart->get_coupons() as $code => $coupon ) {
			$remove = add_query_arg( array( 'remove_coupon' => rawurlencode( $code ), 'woocommerce-cart-nonce' => wp_create_nonce( 'woocommerce-cart' ) ), $base );
			$rows[] = array(
				'label' => $labels['discount'] . ' <span class="lc-cart__code">' . esc_html( strtoupper( $code ) ) . '</span> <a class="lc-cart__uncoupon" href="' . esc_url( $remove ) . '" data-lc-cart-link aria-label="' . esc_attr( sprintf( /* translators: %s coupon */ __( 'Убрать промокод %s', 'lovecosmetics-widgets' ), $code ) ) . '">×</a>',
				'value' => '−' . wc_price( $cart->get_coupon_discount_amount( $code, $cart->display_cart_ex_tax ) ),
				'class' => 'discount',
			);
		}
		if ( $cart->needs_shipping() ) {
			$rows[] = array( 'label' => $labels['shipping'], 'value' => self::shipping( $labels ), 'class' => 'shipping' );
		}
		foreach ( $cart->get_fees() as $fee ) {
			$rows[] = array( 'label' => esc_html( $fee->name ), 'value' => wc_price( $fee->total ), 'class' => 'fee' );
		}
		if ( wc_tax_enabled() && ! $cart->display_prices_including_tax() ) {
			foreach ( $cart->get_tax_totals() as $tax ) {
				$rows[] = array( 'label' => esc_html( $tax->label ), 'value' => wp_kses_post( $tax->formatted_amount ), 'class' => 'tax' );
			}
		}
		return $rows;
	}

	/** Chosen delivery: "Курьер · 7 Br", "Бесплатно", or "at checkout" when no address yet. */
	private static function shipping( array $labels ): string {
		$chosen = (array) WC()->session->get( 'chosen_shipping_methods', array() );
		$parts  = array();
		foreach ( WC()->shipping()->get_packages() as $i => $package ) {
			$rate = $package['rates'][ $chosen[ $i ] ?? '' ] ?? null;
			if ( $rate ) {
				$cost    = (float) $rate->get_cost() + array_sum( $rate->get_taxes() );
				$parts[] = '<span class="lc-cart__ship-name">' . esc_html( $rate->get_label() ) . '</span> ' . ( $cost > 0 ? wc_price( $cost ) : esc_html( $labels['free'] ) );
			}
		}
		return $parts ? implode( '<br>', $parts ) : esc_html( $labels['shipping_later'] );
	}
}
