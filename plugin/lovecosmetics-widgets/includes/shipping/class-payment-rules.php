<?php
/**
 * "Delivery X → only payment Y": when the chosen shipping method is an LC delivery with
 * a payment list, WooCommerce offers only those gateways (server side, so the classic and
 * block checkouts and the final order check all agree), and the checkout shows the hint: under
 * the payment methods in the LC checkout, above the order button in WooCommerce's own one (both
 * spots are re-rendered by the checkout AJAX).
 */

namespace LoveCosmetics\Widgets\Shipping;

defined( 'ABSPATH' ) || exit;

final class Payment_Rules {

	public static function register_hooks(): void {
		add_filter( 'woocommerce_available_payment_gateways', array( self::class, 'filter' ), 20 );
		add_action( 'lcw_checkout_after_payment_methods', array( self::class, 'notice' ) );
		add_action( 'woocommerce_review_order_before_submit', array( self::class, 'notice_default' ) );
	}

	public static function filter( $gateways ) {
		if ( ! is_array( $gateways ) || is_admin() && ! wp_doing_ajax() || is_wc_endpoint_url( 'order-pay' ) ) {
			return $gateways;
		}
		$allowed = self::allowed();
		if ( ! $allowed ) {
			return $gateways;
		}
		$limited = array_intersect_key( $gateways, array_flip( $allowed ) );
		// Never leave the buyer with nothing to pay with: a misconfigured list keeps all gateways.
		return $limited ? $limited : $gateways;
	}

	/** WooCommerce's own checkout only: the LC checkout shows the hint under the methods. */
	public static function notice_default(): void {
		if ( ! \LoveCosmetics\Widgets\Checkout\Context::active() ) {
			self::notice();
		}
	}

	public static function notice(): void {
		$method = self::chosen_method();
		$text   = $method && self::allowed() ? trim( (string) $method->get_option( 'pay_notice' ) ) : '';
		if ( '' !== $text ) {
			echo '<p class="lc-pay-notice" role="status">' . esc_html( $text ) . '</p>';
		}
	}

	/** Gateway ids allowed by the chosen LC delivery; [] = no limit. */
	private static function allowed(): array {
		$method = self::chosen_method();
		return $method ? $method->payments() : array();
	}

	private static function chosen_method(): ?Tiered_Method {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return null;
		}
		foreach ( (array) WC()->session->get( 'chosen_shipping_methods', array() ) as $rate_id ) {
			[ $id, $instance ] = array_pad( explode( ':', (string) $rate_id ), 2, 0 );
			if ( in_array( $id, Tiered_Method::ids(), true ) && (int) $instance > 0 ) {
				$method = \WC_Shipping_Zones::get_shipping_method( (int) $instance );
				if ( $method instanceof Tiered_Method && $method->payments() ) {
					return $method;
				}
			}
		}
		return null;
	}
}
