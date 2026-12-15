<?php
/**
 * Sale prices in WooCommerce's mini cart (the cart drawer of the header), through WooCommerce's
 * own hooks so every fragment refresh redraws them from the cart: per line the badge, quantity ×
 * sale price next to the struck regular price, the line amount and its saving; at the bottom the
 * items at regular prices, the sale discount, coupons, the subtotal without delivery and the benefit.
 */

namespace LoveCosmetics\Widgets\Cart;

defined( 'ABSPATH' ) || exit;

final class Mini_Cart {

	private const LABELS = array(
		'subtotal' => 'Товары',
		'regular'  => 'Товары без скидки',
		'sale'     => 'Скидка на товары',
		'discount' => 'Промокод',
		'after'    => 'Подытог',
		'benefit'  => 'Ваша выгода',
	);

	public static function register_hooks(): void {
		add_filter( 'woocommerce_widget_cart_item_quantity', array( self::class, 'item' ), 10, 2 );
		add_action( 'init', array( self::class, 'replace_subtotal' ) );
	}

	/** WooCommerce prints "Подытог: …" here; ours lists the rows instead (inline markup: the template wraps it in <p>). */
	public static function replace_subtotal(): void {
		remove_action( 'woocommerce_widget_shopping_cart_total', 'woocommerce_widget_shopping_cart_subtotal', 10 );
		add_action( 'woocommerce_widget_shopping_cart_total', array( self::class, 'summary' ), 10 );
	}

	public static function item( $html, array $item ): string {
		$price = Line_Price::for_item( $item );
		$unit  = sprintf( '<div class="lc-mini__unit">%1$s<span class="lc-mini__qty">%2$d ×</span>%3$s</div>', Price_View::badge( $price, 'lc-mini__badge' ), (int) $price['qty'], Price_View::amount( $price, array(), true, false ) );
		$line  = $price['on_sale'] || $price['qty'] > 1 ? '<div class="lc-mini__line">' . Price_View::amount( $price ) . '</div>' : '';
		return '<div class="quantity lc-mini__price">' . $unit . $line . '</div>';
	}

	public static function summary(): void {
		$rows   = array_merge( Totals::item_rows( self::LABELS ), Totals::coupon_rows( self::LABELS['discount'], '' ) );
		$rows[] = array( 'label' => self::LABELS['after'], 'value' => wc_price( Totals::after_coupons() ), 'class' => 'after' );
		echo '<span class="lc-mini__rows">';
		foreach ( $rows as $row ) {
			printf( '<span class="lc-mini__r lc-mini__r--%1$s"><span>%2$s</span><span>%3$s</span></span>', esc_attr( $row['class'] ), wp_kses_post( $row['label'] ), wp_kses_post( $row['value'] ) );
		}
		$benefit = Totals::benefit();
		if ( round( $benefit, wc_get_price_decimals() ) > 0 ) {
			printf( '<span class="lc-mini__r lc-mini__benefit"><span>%1$s</span><b>%2$s</b></span>', esc_html( self::LABELS['benefit'] ), wp_kses_post( wc_price( $benefit ) ) );
		}
		echo '</span>';
	}
}
