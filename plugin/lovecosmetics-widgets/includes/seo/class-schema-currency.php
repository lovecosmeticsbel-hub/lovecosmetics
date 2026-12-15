<?php
/**
 * schema.org markup printed by WooCommerce (product offers, price specifications, orders in e-mails)
 * gets the current ISO currency code (see Components\Currency_Code): search engines do not know BYR.
 */

namespace LoveCosmetics\Widgets\Seo;

use LoveCosmetics\Widgets\Components\Currency_Code;

defined( 'ABSPATH' ) || exit;

final class Schema_Currency {

	private const KEY = 'priceCurrency';

	public static function register_hooks(): void {
		add_filter( 'woocommerce_structured_data_product', array( self::class, 'fix' ) );
		add_filter( 'woocommerce_structured_data_order', array( self::class, 'fix' ) );
	}

	/** Replaces every priceCurrency in the markup, at any depth (offers, priceSpecification). */
	public static function fix( $markup ) {
		if ( ! is_array( $markup ) ) {
			return $markup;
		}
		foreach ( $markup as $key => $value ) {
			if ( self::KEY === $key && is_string( $value ) ) {
				$markup[ $key ] = Currency_Code::iso( $value );
			} elseif ( is_array( $value ) ) {
				$markup[ $key ] = self::fix( $value );
			}
		}
		return $markup;
	}
}
