<?php
/**
 * The WooCommerce shop page (/shop/) sends visitors to the LC catalog page with a permanent
 * redirect, so the store has one catalog address. Product search (?s=…&post_type=product) is
 * left alone: WooCommerce shows it on the shop archive too. Off until a page is chosen
 * (option lcw_shop_redirect = page id; tools/deploy/site.php sets it to /catalog/).
 */

namespace LoveCosmetics\Widgets\Catalog;

defined( 'ABSPATH' ) || exit;

final class Shop_Redirect {

	public const OPTION = 'lcw_shop_redirect';

	public static function register_hooks(): void {
		add_action( 'template_redirect', array( self::class, 'maybe_redirect' ) );
	}

	/** Catalog page address, or '' when none is chosen or it is not published. */
	public static function target(): string {
		$id = (int) get_option( self::OPTION, 0 );
		return $id > 0 && 'publish' === get_post_status( $id ) ? (string) get_permalink( $id ) : '';
	}

	/** Whether the current request is the shop page itself (not a search shown on it). */
	public static function applies(): bool {
		return function_exists( 'is_shop' ) && is_shop() && ! is_search();
	}

	public static function maybe_redirect(): void {
		$url = self::applies() ? self::target() : '';
		if ( '' !== $url ) {
			wp_safe_redirect( $url, 301 );
			exit;
		}
	}
}
