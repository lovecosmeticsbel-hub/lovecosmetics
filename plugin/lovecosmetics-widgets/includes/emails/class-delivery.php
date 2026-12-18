<?php
/**
 * Delivery of an order for the emails: the chosen method, its cost, the term note of the
 * «LC: доставка по сумме заказа» method, and where it goes — the shipping address, the pickup
 * point for pickup methods, or the picked Европочта office.
 */

namespace LoveCosmetics\Widgets\Emails;

use LoveCosmetics\Widgets\Evropochta\Store_Choice;

defined( 'ABSPATH' ) || exit;

final class Delivery {

	public const PICKUP   = 'pickup';
	public const DELIVERY = 'delivery';

	/** Shipping method id => kind; any other method delivers to the address. */
	private const KINDS = array(
		'local_pickup'    => self::PICKUP,
		'pickup_location' => self::PICKUP,
	);

	/** Item meta with the pickup point (WooCommerce's «Самовывоз» of the block checkout). */
	private const PICKUP_META = array( 'pickup_location', 'pickup_address', 'pickup_details' );

	/**
	 * @return array{kind:string, name:string, cost:float, note:string, place:string}|null null — the order ships nothing.
	 */
	public static function of( \WC_Order $order ): ?array {
		$items = $order->get_items( 'shipping' );
		if ( ! $items ) {
			return null;
		}
		$names = array();
		$cost  = 0.0;
		$kind  = self::DELIVERY;
		$note  = '';
		$place = array();
		foreach ( $items as $item ) {
			$names[] = $item->get_name();
			$cost   += (float) $item->get_total() + (float) $item->get_total_tax();
			$kind    = self::KINDS[ $item->get_method_id() ] ?? $kind;
			$note    = '' !== $note ? $note : (string) $item->get_meta( 'lc_note' );
			foreach ( self::PICKUP_META as $key ) {
				$place[] = trim( wp_strip_all_tags( (string) $item->get_meta( $key ) ) );
			}
		}
		return array(
			'kind'  => $kind,
			'name'  => implode( ', ', array_unique( $names ) ),
			'cost'  => $cost,
			'note'  => $note,
			'place' => self::PICKUP === $kind ? implode( ', ', array_unique( array_filter( $place ) ) ) : ( Store_Choice::order_office( $order ) ?: self::address( $order ) ),
		);
	}

	/** One-line shipping address without the name (billing address when the order has no separate one). */
	private static function address( \WC_Order $order ): string {
		$fields = $order->get_address( 'shipping' );
		if ( '' === trim( (string) ( $fields['address_1'] ?? '' ) . ( $fields['city'] ?? '' ) ) ) {
			$fields = $order->get_address( 'billing' );
		}
		$fields = array_diff_key( $fields, array_flip( array( 'first_name', 'last_name', 'phone', 'email' ) ) );
		return trim( wp_strip_all_tags( WC()->countries->get_formatted_address( $fields, ', ' ) ), ', ' );
	}
}
