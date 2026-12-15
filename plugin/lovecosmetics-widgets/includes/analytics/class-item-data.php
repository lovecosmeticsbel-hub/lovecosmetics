<?php
/**
 * GA4 e-commerce data from WooCommerce: items (product, cart line, order line) and the
 * cart / order totals. One mapping for every event, so item_id, names and categories match
 * across view_item_list → purchase.
 *
 * item_id — SKU of the product (the parent of a variation), or its id when there is no SKU;
 * item_variant — the variation's attributes ("50 мл"). price — the unit price the buyer sees
 * (sale price included, before coupons); discount — how much it is below the regular price.
 */

namespace LoveCosmetics\Widgets\Analytics;

use LoveCosmetics\Widgets\Components\Currency_Code;
use LoveCosmetics\Widgets\Components\Term_Query;

defined( 'ABSPATH' ) || exit;

final class Item_Data {

	private const MAX_CATEGORIES = 5;

	public static function currency( string $code = '' ): string {
		return Currency_Code::iso( $code );
	}

	public static function from_product( \WC_Product $product, int $quantity = 1 ): array {
		$parent  = self::parent( $product );
		$price   = self::display_price( $product );
		$regular = self::display_regular_price( $product );
		$item    = array(
			'item_id'   => self::item_id( $parent ),
			'item_name' => $parent->get_name(),
		);
		$brand = self::brand( $parent->get_id() );
		if ( '' !== $brand ) {
			$item['item_brand'] = $brand;
		}
		$item += self::categories( $parent->get_id() );
		if ( $product instanceof \WC_Product_Variation ) {
			$variant = wc_get_formatted_variation( $product, true, false, false );
			if ( '' !== $variant ) {
				$item['item_variant'] = wp_strip_all_tags( $variant );
			}
		}
		$item['price'] = $price;
		if ( $regular > $price ) {
			$item['discount'] = self::money( $regular - $price );
		}
		$item['quantity'] = max( 1, $quantity );
		return $item;
	}

	/** @param array $cart_item A line of WC()->cart->get_cart(). */
	public static function from_cart_item( array $cart_item, ?int $quantity = null ): ?array {
		$product = $cart_item['data'] ?? null;
		if ( ! $product instanceof \WC_Product ) {
			return null;
		}
		return self::from_product( $product, $quantity ?? (int) ( $cart_item['quantity'] ?? 1 ) );
	}

	public static function from_order_item( \WC_Order_Item_Product $line, \WC_Order $order ): array {
		$product  = $line->get_product();
		$quantity = max( 1, (int) $line->get_quantity() );
		$item     = $product instanceof \WC_Product
			? self::from_product( $product, $quantity )
			: array(
				'item_id'   => (string) $line->get_product_id(),
				'item_name' => $line->get_name(),
				'quantity'  => $quantity,
			);
		// What was actually charged per unit before coupons (the price may have changed since).
		$item['price'] = self::money( (float) $order->get_item_subtotal( $line, self::prices_include_tax(), false ) );
		unset( $item['discount'] );
		$regular = $product instanceof \WC_Product ? self::display_regular_price( $product ) : 0.0;
		if ( $regular > $item['price'] ) {
			$item['discount'] = self::money( $regular - $item['price'] );
		}
		return $item;
	}

	/** begin_checkout / view_cart parameters of the current cart; null for an empty cart. */
	public static function cart_payload(): ?array {
		$cart = function_exists( 'WC' ) ? WC()->cart : null;
		if ( ! $cart || $cart->is_empty() ) {
			return null;
		}
		$items = array();
		foreach ( $cart->get_cart() as $line ) {
			$item = self::from_cart_item( $line );
			if ( $item ) {
				$items[] = $item;
			}
		}
		$value   = (float) $cart->get_cart_contents_total() + ( self::prices_include_tax() ? (float) $cart->get_cart_contents_tax() : 0.0 );
		$payload = array(
			'currency' => self::currency(),
			'value'    => self::money( $value ),
			'items'    => $items,
		);
		$coupons = $cart->get_applied_coupons();
		if ( $coupons ) {
			$payload['coupon'] = implode( ',', $coupons );
		}
		return $payload;
	}

	/** purchase parameters of an order. */
	public static function order_payload( \WC_Order $order ): array {
		$items = array();
		foreach ( $order->get_items() as $line ) {
			if ( $line instanceof \WC_Order_Item_Product ) {
				$items[] = self::from_order_item( $line, $order );
			}
		}
		$payload = array(
			'transaction_id' => (string) $order->get_order_number(),
			'currency'       => self::currency( $order->get_currency() ),
			'value'          => self::money( (float) $order->get_total() ),
			'tax'            => self::money( (float) $order->get_total_tax() ),
			'shipping'       => self::money( (float) $order->get_shipping_total() + ( self::prices_include_tax() ? (float) $order->get_shipping_tax() : 0.0 ) ),
			'items'          => $items,
		);
		$coupons = $order->get_coupon_codes();
		if ( $coupons ) {
			$payload['coupon'] = implode( ',', $coupons );
		}
		return $payload;
	}

	/** Sum of price × quantity of the items: the value of an add / remove / list event. */
	public static function value( array $items ): float {
		$sum = 0.0;
		foreach ( $items as $item ) {
			$sum += (float) ( $item['price'] ?? 0 ) * (int) ( $item['quantity'] ?? 1 );
		}
		return self::money( $sum );
	}

	public static function money( float $amount ): float {
		return round( $amount, wc_get_price_decimals() );
	}

	private static function parent( \WC_Product $product ): \WC_Product {
		if ( $product instanceof \WC_Product_Variation ) {
			$parent = wc_get_product( $product->get_parent_id() );
			if ( $parent instanceof \WC_Product ) {
				return $parent;
			}
		}
		return $product;
	}

	private static function item_id( \WC_Product $product ): string {
		$sku = (string) $product->get_sku();
		return '' !== $sku ? $sku : (string) $product->get_id();
	}

	private static function display_price( \WC_Product $product ): float {
		if ( $product instanceof \WC_Product_Variable ) {
			return self::money( (float) $product->get_variation_price( 'min', true ) );
		}
		return self::money( (float) wc_get_price_to_display( $product ) );
	}

	private static function display_regular_price( \WC_Product $product ): float {
		if ( $product instanceof \WC_Product_Variable ) {
			return self::money( (float) $product->get_variation_regular_price( 'min', true ) );
		}
		$regular = $product->get_regular_price();
		return '' === $regular ? 0.0 : self::money( (float) wc_get_price_to_display( $product, array( 'price' => $regular ) ) );
	}

	private static function brand( int $product_id ): string {
		$terms = get_the_terms( $product_id, 'product_brand' );
		return $terms && ! is_wp_error( $terms ) ? $terms[0]->name : '';
	}

	/** item_category … item_category5: the path to the product's most specific category ("Uncategorized" is not one). */
	private static function categories( int $product_id ): array {
		$terms       = get_the_terms( $product_id, 'product_cat' );
		$placeholder = Term_Query::placeholder_category();
		$terms       = $terms && ! is_wp_error( $terms ) ? array_values( array_filter( $terms, static fn( \WP_Term $t ): bool => $t->term_id !== $placeholder ) ) : array();
		if ( ! $terms ) {
			return array();
		}
		$depth = static fn( \WP_Term $t ): int => count( get_ancestors( $t->term_id, 'product_cat', 'taxonomy' ) );
		usort( $terms, static fn( $a, $b ) => $depth( $b ) <=> $depth( $a ) );
		$path  = array_reverse( array_merge( array( $terms[0]->term_id ), get_ancestors( $terms[0]->term_id, 'product_cat', 'taxonomy' ) ) );
		$out   = array();
		foreach ( array_slice( $path, 0, self::MAX_CATEGORIES ) as $i => $term_id ) {
			$term = get_term( $term_id, 'product_cat' );
			if ( $term instanceof \WP_Term ) {
				$out[ 0 === $i ? 'item_category' : 'item_category' . ( $i + 1 ) ] = $term->name;
			}
		}
		return $out;
	}

	private static function prices_include_tax(): bool {
		return 'incl' === get_option( 'woocommerce_tax_display_cart' );
	}
}
