<?php
/**
 * Totals of an order for the emails, in the words of the LC cart and checkout: items at regular
 * prices and the sale discount (or one «Товары» row), each promo code, delivery, fees, taxes,
 * refunds; then the total, the buyer's benefit and the payment line. Amounts come from the order
 * itself — nothing is recalculated, the total is WooCommerce's.
 */

namespace LoveCosmetics\Widgets\Emails;

defined( 'ABSPATH' ) || exit;

final class Order_Summary {

	/**
	 * @return array<int, array{label:string, value:string, class:string}> label and value are HTML.
	 */
	public static function rows( \WC_Order $order ): array {
		return array_merge(
			self::item_rows( $order ),
			self::coupon_rows( $order ),
			self::delivery_rows( $order ),
			self::fee_rows( $order ),
			self::tax_rows( $order ),
			self::refund_rows( $order )
		);
	}

	public static function total( \WC_Order $order ): string {
		return (string) $order->get_formatted_order_total();
	}

	/** Sale discount plus promo codes. */
	public static function benefit( \WC_Order $order ): float {
		return Order_Lines::totals( $order )['save'] + self::coupons_total( $order );
	}

	private static function item_rows( \WC_Order $order ): array {
		$lines = Order_Lines::totals( $order );
		if ( round( $lines['save'], wc_get_price_decimals() ) <= 0 ) {
			return array( self::row( __( 'Товары', 'lovecosmetics-widgets' ), self::money( $order, $lines['regular'] ), 'subtotal' ) );
		}
		return array(
			self::row( __( 'Товары без скидки', 'lovecosmetics-widgets' ), self::money( $order, $lines['regular'] ), 'regular' ),
			self::row( __( 'Скидка на товары', 'lovecosmetics-widgets' ), '−' . self::money( $order, $lines['save'] ), 'sale' ),
		);
	}

	private static function coupon_rows( \WC_Order $order ): array {
		$rows = array();
		foreach ( $order->get_items( 'coupon' ) as $coupon ) {
			$label  = esc_html__( 'Промокод', 'lovecosmetics-widgets' ) . ' <b class="lc-em-code">' . esc_html( strtoupper( $coupon->get_code() ) ) . '</b>';
			$rows[] = array( 'label' => $label, 'value' => '−' . self::money( $order, self::coupon_amount( $coupon ) ), 'class' => 'discount' );
		}
		return $rows;
	}

	private static function delivery_rows( \WC_Order $order ): array {
		$delivery = Delivery::of( $order );
		if ( null === $delivery ) {
			return array();
		}
		$cost = round( $delivery['cost'], wc_get_price_decimals() ) > 0 ? self::money( $order, $delivery['cost'] ) : esc_html__( 'Бесплатно', 'lovecosmetics-widgets' );
		return array(
			array(
				'label' => esc_html__( 'Доставка', 'lovecosmetics-widgets' ) . ' <span class="lc-em-muted">· ' . esc_html( $delivery['name'] ) . '</span>',
				'value' => $cost,
				'class' => 'shipping',
			),
		);
	}

	private static function fee_rows( \WC_Order $order ): array {
		$rows = array();
		foreach ( $order->get_fees() as $fee ) {
			$amount = (float) $fee->get_total() + ( Order_Lines::with_tax() ? (float) $fee->get_total_tax() : 0.0 );
			$rows[] = self::row( $fee->get_name(), self::money( $order, $amount ), 'fee' );
		}
		return $rows;
	}

	private static function tax_rows( \WC_Order $order ): array {
		if ( ! wc_tax_enabled() || Order_Lines::with_tax() ) {
			return array();
		}
		$rows = array();
		foreach ( $order->get_tax_totals() as $tax ) {
			$rows[] = array( 'label' => esc_html( $tax->label ), 'value' => wp_kses_post( $tax->formatted_amount ), 'class' => 'tax' );
		}
		return $rows;
	}

	private static function refund_rows( \WC_Order $order ): array {
		$rows = array();
		foreach ( $order->get_refunds() as $refund ) {
			$reason = trim( (string) $refund->get_reason() );
			$label  = esc_html__( 'Возврат', 'lovecosmetics-widgets' ) . ( '' !== $reason ? ' <span class="lc-em-muted">· ' . esc_html( $reason ) . '</span>' : '' );
			$rows[] = array( 'label' => $label, 'value' => '−' . self::money( $order, (float) $refund->get_amount() ), 'class' => 'refund' );
		}
		return $rows;
	}

	private static function coupons_total( \WC_Order $order ): float {
		$sum = 0.0;
		foreach ( $order->get_items( 'coupon' ) as $coupon ) {
			$sum += self::coupon_amount( $coupon );
		}
		return $sum;
	}

	private static function coupon_amount( \WC_Order_Item_Coupon $coupon ): float {
		return (float) $coupon->get_discount() + ( Order_Lines::with_tax() ? (float) $coupon->get_discount_tax() : 0.0 );
	}

	/** Row with a plain-text label. */
	private static function row( string $label, string $value, string $class ): array {
		return array( 'label' => esc_html( $label ), 'value' => $value, 'class' => $class );
	}

	public static function money( \WC_Order $order, float $amount ): string {
		return wc_price( $amount, array( 'currency' => $order->get_currency() ) );
	}
}
