<?php
/**
 * Icons of the My account menu: WooCommerce endpoint → icon name from Components\Icons.
 * WooCommerce prints the menu itself, so icons are CSS masks set per menu item class;
 * endpoints added by other plugins get the fallback icon.
 */

namespace LoveCosmetics\Widgets\Account;

use LoveCosmetics\Widgets\Components\Icons;

defined( 'ABSPATH' ) || exit;

final class Nav_Icons {

	public const FALLBACK = 'arrow';

	private const MAP = array(
		'dashboard'        => 'home',
		'orders'           => 'orders',
		'downloads'        => 'box',
		'edit-address'     => 'pin',
		'payment-methods'  => 'card',
		'edit-account'     => 'user',
		'customer-logout'  => 'logout',
		'lc-wishlist'      => 'heart',
	);

	public static function icon( string $endpoint ): string {
		return self::MAP[ $endpoint ] ?? self::FALLBACK;
	}

	/** Data URI of an icon, usable as a CSS mask. */
	public static function mask_url( string $icon ): string {
		$svg = Icons::svg( $icon );
		if ( '' === $svg ) {
			$svg = Icons::svg( self::FALLBACK );
		}
		$svg = preg_replace( '/^<svg[^>]*>/', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">', $svg );
		return 'data:image/svg+xml,' . rawurlencode( (string) $svg );
	}

	/**
	 * CSS that gives each menu item its icon, scoped to the widget.
	 *
	 * @param string[] $endpoints Menu endpoints (keys of wc_get_account_menu_items()).
	 */
	public static function css( array $endpoints ): string {
		$css = '';
		foreach ( $endpoints as $endpoint ) {
			$css .= sprintf(
				'.lc-acc .woocommerce-MyAccount-navigation-link--%1$s{--lc-acc-ico:url("%2$s")}',
				sanitize_html_class( (string) $endpoint ),
				self::mask_url( self::icon( (string) $endpoint ) )
			);
		}
		return $css;
	}
}
