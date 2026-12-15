<?php
/**
 * ISO 4217 code of a store currency for outside services (Google Analytics, schema.org markup).
 * WooCommerce still offers codes that are no longer in use: the Belarusian ruble BYR became BYN in 2016.
 * Prices are not converted: only the code is (1 BYN of today is what the store calls 1 BYR).
 */

namespace LoveCosmetics\Widgets\Components;

defined( 'ABSPATH' ) || exit;

final class Currency_Code {

	/** Outdated code => current code. */
	private const CURRENT = array( 'BYR' => 'BYN' );

	public static function iso( string $code = '' ): string {
		$code = '' !== $code ? $code : get_woocommerce_currency();
		return self::CURRENT[ $code ] ?? $code;
	}
}
