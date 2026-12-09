<?php
/**
 * A page built with the LC My account widget is an account page for WooCommerce:
 * is_account_page() is true, so its endpoints (orders, edit-address, lost-password…) open
 * there instead of a 404, and the page is never cached, like WooCommerce's own My account.
 */

namespace LoveCosmetics\Widgets\Account;

use LoveCosmetics\Widgets\Components\Page_Widgets;

defined( 'ABSPATH' ) || exit;

final class Page_Flag {

	public const WIDGET = 'lc-account';

	public static function register_hooks(): void {
		// Before wc_template_redirect (10), which 404s endpoints outside account pages.
		add_action( 'template_redirect', array( self::class, 'detect' ), 5 );
	}

	public static function detect(): void {
		$id = (int) get_queried_object_id();
		if ( ! $id || ! is_singular() || ! Page_Widgets::has( $id, self::WIDGET ) ) {
			return;
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		add_filter( 'woocommerce_is_account_page', '__return_true' );
	}
}
