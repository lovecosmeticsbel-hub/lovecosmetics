<?php
/**
 * A product shown through a chosen Elementor page: what WooCommerce's own single-product
 * template would add around the content — the global $product, notices (e.g. after a
 * no-JS add to cart) and the Product structured data (printed by WooCommerce in the footer).
 */

namespace LoveCosmetics\Widgets\Archive_Pages;

defined( 'ABSPATH' ) || exit;

final class Product_Page {

	/** Notices markup to print before the page content; '' on other pages. */
	public static function before_content(): string {
		if ( 'product' !== Types::current() || ! function_exists( 'wc_get_product' ) ) {
			return '';
		}
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product instanceof \WC_Product ) {
			return '';
		}
		$GLOBALS['product'] = $product;
		// With Yoast the Product goes into its schema graph (Seo\Yoast_Product) instead of a separate script.
		if ( isset( WC()->structured_data ) && ! \LoveCosmetics\Widgets\Seo\Yoast::active() ) {
			WC()->structured_data->generate_product_data( $product );
		}
		return function_exists( 'wc_print_notices' ) ? (string) wc_print_notices( true ) : '';
	}
}
