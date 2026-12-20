<?php
/**
 * The checkout email is optional (the shop confirms orders by phone). Without it the buyer gets no
 * letters about the order. Account forms keep their own rules. It stays required when the cart has an
 * electronic certificate without the recipient's email: there is nowhere else to send it.
 */

namespace LoveCosmetics\Widgets\Checkout;

use LoveCosmetics\Widgets\Gift_Cards\Cart_Item;

defined( 'ABSPATH' ) || exit;

final class Email_Field {

	private const KEY = 'billing_email';

	public static function register_hooks(): void {
		add_filter( 'woocommerce_checkout_fields', array( self::class, 'make_optional' ), 20 );
	}

	public static function make_optional( array $fields ): array {
		if ( isset( $fields['billing'][ self::KEY ] ) ) {
			$fields['billing'][ self::KEY ]['required'] = Cart_Item::recipient_missing();
		}
		return $fields;
	}
}
