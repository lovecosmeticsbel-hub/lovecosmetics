<?php
/**
 * Store emails: confirm the email address to see past orders in the account (WooCommerce's
 * emails/customer-verify-email.php, same arguments).
 *
 * @var string   $email_heading
 * @var string   $additional_content
 * @var string   $user_display_name
 * @var string   $user_email
 * @var string   $verify_url
 * @var WC_Email $email
 */

use LoveCosmetics\Widgets\Emails\Components;
use LoveCosmetics\Widgets\Emails\Copy;

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email );

echo Components::paragraph( Copy::greeting( (string) $user_display_name ), 'lc-em-lead' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
/* translators: %s: email address. */
echo Components::paragraph( sprintf( esc_html__( 'Подтвердите, что адрес %s — ваш, и мы покажем в личном кабинете все ваши прошлые заказы.', 'lovecosmetics-widgets' ), '<b>' . esc_html( (string) $user_email ) . '</b>' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
echo Components::button( __( 'Подтвердить email', 'lovecosmetics-widgets' ), (string) $verify_url ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
echo Components::note( esc_html__( 'Если вы не запрашивали это письмо, просто проигнорируйте его.', 'lovecosmetics-widgets' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
