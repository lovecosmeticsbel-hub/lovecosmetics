<?php
/**
 * Cart events (add_to_cart, remove_from_cart) taken from WooCommerce's cart itself, not from buttons:
 * every way to change the cart — AJAX buttons on cards, the product form, "buy in one click",
 * the LC cart's quantity and remove, the mini cart, "undo" — ends in these hooks, with the real
 * product, variation, price and quantity. Events wait in the customer's WooCommerce session and
 * reach the browser with the next page (Page_Events) or the next cart fragments refresh (Tag).
 * Each event has an id, so the browser sends it once even if a cached fragment brings it back.
 */

namespace LoveCosmetics\Widgets\Analytics;

defined( 'ABSPATH' ) || exit;

final class Event_Queue {

	private const SESSION_KEY = 'lcw_ga_queue';
	private const MAX         = 30;

	/** Inside WC_Cart::add_to_cart: its quantity bump for an existing line is reported as the add itself. */
	private static bool $adding = false;

	public static function register_hooks(): void {
		add_filter( 'woocommerce_add_cart_item_data', array( self::class, 'adding_starts' ), PHP_INT_MAX );
		add_action( 'woocommerce_add_to_cart', array( self::class, 'on_add' ), 10, 6 );
		add_action( 'woocommerce_after_cart_item_quantity_update', array( self::class, 'on_quantity' ), 10, 4 );
		add_action( 'woocommerce_remove_cart_item', array( self::class, 'on_remove' ), 10, 2 );
		add_action( 'woocommerce_cart_item_restored', array( self::class, 'on_restore' ), 10, 2 );
	}

	/** @param mixed $data */
	public static function adding_starts( $data ) {
		self::$adding = true;
		return $data;
	}

	/** @param mixed ...$unused product id, variation id, variation, item data. */
	public static function on_add( string $key, $product_id, $quantity, ...$unused ): void {
		self::$adding = false;
		self::push_line( 'add_to_cart', $key, (int) $quantity );
	}

	/** @param \WC_Cart $cart */
	public static function on_quantity( string $key, $quantity, $old_quantity, $cart = null ): void {
		if ( self::$adding ) {
			return;
		}
		$delta = (int) $quantity - (int) $old_quantity;
		if ( 0 !== $delta ) {
			self::push_line( $delta > 0 ? 'add_to_cart' : 'remove_from_cart', $key, abs( $delta ), $cart );
		}
	}

	public static function on_remove( string $key, $cart ): void {
		$line = $cart instanceof \WC_Cart ? ( $cart->cart_contents[ $key ] ?? null ) : null;
		if ( is_array( $line ) ) {
			self::push_item( 'remove_from_cart', Item_Data::from_cart_item( $line ) );
		}
	}

	public static function on_restore( string $key, $cart ): void {
		self::push_line( 'add_to_cart', $key, null, $cart );
	}

	/** Takes the waiting events out of the session. */
	public static function take(): array {
		$session = self::session();
		if ( ! $session ) {
			return array();
		}
		$events = (array) $session->get( self::SESSION_KEY, array() );
		if ( $events ) {
			$session->set( self::SESSION_KEY, array() );
		}
		return array_values( $events );
	}

	public static function push( string $name, array $params ): void {
		$session = self::session();
		if ( ! $session || ! Tracker::is_active() ) {
			return;
		}
		$events   = (array) $session->get( self::SESSION_KEY, array() );
		$events[] = self::event( $name, $params );
		$session->set( self::SESSION_KEY, array_slice( $events, -self::MAX ) );
	}

	/** An event as the browser script expects it. */
	public static function event( string $name, array $params ): array {
		return array(
			'id'     => substr( str_replace( '-', '', wp_generate_uuid4() ), 0, 16 ),
			'name'   => $name,
			'params' => $params,
		);
	}

	private static function push_line( string $name, string $key, ?int $quantity, $cart = null ): void {
		$cart = $cart instanceof \WC_Cart ? $cart : ( function_exists( 'WC' ) ? WC()->cart : null );
		$line = $cart ? $cart->get_cart_item( $key ) : array();
		if ( $line ) {
			self::push_item( $name, Item_Data::from_cart_item( $line, $quantity ) );
		}
	}

	private static function push_item( string $name, ?array $item ): void {
		if ( ! $item ) {
			return;
		}
		self::push(
			$name,
			array(
				'currency' => Item_Data::currency(),
				'value'    => Item_Data::value( array( $item ) ),
				'items'    => array( $item ),
			)
		);
	}

	private static function session(): ?\WC_Session {
		return function_exists( 'WC' ) && WC()->session instanceof \WC_Session ? WC()->session : null;
	}
}
