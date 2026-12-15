<?php
/**
 * LC checkout: order summary (WooCommerce's checkout/review-order.php as a list): items with
 * photos and sale prices (badge, struck regular amount, saving — as in the cart), items at regular
 * prices and the sale discount, coupons, chosen delivery cost, fees, taxes, total and the buyer's
 * benefit. Delivery is chosen in step 2, so the summary shows only its cost. Re-rendered by
 * WooCommerce after each update.
 */

use LoveCosmetics\Widgets\Cart\Line_Price;
use LoveCosmetics\Widgets\Cart\Price_View;
use LoveCosmetics\Widgets\Cart\Totals;

defined( 'ABSPATH' ) || exit;

$lc_labels = array(
	'subtotal'       => esc_html__( 'Товары', 'lovecosmetics-widgets' ),
	'regular'        => esc_html__( 'Товары без скидки', 'lovecosmetics-widgets' ),
	'sale'           => esc_html__( 'Скидка на товары', 'lovecosmetics-widgets' ),
	'discount'       => esc_html__( 'Промокод', 'lovecosmetics-widgets' ),
	'shipping'       => esc_html__( 'Доставка', 'lovecosmetics-widgets' ),
	'shipping_later' => __( 'Укажите адрес', 'lovecosmetics-widgets' ),
	'free'           => __( 'Бесплатно', 'lovecosmetics-widgets' ),
);
?>
<div class="shop_table woocommerce-checkout-review-order-table lc-co-sum">
	<?php do_action( 'woocommerce_review_order_before_cart_contents' ); ?>
	<ul class="lc-co-sum__items">
		<?php
		foreach ( WC()->cart->get_cart() as $lc_key => $lc_item ) {
			$lc_product = apply_filters( 'woocommerce_cart_item_product', $lc_item['data'], $lc_item, $lc_key );
			if ( ! $lc_product || ! $lc_product->exists() || $lc_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_checkout_cart_item_visible', true, $lc_item, $lc_key ) ) {
				continue;
			}
			$lc_price = Line_Price::for_item( $lc_item );
			printf(
				'<li class="%1$s"><span class="lc-co-sum__thumb">%2$s</span><span class="lc-co-sum__info"><span class="lc-co-sum__name">%3$s</span>%4$s<span class="lc-co-sum__qty">%7$s%5$s</span></span><div class="lc-co-sum__line">%6$s</div></li>',
				esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item lc-co-sum__item', $lc_item, $lc_key ) ),
				$lc_product->get_image( 'woocommerce_gallery_thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ), // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.
				wp_kses_post( apply_filters( 'woocommerce_cart_item_name', $lc_product->get_name(), $lc_item, $lc_key ) ),
				wp_kses_post( wc_get_formatted_cart_item_data( $lc_item ) ),
				wp_kses_post( apply_filters( 'woocommerce_checkout_cart_item_quantity', '× ' . (int) $lc_item['quantity'], $lc_item, $lc_key ) ),
				wp_kses_post( apply_filters( 'woocommerce_cart_item_subtotal', Price_View::amount( $lc_price ), $lc_item, $lc_key ) ),
				Price_View::badge( $lc_price, 'lc-co-sum__badge' ) // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
			);
		}
		?>
	</ul>
	<?php do_action( 'woocommerce_review_order_after_cart_contents' ); ?>
	<dl class="lc-co-sum__rows">
		<?php foreach ( Totals::rows( $lc_labels, wc_get_checkout_url() ) as $lc_row ) : ?>
			<div class="lc-co-sum__r lc-co-sum__r--<?php echo esc_attr( $lc_row['class'] ); ?>"><dt><?php echo wp_kses_post( $lc_row['label'] ); ?></dt><dd><?php echo wp_kses_post( $lc_row['value'] ); ?></dd></div>
		<?php endforeach; ?>
	</dl>
	<?php do_action( 'woocommerce_review_order_before_order_total' ); ?>
	<dl class="lc-co-sum__total order-total"><div><dt><?php esc_html_e( 'К оплате', 'lovecosmetics-widgets' ); ?></dt><dd><?php wc_cart_totals_order_total_html(); ?></dd></div></dl>
	<?php $lc_benefit = Totals::benefit(); ?>
	<?php if ( round( $lc_benefit, wc_get_price_decimals() ) > 0 ) : ?>
		<p class="lc-co-sum__benefit"><?php esc_html_e( 'Ваша выгода', 'lovecosmetics-widgets' ); ?> <b><?php echo wp_kses_post( wc_price( $lc_benefit ) ); ?></b></p>
	<?php endif; ?>
	<?php do_action( 'woocommerce_review_order_after_order_total' ); ?>
</div>
