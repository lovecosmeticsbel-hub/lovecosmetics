<?php
/**
 * The checkout email is optional (the shop confirms orders by phone). Without it the buyer gets no
 * letters about the order. Account forms keep their own rules. An electronic certificate asks for
 * the recipient's email on its own page.
 */

namespace LoveCosmetics\Widgets\Checkout;

defined( 'ABSPATH' ) || exit;

final class Email_Field {

	private const KEY = 'billing_email';

	public static function register_hooks(): void {
		add_filter( 'woocommerce_checkout_fields', array( self::class, 'make_optional' ), 20 );
	}

	public static function make_optional( array $fields ): array {
		if ( isset( $fields['billing'][ self::KEY ] ) ) {
			$fields['billing'][ self::KEY ]['required'] = false;
		}
		return $fields;
	}
}
