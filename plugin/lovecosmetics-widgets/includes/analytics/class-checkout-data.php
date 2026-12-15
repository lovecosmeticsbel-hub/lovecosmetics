<?php
/**
 * The checkout's cart with the chosen shipping (shipping_tier for add_shipping_info) and payment
 * method (payment_type for add_payment_info), as WooCommerce has them in the session.
 */

namespace LoveCosmetics\Widgets\Analytics;

defined( 'ABSPATH' ) || exit;

final class Checkout_Data {

	public static function current(): array {
		$data = Item_Data::cart_payload() ?? array();
		if ( ! $data ) {
			return $data;
		}
		$tier = self::shipping_tier();
		if ( '' !== $tier ) {
			$data['shipping_tier'] = $tier;
		}
		$payment = self::payment_type();
		if ( '' !== $payment ) {
			$data['payment_type'] = $payment;
		}
		return $data;
	}

	private static function shipping_tier(): string {
		$chosen = (array) ( WC()->session ? WC()->session->get( 'chosen_shipping_methods', array() ) : array() );
		$labels = array();
		foreach ( WC()->shipping()->get_packages() as $i => $package ) {
			$rate = $package['rates'][ $chosen[ $i ] ?? '' ] ?? null;
			if ( $rate instanceof \WC_Shipping_Rate ) {
				$labels[] = $rate->get_label();
			}
		}
		return implode( ', ', $labels );
	}

	private static function payment_type(): string {
		$chosen   = WC()->session ? (string) WC()->session->get( 'chosen_payment_method', '' ) : '';
		$gateways = WC()->payment_gateways() ? WC()->payment_gateways()->get_available_payment_gateways() : array();
		$gateway  = $gateways[ $chosen ] ?? ( $gateways ? reset( $gateways ) : null );
		return $gateway ? wp_strip_all_tags( (string) $gateway->get_title() ) : '';
	}
}
