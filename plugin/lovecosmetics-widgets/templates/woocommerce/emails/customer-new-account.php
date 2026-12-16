<?php
/**
 * Store emails: «Добро пожаловать» after an account is created (WooCommerce's
 * emails/customer-new-account.php). Buyers have no password (includes/passwordless): the letter
 * says they sign in with a code sent to this address, and links to the account. Same arguments
 * as WooCommerce's template; the password ones are not used.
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
$lc_address = $email->object instanceof WP_User ? (string) $email->object->user_email : (string) $email->get_recipient();
echo Components::note( esc_html__( 'Пароль не нужен: чтобы войти, введите почту на сайте, и мы пришлём на неё код.', 'lovecosmetics-widgets' ) . ( '' !== $lc_address ? ' ' . esc_html__( 'Почта для входа:', 'lovecosmetics-widgets' ) . ' <b>' . esc_html( $lc_address ) . '</b>' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
echo Components::button( __( 'Личный кабинет', 'lovecosmetics-widgets' ), (string) wc_get_page_permalink( 'myaccount' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
