<?php
/**
 * The Европочта office the buyer picked: kept in the WooCommerce session across checkout refreshes,
 * required when «Европочта» is the chosen delivery (while the office list is available), and saved on
 * the order's shipping line — «Отделение» for the buyer and the manager, the office id for the API.
 */

namespace LoveCosmetics\Widgets\Evropochta;

defined( 'ABSPATH' ) || exit;

final class Store_Choice {

	public const FIELD    = 'lc_ep_store';
	public const META_ID  = '_lc_ep_store_id';
	private const SESSION = 'lc_ep_store';

	public static function register_hooks(): void {
		add_action( 'woocommerce_checkout_update_order_review', array( self::class, 'remember' ) );
		add_action( 'woocommerce_after_checkout_validation', array( self::class, 'validate' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_shipping_item', array( self::class, 'save' ), 10, 4 );
	}

	/** Office id picked in this session; 0 = none. */
	public static function current(): int {
		return function_exists( 'WC' ) && WC()->session ? absint( WC()->session->get( self::SESSION, 0 ) ) : 0;
	}

	/** Checkout refresh: the form's fields arrive as a query string. */
	public static function remember( $post_data ): void {
		parse_str( is_string( $post_data ) ? $post_data : '', $data );
		if ( isset( $data[ self::FIELD ] ) ) {
			self::set( absint( $data[ self::FIELD ] ) );
		}
	}

	public static function validate( array $data, \WP_Error $errors ): void {
		if ( ! self::delivery_chosen() ) {
			return;
		}
		$id = self::posted();
		self::set( $id );
		// No list (API down, never loaded): the order goes through, the manager agrees on the office.
		if ( Stores::all() && ! Stores::find( $id ) ) {
			$errors->add( self::FIELD, esc_html__( 'Выберите отделение Европочты, куда доставить заказ.', 'lovecosmetics-widgets' ), array( 'id' => self::FIELD ) );
		}
	}

	public static function save( $item, $package_key, $package, $order ): void {
		if ( ! $item instanceof \WC_Order_Item_Shipping || Method::ID !== $item->get_method_id() ) {
			return;
		}
		$store = Stores::find( self::posted() );
		if ( $store ) {
			$item->add_meta_data( self::META_ID, $store['id'], true );
			$item->add_meta_data( __( 'Отделение', 'lovecosmetics-widgets' ), Stores::label( $store ), true );
		}
	}

	/** Office id of an order with Европочта delivery; 0 = not picked or another delivery. */
	public static function order_store_id( \WC_Order $order ): int {
		foreach ( $order->get_shipping_methods() as $item ) {
			if ( Method::ID === $item->get_method_id() ) {
				return absint( $item->get_meta( self::META_ID ) );
			}
		}
		return 0;
	}

	/** Name of the picked office as saved on the order; '' = none. */
	public static function order_office( \WC_Order $order ): string {
		foreach ( $order->get_shipping_methods() as $item ) {
			if ( Method::ID === $item->get_method_id() ) {
				return (string) $item->get_meta( __( 'Отделение', 'lovecosmetics-widgets' ) );
			}
		}
		return '';
	}

	/** Any Европочта delivery: to an office or by courier. */
	public static function order_has_delivery( \WC_Order $order ): bool {
		return $order->has_shipping_method( Method::ID ) || self::order_by_courier( $order );
	}

	public static function order_by_courier( \WC_Order $order ): bool {
		return $order->has_shipping_method( Courier_Method::ID );
	}

	private static function delivery_chosen(): bool {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return false;
		}
		foreach ( (array) WC()->session->get( 'chosen_shipping_methods', array() ) as $rate_id ) {
			if ( str_starts_with( (string) $rate_id, Method::ID . ':' ) ) {
				return true;
			}
		}
		return false;
	}

	private static function posted(): int {
		// phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce verifies the checkout nonce.
		return isset( $_POST[ self::FIELD ] ) ? absint( wp_unslash( $_POST[ self::FIELD ] ) ) : self::current();
	}

	private static function set( int $id ): void {
		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( self::SESSION, $id );
		}
	}
}
