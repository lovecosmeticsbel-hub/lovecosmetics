<?php
/**
 * The gift note on its way through the shop: listed under the certificate in the cart and checkout,
 * saved on the order line (the manager sees it in the order and in the "new order" e-mail).
 */

namespace LoveCosmetics\Widgets\Gift_Cards;

defined( 'ABSPATH' ) || exit;

final class Cart_Item {

	public const KEY = 'lc_gift';

	public static function register_hooks(): void {
		add_filter( 'woocommerce_get_item_data', array( self::class, 'show' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( self::class, 'save' ), 10, 3 );
	}

	/**
	 * @param array $rows Rows WooCommerce shows under the item.
	 * @param array $item Cart item.
	 */
	public static function show( $rows, $item ): array {
		foreach ( self::note( (array) $item )->labelled() as $label => $value ) {
			$rows[] = array( 'key' => $label, 'value' => esc_html( $value ) );
		}
		return (array) $rows;
	}

	/**
	 * @param \WC_Order_Item_Product $line
	 * @param string                 $key  Cart item key.
	 * @param array                  $item Cart item.
	 */
	public static function save( $line, $key, $item ): void {
		foreach ( self::note( (array) $item )->labelled() as $label => $value ) {
			$line->add_meta_data( $label, $value, true );
		}
	}

	private static function note( array $item ): Gift_Note {
		return Gift_Note::from_array( (array) ( $item[ self::KEY ] ?? array() ) );
	}
}
