<?php
/**
 * A plain link that puts a product in the cart ("Купить сертификат 100 Br"): the cart address with
 * ?add-to-cart=<id>. After WooCommerce adds the product the visitor is sent on to the clean cart
 * address, so refreshing the cart does not add the product a second time.
 */

namespace LoveCosmetics\Widgets\Cart;

defined( 'ABSPATH' ) || exit;

final class Buy_Link {

	/** Marks our links, so add-to-cart requests from elsewhere keep WooCommerce's own behaviour. */
	public const PARAM = 'lc-buy';

	public static function register_hooks(): void {
		add_filter( 'woocommerce_add_to_cart_redirect', static fn( $url ) => self::redirect( $url, $_GET ), 20 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads a marker.
	}

	/** Link for a product that can be bought now, '' otherwise. */
	public static function url( int $product_id ): string {
		$product = wc_get_product( $product_id );
		if ( ! $product || 'publish' !== $product->get_status() || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			return '';
		}
		return add_query_arg( array( 'add-to-cart' => $product_id, self::PARAM => 1 ), wc_get_cart_url() );
	}

	/**
	 * @param string|false $url   Redirect chosen so far.
	 * @param array        $query Request query.
	 * @return string|false
	 */
	public static function redirect( $url, array $query ) {
		return empty( $query[ self::PARAM ] ) ? $url : wc_get_cart_url();
	}
}
