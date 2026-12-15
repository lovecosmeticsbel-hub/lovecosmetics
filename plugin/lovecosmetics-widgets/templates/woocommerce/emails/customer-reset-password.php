<?php
/**
 * Store emails: password reset link (WooCommerce's emails/customer-reset-password.php). The link
 * is built exactly as WooCommerce builds it.
 *
 * @var string   $email_heading
 * @var string   $additional_content
 * @var string   $user_login
 * @var int      $user_id
 * @var string   $reset_key
 * @var string   $user_display_name
 * @var WC_Email $email
 */

use LoveCosmetics\Widgets\Emails\Brand;
use LoveCosmetics\Widgets\Emails\Components;
use LoveCosmetics\Widgets\Emails\Copy;

defined( 'ABSPATH' ) || exit;

$lc_reset_url = add_query_arg(
	array(
		'key'   => $reset_key,
		'id'    => $user_id,
		'login' => rawurlencode( (string) $user_login ),
	),
	wc_get_endpoint_url( 'lost-password', '', wc_get_page_permalink( 'myaccount' ) )
);

do_action( 'woocommerce_email_header', $email_heading, $email );

echo Components::paragraph( Copy::greeting( (string) $user_display_name ), 'lc-em-lead' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
/* translators: 1: store name, 2: login. */
echo Components::paragraph( sprintf( esc_html__( 'Кто-то запросил новый пароль для аккаунта %2$s в %1$s. Чтобы задать новый пароль, нажмите кнопку:', 'lovecosmetics-widgets' ), esc_html( Brand::name() ), '<b>' . esc_html( (string) $user_login ) . '</b>' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
echo Components::button( __( 'Задать новый пароль', 'lovecosmetics-widgets' ), $lc_reset_url ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
echo Components::note( esc_html__( 'Если вы не запрашивали смену пароля, просто проигнорируйте это письмо — пароль останется прежним.', 'lovecosmetics-widgets' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
