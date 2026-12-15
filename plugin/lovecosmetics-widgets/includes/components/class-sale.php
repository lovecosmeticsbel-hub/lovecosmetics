<?php
/**
 * One rule for sale numbers everywhere (product card, mini cart, cart, checkout): the percent off
 * and whether a price counts as a sale at the shop's price precision.
 */

namespace LoveCosmetics\Widgets\Components;

defined( 'ABSPATH' ) || exit;

final class Sale {

	public static function is_sale( float $regular, float $current ): bool {
		return $regular > 0 && round( $regular - $current, wc_get_price_decimals() ) > 0;
	}

	/** Whole percent off; the same for 1 or 10 pieces (unit prices are compared). */
	public static function percent( float $regular, float $current ): int {
		return self::is_sale( $regular, $current ) ? (int) round( ( 1 - $current / $regular ) * 100 ) : 0;
	}
}
