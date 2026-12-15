<?php
/**
 * Sale prices of cart lines: the regular price of the product (variation) in the cart against what
 * the line actually costs in WooCommerce's cart (line subtotal: after sale prices, before coupons).
 * Amounts follow the shop's tax display setting. Nothing here changes WooCommerce's totals.
 */

namespace LoveCosmetics\Widgets\Cart;

use LoveCosmetics\Widgets\Components\Sale;

defined( 'ABSPATH' ) || exit;

final class Line_Price {

	/**
	 * @return array{qty:int, unit:float, unit_regular:float, line:float, line_regular:float, save:float, percent:int, on_sale:bool}
	 */
	public static function for_item( array $item ): array {
		$product = $item['data'] ?? null;
		$qty     = max( 1, (int) ( $item['quantity'] ?? 1 ) );
		$line    = self::line_amount( $item, $product, $qty );
		$unit         = $line / $qty;
		$regular      = $product instanceof \WC_Product ? (float) $product->get_regular_price() : 0.0;
		$unit_regular = $regular > 0 ? (float) wc_get_price_to_display( $product, array( 'price' => $regular, 'qty' => 1 ) ) : 0.0;
		$on_sale      = Sale::is_sale( $unit_regular, $unit );
		$line_regular = $on_sale ? $unit_regular * $qty : $line;
		return array(
			'qty'          => $qty,
			'unit'         => $unit,
			'unit_regular' => $on_sale ? $unit_regular : $unit,
			'line'         => $line,
			'line_regular' => $line_regular,
			'save'         => $on_sale ? $line_regular - $line : 0.0,
			'percent'      => Sale::percent( $unit_regular, $unit ),
			'on_sale'      => $on_sale,
		);
	}

	/** WooCommerce's line subtotal; before the cart is totalled, the product's own price × quantity. */
	private static function line_amount( array $item, $product, int $qty ): float {
		if ( ! isset( $item['line_subtotal'] ) ) {
			return $product instanceof \WC_Product ? (float) wc_get_price_to_display( $product, array( 'qty' => $qty ) ) : 0.0;
		}
		$line = (float) $item['line_subtotal'];
		if ( WC()->cart && WC()->cart->display_prices_including_tax() ) {
			$line += (float) ( $item['line_subtotal_tax'] ?? 0 );
		}
		return $line;
	}

	/**
	 * Whole cart: sum of the lines at regular prices and the sale discount in it.
	 *
	 * @return array{regular:float, save:float}
	 */
	public static function cart(): array {
		$regular = 0.0;
		$save    = 0.0;
		foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $item ) {
			$line     = self::for_item( $item );
			$regular += $line['line_regular'];
			$save    += $line['save'];
		}
		return array( 'regular' => $regular, 'save' => $save );
	}
}
