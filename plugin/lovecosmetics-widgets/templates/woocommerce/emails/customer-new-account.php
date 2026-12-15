<?php
/**
 * Store emails: «Добро пожаловать» after an account is created (WooCommerce's
 * emails/customer-new-account.php). Login, the link to set a password when the shop generated it,
 * and the account button. Same arguments as WooCommerce's template.
 *
 * @var string   $email_heading
 * @var string   $additional_content
 * @var string   $user_login
 * @var string   $user_display_name
 * @var bool     $password_generated
 * @var string   $set_password_url
 * @var WC_Email $email
 */

use LoveCosmetics\Widgets\Emails\Brand;
use LoveCosmetics\Widgets\Emails\Components;
use LoveCosmetics\Widgets\Emails\Copy;

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email );

echo Components::paragraph( Copy::greeting( (string) $user_display_name ), 'lc-em-lead' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
/* translators: %s: store name. */
echo Components::paragraph( esc_html( sprintf( __( 'Ваш личный кабинет в %s готов. В нём — история заказов, избранное и адреса доставки, чтобы следующий заказ оформлялся быстрее.', 'lovecosmetics-widgets' ), Brand::name() ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
echo Components::note( esc_html__( 'Логин:', 'lovecosmetics-widgets' ) . ' <b>' . esc_html( (string) $user_login ) . '</b>' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.

if ( ! empty( $password_generated ) && ! empty( $set_password_url ) ) {
	echo Components::paragraph( esc_html__( 'Придумайте пароль, чтобы входить в кабинет:', 'lovecosmetics-widgets' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
	echo Components::button( __( 'Задать пароль', 'lovecosmetics-widgets' ), (string) $set_password_url ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
	echo Components::button( __( 'Личный кабинет', 'lovecosmetics-widgets' ), (string) wc_get_page_permalink( 'myaccount' ), 'secondary' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
} else {
	echo Components::button( __( 'Личный кабинет', 'lovecosmetics-widgets' ), (string) wc_get_page_permalink( 'myaccount' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
}

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
