<?php
/**
 * Sale numbers of order items, in the same shape as Cart\Line_Price gives for cart lines and by
 * the same rule (Components\Sale): what the item cost in the order (line subtotal: after sale
 * prices, before coupons) against its regular price at the time of the order.
 */

namespace LoveCosmetics\Widgets\Emails;

use LoveCosmetics\Widgets\Components\Sale;

defined( 'ABSPATH' ) || exit;

final class Order_Lines {

	/**
	 * @return array{qty:int, unit:float, unit_regular:float, line:float, line_regular:float, save:float, percent:int, on_sale:bool}
	 */
	public static function for_item( \WC_Order $order, \WC_Order_Item_Product $item ): array {
		$qty          = max( 1, (int) $item->get_quantity() );
		$line         = (float) $order->get_line_subtotal( $item, self::with_tax(), false );
		$unit         = $line / $qty;
		$unit_regular = Regular_Price::unit( $item );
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

	/**
	 * Whole order: items at regular prices and the sale discount in them.
	 *
	 * @return array{regular:float, save:float}
	 */
	public static function totals( \WC_Order $order ): array {
		$regular = 0.0;
		$save    = 0.0;
		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}
			$line     = self::for_item( $order, $item );
			$regular += $line['line_regular'];
			$save    += $line['save'];
		}
		return array( 'regular' => $regular, 'save' => $save );
	}

	/** Amounts as the shop shows them in the cart (with or without tax). */
	public static function with_tax(): bool {
		return 'incl' === get_option( 'woocommerce_tax_display_cart' );
	}
}
