<?php
/**
 * Store emails, plain text: «Товар снова в наличии».
 *
 * @var string     $email_heading
 * @var string     $additional_content
 * @var WC_Product $product
 */

use LoveCosmetics\Widgets\Components\Card_Data;

defined( 'ABSPATH' ) || exit;

$lc_price = Card_Data::price( $product, $product->is_type( 'variable' ) );

echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";
echo esc_html__( 'Товар, который вы ждали, снова можно заказать:', 'lovecosmetics-widgets' ) . "\n\n";
echo esc_html( $product->get_name() ) . "\n";
echo esc_html( ( $lc_price['from'] ? __( 'от', 'lovecosmetics-widgets' ) . ' ' : '' ) . Card_Data::plain( $lc_price['current'] ) ) . "\n";
echo esc_url_raw( $product->get_permalink() ) . "\n\n";
echo esc_html__( 'Вы получили это письмо, потому что подписались на поступление товара на нашем сайте. Оно одно: подписка на этот товар завершена.', 'lovecosmetics-widgets' ) . "\n\n";

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- WooCommerce hook.
