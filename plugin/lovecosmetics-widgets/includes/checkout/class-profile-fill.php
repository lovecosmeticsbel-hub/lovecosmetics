<?php
/**
 * Checkout and the buyer's profile: the profile fills the checkout (WooCommerce does that),
 * but what the buyer changes in an order stays in the order. WooCommerce would copy every
 * checkout field into the profile; instead only empty profile fields are filled (the first
 * order of a new account), filled ones are never overwritten.
 */

namespace LoveCosmetics\Widgets\Checkout;

defined( 'ABSPATH' ) || exit;

final class Profile_Fill {

	public static function register_hooks(): void {
		add_filter( 'woocommerce_checkout_update_customer_data', '__return_false' );
		add_action( 'woocommerce_checkout_update_user_meta', array( self::class, 'fill_empty' ), 10, 2 );
	}

	/** @param array $data Posted checkout fields. */
	public static function fill_empty( $customer_id, $data ): void {
		if ( (int) $customer_id <= 0 || ! is_array( $data ) ) {
			return;
		}
		$customer = new \WC_Customer( (int) $customer_id );
		$changed  = false;
		foreach ( self::profile_values( $data ) as $key => $value ) {
			$getter = "get_{$key}";
			$setter = "set_{$key}";
			if ( '' === $value || ! is_callable( array( $customer, $setter ) ) || '' !== (string) $customer->$getter( 'edit' ) ) {
				continue;
			}
			$customer->$setter( $value );
			$changed = true;
		}
		if ( $changed ) {
			$customer->save();
		}
	}

	/** Checkout fields with a customer setter, plus the account name from the billing name. */
	private static function profile_values( array $data ): array {
		$values = array(
			'first_name' => (string) ( $data['billing_first_name'] ?? '' ),
			'last_name'  => (string) ( $data['billing_last_name'] ?? '' ),
		);
		foreach ( $data as $key => $value ) {
			if ( is_scalar( $value ) && preg_match( '/^(billing|shipping)_[a-z0-9_]+$/', (string) $key ) ) {
				$values[ $key ] = trim( (string) $value );
			}
		}
		return $values;
	}
}
