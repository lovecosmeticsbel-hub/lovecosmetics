<?php
/**
 * "До бесплатной доставки осталось 23,50 Br" for the announcement bar of the header: how much the
 * cart lacks to the lowest free delivery sum (Free_Threshold). Empty while the cart has nothing to
 * deliver, so the bar keeps its own text. Kept current by WooCommerce's cart fragments.
 */

namespace LoveCosmetics\Widgets\Cart;

use LoveCosmetics\Widgets\Shipping\Free_Threshold;

defined( 'ABSPATH' ) || exit;

final class Free_Shipping_Note {

	public const SELECTOR = 'span.lc-ship-note';

	private const TEXTS = array(
		'left' => 'До бесплатной доставки осталось %s',
		'done' => 'Доставка бесплатная',
	);

	public static function register_hooks(): void {
		add_filter( 'woocommerce_add_to_cart_fragments', array( self::class, 'fragment' ) );
	}

	public static function html(): string {
		return '<span class="lc-ship-note">' . esc_html( self::text() ) . '</span>';
	}

	public static function fragment( $fragments ) {
		$fragments[ self::SELECTOR ] = self::html();
		return $fragments;
	}

	public static function text(): string {
		$left = self::left();
		if ( null === $left ) {
			return '';
		}
		return $left > 0 ? sprintf( self::TEXTS['left'], wp_strip_all_tags( wc_price( $left ) ) ) : self::TEXTS['done'];
	}

	/** Sum still missing (0 = free already); null when there is nothing to show. */
	private static function left(): ?float {
		$cart = function_exists( 'WC' ) ? WC()->cart : null;
		if ( ! $cart || $cart->is_empty() || ! $cart->needs_shipping() ) {
			return null;
		}
		$target = Free_Threshold::lowest();
		if ( null === $target ) {
			return null;
		}
		$sum = (float) $cart->get_cart_contents_total() + (float) $cart->get_cart_contents_tax();
		return max( 0.0, $target - $sum );
	}
}
