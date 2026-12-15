<?php
/**
 * Events the current page itself stands for, built on the server from WooCommerce data:
 * view_item (product page), view_cart (cart), begin_checkout (checkout), purchase (order received),
 * search (WordPress search or the LC catalog's ?q=). Plus the cart events waiting in the queue
 * (on pages the visitor opens, see is_navigation).
 *
 * purchase is sent once per order: the order is marked when the event goes out, so reloading or
 * revisiting the thank-you page does not count it again.
 */

namespace LoveCosmetics\Widgets\Analytics;

defined( 'ABSPATH' ) || exit;

final class Page_Events {

	public const PURCHASE_META = '_lcw_ga4_purchase_sent';

	/** Statuses of an order the customer actually placed (payment comes after the manager's call). */
	private const PLACED_STATUSES = array( 'pending', 'on-hold', 'processing', 'completed' );

	private static ?array $search = null;

	/** Set by the LC catalog when it shows results for a query. */
	public static function catalog_searched( string $term, int $found = 0 ): void {
		if ( '' !== trim( $term ) && null === self::$search ) {
			self::$search = array( 'search_term' => $term );
		}
	}

	/** @return array[] Events (see Event_Queue::event) for this page. */
	public static function current(): array {
		$events = array();
		foreach ( array( self::view_item(), self::view_cart(), self::begin_checkout(), self::purchase(), self::search() ) as $event ) {
			if ( $event ) {
				$events[] = $event;
			}
		}
		return array_merge( self::is_navigation() ? Event_Queue::take() : array(), $events );
	}

	/**
	 * The page is opened by the visitor, not fetched by a script (the LC cart reloads its block with
	 * fetch and keeps only that block): only then may it take the cart events, otherwise they would be
	 * lost in discarded HTML. Browsers without Sec-Fetch-Mode count as navigation.
	 */
	public static function is_navigation(): bool {
		$mode = isset( $_SERVER['HTTP_SEC_FETCH_MODE'] ) ? sanitize_key( wp_unslash( $_SERVER['HTTP_SEC_FETCH_MODE'] ) ) : '';
		return '' === $mode || 'navigate' === $mode;
	}

	/** The product of a product page, for events the browser builds itself (add_to_wishlist). */
	public static function product(): ?array {
		$product = is_singular( 'product' ) ? wc_get_product( get_queried_object_id() ) : null;
		return $product instanceof \WC_Product ? array( 'id' => $product->get_id(), 'item' => Item_Data::from_product( $product ) ) : null;
	}

	private static function view_item(): ?array {
		$product = self::product();
		if ( ! $product ) {
			return null;
		}
		return Event_Queue::event( 'view_item', self::items_payload( array( $product['item'] ) ) );
	}

	private static function view_cart(): ?array {
		$payload = is_cart() ? Item_Data::cart_payload() : null;
		return $payload ? Event_Queue::event( 'view_cart', $payload ) : null;
	}

	private static function begin_checkout(): ?array {
		$payload = is_checkout() && ! is_wc_endpoint_url() ? Item_Data::cart_payload() : null;
		return $payload ? Event_Queue::event( 'begin_checkout', $payload ) : null;
	}

	private static function purchase(): ?array {
		$order = self::received_order();
		if ( ! $order || $order->get_meta( self::PURCHASE_META ) || ! in_array( $order->get_status(), self::PLACED_STATUSES, true ) ) {
			return null;
		}
		$order->update_meta_data( self::PURCHASE_META, gmdate( 'c' ) );
		$order->save_meta_data();
		return Event_Queue::event( 'purchase', Item_Data::order_payload( $order ) );
	}

	private static function search(): ?array {
		$term = is_search() ? trim( (string) get_search_query( false ) ) : '';
		if ( '' !== $term ) {
			return Event_Queue::event( 'search', array( 'search_term' => $term ) );
		}
		return self::$search ? Event_Queue::event( 'search', self::$search ) : null;
	}

	/** The order on the order-received page, only with its key (as WooCommerce itself checks). */
	private static function received_order(): ?\WC_Order {
		if ( ! is_order_received_page() ) {
			return null;
		}
		global $wp;
		$order = wc_get_order( absint( $wp->query_vars['order-received'] ?? 0 ) );
		$key   = sanitize_text_field( wp_unslash( $_GET['key'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- the order key is the check.
		return $order instanceof \WC_Order && '' !== $key && hash_equals( $order->get_order_key(), $key ) ? $order : null;
	}

	private static function items_payload( array $items ): array {
		return array(
			'currency' => Item_Data::currency(),
			'value'    => Item_Data::value( $items ),
			'items'    => $items,
		);
	}
}
