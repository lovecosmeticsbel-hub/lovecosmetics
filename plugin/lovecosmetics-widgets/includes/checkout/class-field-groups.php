<?php
/**
 * Splits WooCommerce's billing fields between the checkout steps: contacts (step 1) and the
 * delivery address (step 2). Every field is printed exactly once, in WooCommerce's order.
 */

namespace LoveCosmetics\Widgets\Checkout;

defined( 'ABSPATH' ) || exit;

final class Field_Groups {

	private const CONTACT = array( 'billing_first_name', 'billing_last_name', 'billing_phone', 'billing_email' );

	/** @return array{contact: array, address: array} */
	public static function split( array $fields ): array {
		$contact = array_intersect_key( $fields, array_flip( self::CONTACT ) );
		return array(
			'contact' => $contact,
			'address' => array_diff_key( $fields, $contact ),
		);
	}

	public static function render( array $fields, \WC_Checkout $checkout ): void {
		foreach ( $fields as $key => $field ) {
			woocommerce_form_field( $key, $field, $checkout->get_value( $key ) );
		}
	}
}
