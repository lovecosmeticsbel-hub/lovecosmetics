<?php
/**
 * Store emails: «Код для входа» (Passwordless\Code_Email). The code in large type, how long it
 * lives, and what to do if the buyer did not ask for it.
 *
 * @var string   $email_heading
 * @var string   $additional_content
 * @var string   $code
 * @var int      $minutes
 * @var WC_Email $email
 */

use LoveCosmetics\Widgets\Emails\Brand;
use LoveCosmetics\Widgets\Emails\Components;

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email );

/* translators: %s: store name. */
echo Components::paragraph( esc_html( sprintf( __( 'Ваш код для входа в личный кабинет %s:', 'lovecosmetics-widgets' ), Brand::name() ) ), 'lc-em-lead' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
echo Components::note( '<span class="lc-em-code" style="display:block;font-size:34px;line-height:1.2;font-weight:700;letter-spacing:8px;text-align:center;">' . esc_html( (string) $code ) . '</span>' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
/* translators: %d: minutes. */
echo Components::paragraph( esc_html( sprintf( _n( 'Введите его на странице входа. Код действует %d минуту и подходит только один раз.', 'Введите его на странице входа. Код действует %d минут и подходит только один раз.', (int) $minutes, 'lovecosmetics-widgets' ), (int) $minutes ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
echo Components::paragraph( esc_html__( 'Если вы не запрашивали код, просто удалите письмо: без кода в кабинет никто не войдёт. Не сообщайте код никому, даже сотрудникам магазина.', 'lovecosmetics-widgets' ), 'lc-em-muted' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
