<?php
/**
 * LC checkout: order summary (WooCommerce's checkout/review-order.php as a list): items with
 * photos, subtotal, coupons, chosen delivery cost, fees, taxes, total. Delivery is chosen in
 * step 2, so the summary shows only its cost. Re-rendered by WooCommerce after each update.
 */

use LoveCosmetics\Widgets\Cart\Totals;

defined( 'ABSPATH' ) || exit;

$lc_labels = array(
	'subtotal'       => esc_html__( 'Товары', 'lovecosmetics-widgets' ),
	'discount'       => esc_html__( 'Скидка', 'lovecosmetics-widgets' ),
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
			printf(
				'<li class="%1$s"><span class="lc-co-sum__thumb">%2$s</span><span class="lc-co-sum__info"><span class="lc-co-sum__name">%3$s</span>%4$s<span class="lc-co-sum__qty">%5$s</span></span><b class="lc-co-sum__line">%6$s</b></li>',
				esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item lc-co-sum__item', $lc_item, $lc_key ) ),
				$lc_product->get_image( 'woocommerce_gallery_thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ), // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup.
				wp_kses_post( apply_filters( 'woocommerce_cart_item_name', $lc_product->get_name(), $lc_item, $lc_key ) ),
				wp_kses_post( wc_get_formatted_cart_item_data( $lc_item ) ),
				wp_kses_post( apply_filters( 'woocommerce_checkout_cart_item_quantity', '× ' . (int) $lc_item['quantity'], $lc_item, $lc_key ) ),
				wp_kses_post( apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $lc_product, $lc_item['quantity'] ), $lc_item, $lc_key ) )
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
	<?php do_action( 'woocommerce_review_order_after_order_total' ); ?>
</div>
