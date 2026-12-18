<?php
/**
 * «Сообщить о поступлении» buttons: the bell on a sold-out product card and the wide button of
 * the product page. stock-alert.js handles the click of anything with data-lc-alert.
 */

namespace LoveCosmetics\Widgets\Stock_Alerts;

use LoveCosmetics\Widgets\Components\Icons;

defined( 'ABSPATH' ) || exit;

final class Button {

	public static function card( int $product_id, string $name ): string {
		Stock_Alerts::enqueue();
		$on = self::subscribed( $product_id );
		return sprintf(
			'<button type="button" class="lc-card__add lc-card__add--notify%1$s" data-lc-alert="%2$d" data-lc-alert-name="%3$s" aria-pressed="%4$s" aria-label="%5$s" title="%6$s">%7$s<span class="lc-card__ok" aria-hidden="true">%8$s</span></button>',
			$on ? ' added' : '',
			$product_id,
			esc_attr( $name ),
			$on ? 'true' : 'false',
			/* translators: %s: product name. */
			esc_attr( sprintf( __( 'Сообщить о поступлении «%s»', 'lovecosmetics-widgets' ), $name ) ),
			esc_attr__( 'Сообщить о поступлении', 'lovecosmetics-widgets' ),
			Icons::svg( 'bell' ),
			Icons::svg( 'check' )
		);
	}

	/**
	 * @param int    $product_id 0 — nothing to wait for yet: the button is hidden until the script sets an id.
	 * @param string $text       Caption before subscribing.
	 * @param string $done       Caption once subscribed.
	 */
	public static function page( int $product_id, string $name, string $text, string $done ): string {
		Stock_Alerts::enqueue();
		$on = self::subscribed( $product_id );
		return sprintf(
			'<button type="button" class="lc-btn lc-btn--primary lc-pdp__notify" data-lc-alert="%1$s" data-lc-alert-name="%2$s" data-lc-alert-text="%3$s" data-lc-alert-done="%4$s" aria-pressed="%5$s"%6$s>%7$s<span data-lc-alert-label>%8$s</span></button>',
			$product_id ? $product_id : '',
			esc_attr( $name ),
			esc_attr( $text ),
			esc_attr( $done ),
			$on ? 'true' : 'false',
			$product_id ? '' : ' hidden',
			Icons::svg( 'bell' ),
			esc_html( $on ? $done : $text )
		);
	}

	private static function subscribed( int $product_id ): bool {
		return in_array( $product_id, Stock_Alerts::own_ids(), true );
	}
}
