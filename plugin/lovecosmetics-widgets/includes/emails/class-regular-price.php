<?php
/**
 * Regular price of an ordered item as it was when the order was placed. The cart knows it
 * (Cart\Line_Price), an order item does not: at checkout it is kept in hidden item meta, so an
 * email sent weeks later (completed, refunded) shows the same «было / стало» as the checkout did.
 * Orders made elsewhere (admin, older orders) fall back to the product's current regular price.
 */

namespace LoveCosmetics\Widgets\Emails;

use LoveCosmetics\Widgets\Cart\Line_Price;

defined( 'ABSPATH' ) || exit;

final class Regular_Price {

	/** Hidden (underscore) item meta: not shown in the admin, the account or emails. */
	public const META = '_lc_unit_regular';

	public static function register_hooks(): void {
		add_action( 'woocommerce_checkout_create_order_line_item', array( self::class, 'remember' ), 10, 3 );
	}

	/** @param \WC_Order_Item_Product $item */
	public static function remember( $item, $cart_item_key, $values ): void {
		if ( ! $item instanceof \WC_Order_Item_Product || ! is_array( $values ) ) {
			return;
		}
		$price = Line_Price::for_item( $values );
		if ( $price['on_sale'] ) {
			$item->add_meta_data( self::META, wc_format_decimal( $price['unit_regular'] ), true );
		}
	}

	/** Regular price of one piece, as displayed to the buyer; 0 when unknown. */
	public static function unit( \WC_Order_Item_Product $item ): float {
		$saved = $item->get_meta( self::META );
		if ( '' !== $saved && null !== $saved ) {
			return (float) $saved;
		}
		$product = $item->get_product();
		$regular = $product instanceof \WC_Product ? (float) $product->get_regular_price() : 0.0;
		return $regular > 0 ? (float) wc_get_price_to_display( $product, array( 'price' => $regular, 'qty' => 1 ) ) : 0.0;
	}
}
