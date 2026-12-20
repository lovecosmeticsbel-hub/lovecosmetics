<?php
/**
 * Address fields the order does not need: nothing to ship (electronic certificates only), pickup and «Европочта» to an office — no address at all;
 * a delivery within one city («Город доставки») — street and house only, the city is put into the order;
 * deliveries with «Спрашивать индекс» off — no postcode. Such fields are hidden by the checkout
 * styles (data-lc-skip on the delivery radio), not checked when the order is placed, and a value
 * prefilled from the profile does not get into the order. The country stays: WooCommerce needs it.
 */

namespace LoveCosmetics\Widgets\Checkout;

use LoveCosmetics\Widgets\Evropochta\Method as Office_Method;
use LoveCosmetics\Widgets\Shipping\Tiered_Method;

defined( 'ABSPATH' ) || exit;

final class Address_Fields {

	public const SKIP_ADDRESS  = 'address';
	public const SKIP_CITY     = 'city';
	public const SKIP_POSTCODE = 'postcode';

	/** What is skipped => address parts. */
	private const PARTS = array(
		self::SKIP_ADDRESS  => array( 'address_1', 'address_2', 'city', 'state', 'postcode' ),
		self::SKIP_CITY     => array( 'city', 'state', 'postcode' ),
		self::SKIP_POSTCODE => array( 'postcode' ),
	);

	/** Deliveries without the buyer's address. */
	private const TO_POINT = array( 'local_pickup', 'pickup_location', Office_Method::ID );

	public static function register_hooks(): void {
		add_filter( 'woocommerce_checkout_fields', array( self::class, 'relax' ), 20 );
		add_action( 'woocommerce_checkout_create_order', array( self::class, 'apply' ) );
	}

	/** Only virtual goods in the cart: the checkout shows no address and no delivery. */
	public static function nothing_to_ship(): bool {
		return WC()->cart && ! WC()->cart->is_empty() && ! WC()->cart->needs_shipping();
	}

	/** SKIP_* of a delivery; '' = the whole address is needed. */
	public static function skipped( string $method_id, int $instance_id ): string {
		if ( in_array( $method_id, self::TO_POINT, true ) ) {
			return self::SKIP_ADDRESS;
		}
		$method = self::tiered( $method_id, $instance_id );
		if ( ! $method ) {
			return '';
		}
		return '' !== $method->city() ? self::SKIP_CITY : ( $method->asks_postcode() ? '' : self::SKIP_POSTCODE );
	}

	private static function tiered( string $method_id, int $instance_id ): ?Tiered_Method {
		$method = in_array( $method_id, Tiered_Method::ids(), true ) ? \WC_Shipping_Zones::get_shipping_method( $instance_id ) : null;
		return $method instanceof Tiered_Method ? $method : null;
	}

	/** Only in the order request: on the page the fields stay marked required for the other deliveries. */
	public static function relax( array $fields ): array {
		foreach ( array( 'billing', 'shipping' ) as $type ) {
			foreach ( self::unneeded( self::posted() ) as $part ) {
				if ( isset( $fields[ $type ][ "{$type}_{$part}" ] ) ) {
					$fields[ $type ][ "{$type}_{$part}" ]['required'] = false;
					$fields[ $type ][ "{$type}_{$part}" ]['validate'] = array();
				}
			}
		}
		return $fields;
	}

	/** The order keeps only what its delivery needs; a one-city delivery gets its city and the shop's country. */
	public static function apply( \WC_Order $order ): void {
		$deliveries = array_map( static fn( $item ) => array( (string) $item->get_method_id(), (int) $item->get_instance_id() ), array_values( $order->get_shipping_methods() ) );
		foreach ( self::unneeded( $deliveries ) as $part ) {
			$order->{"set_billing_{$part}"}( '' );
			$order->{"set_shipping_{$part}"}( '' );
		}
		$method = 1 === count( $deliveries ) ? self::tiered( ...$deliveries[0] ) : null;
		if ( $method && '' !== $method->city() ) {
			foreach ( array( 'billing', 'shipping' ) as $type ) {
				$order->{"set_{$type}_city"}( $method->city() );
				$order->{"set_{$type}_country"}( WC()->countries->get_base_country() );
			}
		}
	}

	/**
	 * Parts none of the deliveries of the order needs; the whole address when nothing is shipped.
	 *
	 * @param array<int, array{0:string, 1:int}> $deliveries Method id and instance id.
	 * @return string[]
	 */
	private static function unneeded( array $deliveries ): array {
		if ( self::nothing_to_ship() ) {
			return self::PARTS[ self::SKIP_ADDRESS ];
		}
		$parts = array_map( static fn( array $d ) => self::PARTS[ self::skipped( $d[0], $d[1] ) ] ?? array(), $deliveries );
		return $parts ? array_values( array_intersect( ...$parts ) ) : array();
	}

	/** Posted deliveries. The fields are built before WooCommerce puts them into the session. */
	private static function posted(): array {
		// phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce verifies the checkout nonce.
		$rates = array_filter( (array) wc_clean( wp_unslash( $_POST['shipping_method'] ?? array() ) ), 'is_string' );
		return array_map(
			static function ( string $rate ): array {
				$parts = explode( ':', $rate );
				return array( $parts[0], absint( $parts[1] ?? 0 ) );
			},
			array_values( $rates )
		);
	}
}
