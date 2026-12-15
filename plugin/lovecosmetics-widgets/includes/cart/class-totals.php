<?php
/**
 * Order summary rows of the WooCommerce cart, formatted by WooCommerce:
 * subtotal (or, when labels ask for it and items are on sale: items at regular prices and the sale
 * discount), each coupon (with its remove link), shipping, fees, taxes, total.
 * The coupon link works in the LC cart (data-lc-cart-link) and in WooCommerce's checkout script
 * (woocommerce-remove-coupon); without JavaScript it is a plain WooCommerce link.
 */

namespace LoveCosmetics\Widgets\Cart;

defined( 'ABSPATH' ) || exit;

final class Totals {

	/**
	 * @param array  $labels subtotal, discount, shipping, shipping_later, free, total; optional regular and sale.
	 * @param string $base   Page URL for coupon remove links.
	 * @return array<int, array{label:string, value:string, class:string}> value is HTML.
	 */
	public static function rows( array $labels, string $base ): array {
		$cart = WC()->cart;
		$rows = array_merge( self::item_rows( $labels ), self::coupon_rows( $labels['discount'], $base ) );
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

	/**
	 * Items: one subtotal row, or "regular prices" and "sale discount" rows that add up to the same
	 * subtotal — the total stays WooCommerce's own, so nothing is taken off twice.
	 */
	public static function item_rows( array $labels ): array {
		$sale = isset( $labels['regular'], $labels['sale'] ) ? Line_Price::cart() : array( 'save' => 0.0 );
		if ( round( $sale['save'], wc_get_price_decimals() ) <= 0 ) {
			return array( array( 'label' => $labels['subtotal'], 'value' => WC()->cart->get_cart_subtotal(), 'class' => 'subtotal' ) );
		}
		return array(
			array( 'label' => $labels['regular'], 'value' => wc_price( $sale['regular'] ), 'class' => 'regular' ),
			array( 'label' => $labels['sale'], 'value' => '−' . wc_price( $sale['save'] ), 'class' => 'sale' ),
		);
	}

	/**
	 * One row per applied coupon; with $base '' (the mini cart) without the remove link.
	 *
	 * @return array<int, array{label:string, value:string, class:string}>
	 */
	public static function coupon_rows( string $label, string $base ): array {
		$cart = WC()->cart;
		$rows = array();
		foreach ( $cart->get_coupons() as $code => $coupon ) {
			$remove = '' !== $base ? add_query_arg( array( 'remove_coupon' => rawurlencode( $code ), 'woocommerce-cart-nonce' => wp_create_nonce( 'woocommerce-cart' ) ), $base ) : '';
			$rows[] = array(
				'label' => $label . ' <span class="lc-cart__code">' . esc_html( strtoupper( $code ) ) . '</span>' . ( '' !== $remove ? ' <a class="lc-cart__uncoupon" href="' . esc_url( $remove ) . '" data-lc-cart-link aria-label="' . esc_attr( sprintf( /* translators: %s coupon */ __( 'Убрать промокод %s', 'lovecosmetics-widgets' ), $code ) ) . '">×</a>' : '' ),
				'value' => '−' . wc_price( $cart->get_coupon_discount_amount( $code, $cart->display_cart_ex_tax ) ),
				'class' => 'discount',
			);
		}
		return $rows;
	}

	/** Items after sale prices and coupons, without delivery: the mini cart's subtotal. */
	public static function after_coupons(): float {
		$cart = WC()->cart;
		$tax  = $cart->display_prices_including_tax();
		return (float) $cart->get_subtotal() + ( $tax ? (float) $cart->get_subtotal_tax() : 0.0 ) - (float) $cart->get_discount_total() - ( $tax ? (float) $cart->get_discount_tax() : 0.0 );
	}

	/** What the buyer saves: sale prices plus coupons. */
	public static function benefit(): float {
		$cart   = WC()->cart;
		$coupon = (float) $cart->get_discount_total() + ( $cart->display_prices_including_tax() ? (float) $cart->get_discount_tax() : 0.0 );
		return Line_Price::cart()['save'] + $coupon;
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
