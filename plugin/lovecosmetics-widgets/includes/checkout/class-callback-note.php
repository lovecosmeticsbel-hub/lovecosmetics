<?php
/**
 * «Заказ принят»: tells the buyer the shop will call the number from the order to confirm it.
 */

namespace LoveCosmetics\Widgets\Checkout;

defined( 'ABSPATH' ) || exit;

final class Callback_Note {

	public static function register_hooks(): void {
		add_filter( 'woocommerce_thankyou_order_received_text', array( self::class, 'append' ), 10, 2 );
	}

	/** @param \WC_Order|false|null $order */
	public static function append( $text, $order ): string {
		$text = (string) $text;
		if ( ! $order instanceof \WC_Order || ! $order->has_status( array( 'pending', 'on-hold', 'processing' ) ) ) {
			return $text;
		}
		$phone = trim( $order->get_billing_phone() );
		if ( '' === $phone ) {
			return $text;
		}
		/* translators: %s: phone number from the order. */
		$note = sprintf( esc_html__( 'Мы позвоним по номеру %s, чтобы подтвердить заказ.', 'lovecosmetics-widgets' ), esc_html( $phone ) );
		return $text . ' ' . $note;
	}
}
