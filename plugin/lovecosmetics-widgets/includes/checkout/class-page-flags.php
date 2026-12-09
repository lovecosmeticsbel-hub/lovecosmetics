<?php
/**
 * A page built with the LC checkout or cart widget is a checkout / cart page for WooCommerce:
 * is_checkout() is true (WooCommerce then loads and configures its checkout script), and the
 * page is never cached, like WooCommerce's own cart and checkout pages.
 */

namespace LoveCosmetics\Widgets\Checkout;

use LoveCosmetics\Widgets\Components\Page_Widgets;

defined( 'ABSPATH' ) || exit;

final class Page_Flags {

	/** Widget name => flag. */
	private const WIDGETS = array(
		'lc-checkout' => 'checkout',
		'lc-cart'     => 'cart',
	);

	public static function register_hooks(): void {
		add_action( 'template_redirect', array( self::class, 'detect' ), 5 );
	}

	public static function detect(): void {
		$flags = self::flags( (int) get_queried_object_id() );
		if ( ! $flags ) {
			return;
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		if ( in_array( 'checkout', $flags, true ) ) {
			add_filter( 'woocommerce_is_checkout', '__return_true' );
		}
	}

	/** Flags of the widgets used on an Elementor page. */
	private static function flags( int $post_id ): array {
		if ( ! $post_id || ! is_singular() ) {
			return array();
		}
		$out = array();
		foreach ( self::WIDGETS as $widget => $flag ) {
			if ( Page_Widgets::has( $post_id, $widget ) ) {
				$out[] = $flag;
			}
		}
		return $out;
	}
}
