<?php
/**
 * Store emails: «Товар снова в наличии» (Stock_Alerts\Back_In_Stock_Email). Name, price and a
 * button to the product; no photo, like the other store emails.
 *
 * @var string     $email_heading
 * @var string     $additional_content
 * @var WC_Product $product
 * @var WC_Email   $email
 */

use LoveCosmetics\Widgets\Components\Card_Data;
use LoveCosmetics\Widgets\Emails\Components;

defined( 'ABSPATH' ) || exit;

$lc_price = Card_Data::price( $product, $product->is_type( 'variable' ) );
$lc_price = ( $lc_price['from'] ? __( 'от', 'lovecosmetics-widgets' ) . ' ' : '' ) . Card_Data::plain( $lc_price['current'] );

do_action( 'woocommerce_email_header', $email_heading, $email );

// phpcs:disable WordPress.Security.EscapeOutput -- escaped here or inside Components.
echo Components::paragraph( esc_html__( 'Товар, который вы ждали, снова можно заказать:', 'lovecosmetics-widgets' ), 'lc-em-lead' );
echo Components::note( '<b>' . esc_html( $product->get_name() ) . '</b><br>' . esc_html( $lc_price ) );
echo Components::button( __( 'Перейти к товару', 'lovecosmetics-widgets' ), $product->get_permalink() );
echo Components::paragraph( esc_html__( 'Вы получили это письмо, потому что подписались на поступление товара на нашем сайте. Оно одно: подписка на этот товар завершена.', 'lovecosmetics-widgets' ), 'lc-em-muted' );
// phpcs:enable

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
