<?php
/**
 * Gift certificates and cards: the form handler and the gift note in the cart and orders.
 */

namespace LoveCosmetics\Widgets\Gift_Cards;

defined( 'ABSPATH' ) || exit;

final class Gift_Cards {

	public static function register_hooks(): void {
		Purchase::register_hooks();
		Cart_Item::register_hooks();
	}
}
