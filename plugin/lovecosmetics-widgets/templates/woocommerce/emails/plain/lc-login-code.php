<?php
/**
 * Store emails, plain text: «Код для входа».
 *
 * @var string   $email_heading
 * @var string   $additional_content
 * @var string   $code
 * @var int      $minutes
 * @var WC_Email $email
 */

use LoveCosmetics\Widgets\Emails\Brand;

defined( 'ABSPATH' ) || exit;

echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";
/* translators: %s: store name. */
echo esc_html( sprintf( __( 'Ваш код для входа в личный кабинет %s:', 'lovecosmetics-widgets' ), Brand::name() ) ) . "\n\n";
echo esc_html( (string) $code ) . "\n\n";
/* translators: %d: minutes. */
echo esc_html( sprintf( _n( 'Введите его на странице входа. Код действует %d минуту и подходит только один раз.', 'Введите его на странице входа. Код действует %d минут и подходит только один раз.', (int) $minutes, 'lovecosmetics-widgets' ), (int) $minutes ) ) . "\n\n";
echo esc_html__( 'Если вы не запрашивали код, просто удалите письмо: без кода в кабинет никто не войдёт. Не сообщайте код никому, даже сотрудникам магазина.', 'lovecosmetics-widgets' ) . "\n\n";

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- WooCommerce hook.
