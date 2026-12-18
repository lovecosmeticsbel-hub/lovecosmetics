<?php
/**
 * Order → request of POST /postal/create to the picked office or, by courier, to the order's
 * address; receiver from the billing data, weight from the products (or the default), cash on delivery for unpaid orders paid on receipt.
 */

namespace LoveCosmetics\Widgets\Evropochta;

defined( 'ABSPATH' ) || exit;

final class Payload {

	private const TO_OFFICE = 1;
	private const TO_DOOR   = 2;

	/** @return array|\WP_Error */
	public static function from_order( \WC_Order $order ) {
		$courier = Store_Choice::order_by_courier( $order );
		$target  = $courier ? Address::parts( $order ) : self::office( $order );
		[ $name, $surname ] = self::names( $order );
		$phone = self::phone( $order->get_billing_phone() ?: $order->get_shipping_phone() );
		$problems = array_filter(
			array(
				$target ? '' : ( $courier ? __( 'в адресе не найдены город, улица и дом', 'lovecosmetics-widgets' ) : __( 'не выбрано отделение выдачи', 'lovecosmetics-widgets' ) ),
				Settings::start_store() ? '' : __( 'не задано отделение приёмки в настройках', 'lovecosmetics-widgets' ),
				Settings::unn() ? '' : __( 'не задан УНН в настройках', 'lovecosmetics-widgets' ),
				'' !== $surname ? '' : __( 'нет фамилии получателя', 'lovecosmetics-widgets' ),
				strlen( $phone ) >= 12 ? '' : __( 'нет телефона получателя', 'lovecosmetics-widgets' ),
			)
		);
		if ( $problems ) {
			/* translators: %s list of problems */
			return new \WP_Error( 'lc_ep_payload', sprintf( __( 'Нельзя создать отправление: %s.', 'lovecosmetics-widgets' ), implode( ', ', $problems ) ) );
		}
		$data = array(
			'delivery_type'         => $courier ? self::TO_DOOR : self::TO_OFFICE,
			'weight'                => self::weight( $order ),
			'is_auto_delivery'      => false,
			'store_id_start'        => Settings::start_store(),
			'receiver_phone_number' => $phone,
			'receiver_email'        => $order->get_billing_email(),
			'receiver_name'         => $name,
			'receiver_surname'      => $surname,
			/* translators: %s order number */
			'info_sender'           => sprintf( __( 'Заказ №%s', 'lovecosmetics-widgets' ), $order->get_order_number() ),
			'external_id'           => (string) $order->get_order_number(),
			'contractor_unn'        => Settings::unn(),
		) + $target;
		if ( in_array( $order->get_payment_method(), Settings::cod_gateways(), true ) && ! $order->is_paid() ) {
			$data['payment_amount'] = round( (float) $order->get_total(), 2 );
		}
		if ( Settings::declared_value() ) {
			$data['declared_amount'] = round( (float) $order->get_total() - (float) $order->get_shipping_total(), 2 );
		}
		return array_filter( $data, static fn( $v ) => '' !== $v && null !== $v );
	}

	private static function office( \WC_Order $order ): ?array {
		$store = Store_Choice::order_store_id( $order );
		return $store ? array( 'store_id_finish' => $store ) : null;
	}

	/** Digits in the API's format 375XXXXXXXXX: from «+375 29 …», «8 029 …», «29 …». */
	public static function phone( string $phone ): string {
		$digits = (string) preg_replace( '/\D/', '', $phone );
		if ( 11 === strlen( $digits ) && str_starts_with( $digits, '80' ) ) {
			return '375' . substr( $digits, 2 );
		}
		return 9 === strlen( $digits ) ? '375' . $digits : $digits;
	}

	/** Parcel weight, kg, at least 0.01. */
	public static function weight( \WC_Order $order ): float {
		$kg = 0.0;
		foreach ( $order->get_items() as $item ) {
			$product = $item instanceof \WC_Order_Item_Product ? $item->get_product() : null;
			if ( $product && ! $product->is_virtual() && (float) $product->get_weight() > 0 ) {
				$kg += (float) wc_get_weight( (float) $product->get_weight(), 'kg' ) * (int) $item->get_quantity();
			}
		}
		return round( $kg > 0 ? $kg : Settings::default_weight(), 3 );
	}

	/** [name, surname]; a full name typed into one field is split at the first space. */
	private static function names( \WC_Order $order ): array {
		$first = trim( $order->get_billing_first_name() ?: $order->get_shipping_first_name() );
		$last  = trim( $order->get_billing_last_name() ?: $order->get_shipping_last_name() );
		if ( '' === $last && str_contains( $first, ' ' ) ) {
			[ $first, $last ] = array_map( 'trim', explode( ' ', $first, 2 ) );
		}
		return array( $first, $last );
	}
}
