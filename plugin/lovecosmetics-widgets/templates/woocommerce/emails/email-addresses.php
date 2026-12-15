<?php
/**
 * Store emails: contacts and delivery of the order (WooCommerce's emails/email-addresses.php).
 * For the manager — everything needed to call and ship without opening the admin: name, phone,
 * email, delivery method, address or pickup point, payment and its state, the buyer's note.
 * For the buyer — the same without the payment state. The address hooks of WooCommerce stay
 * (additional checkout fields are printed there).
 *
 * @var WC_Order $order
 * @var bool     $sent_to_admin
 */

use LoveCosmetics\Widgets\Emails\Components;
use LoveCosmetics\Widgets\Emails\Delivery;
use LoveCosmetics\Widgets\Emails\Payment_State;

defined( 'ABSPATH' ) || exit;

$lc_delivery = Delivery::of( $order );
$lc_phone    = trim( (string) $order->get_billing_phone() );
$lc_mail     = trim( (string) $order->get_billing_email() );
$lc_note     = trim( (string) $order->get_customer_note() );
$lc_places   = array(
	Delivery::PICKUP   => __( 'Пункт самовывоза', 'lovecosmetics-widgets' ),
	Delivery::DELIVERY => __( 'Адрес доставки', 'lovecosmetics-widgets' ),
);

$lc_rows = array(
	array( $sent_to_admin ? __( 'Покупатель', 'lovecosmetics-widgets' ) : __( 'Получатель', 'lovecosmetics-widgets' ), esc_html( trim( $order->get_formatted_billing_full_name() ) ) ),
	array( __( 'Телефон', 'lovecosmetics-widgets' ), '' !== $lc_phone ? wc_make_phone_clickable( $lc_phone ) : '' ),
	array( __( 'Email', 'lovecosmetics-widgets' ), '' !== $lc_mail ? '<a href="' . esc_url( 'mailto:' . $lc_mail, array( 'mailto' ) ) . '">' . esc_html( $lc_mail ) . '</a>' : '' ),
	array( __( 'Доставка', 'lovecosmetics-widgets' ), $lc_delivery ? esc_html( $lc_delivery['name'] ) . ( '' !== $lc_delivery['note'] ? '<br><span class="lc-em-muted">' . esc_html( $lc_delivery['note'] ) . '</span>' : '' ) : '' ),
	array( $lc_delivery ? $lc_places[ $lc_delivery['kind'] ] : '', $lc_delivery ? esc_html( $lc_delivery['place'] ) : '' ),
);
if ( $sent_to_admin ) {
	$lc_rows[] = array( __( 'Оплата', 'lovecosmetics-widgets' ), esc_html( Payment_State::summary( $order, true ) ) );
}
$lc_rows[] = array( __( 'Комментарий покупателя', 'lovecosmetics-widgets' ), '' !== $lc_note ? nl2br( esc_html( $lc_note ) ) : '' );

ob_start();
/** This action is documented in WooCommerce's templates/emails/email-addresses.php. */
do_action( 'woocommerce_email_customer_address_section', 'billing', $order, $sent_to_admin, false );
do_action( 'woocommerce_email_customer_address_section', 'shipping', $order, $sent_to_admin, false );
$lc_extra = (string) ob_get_clean();
?>
<table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0">
	<tr>
		<td class="lc-em-section">
			<?php echo Components::heading( $sent_to_admin ? __( 'Покупатель и доставка', 'lovecosmetics-widgets' ) : __( 'Контакты и доставка', 'lovecosmetics-widgets' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>
			<?php echo Components::panel( Components::facts( $lc_rows ) . $lc_extra ); // phpcs:ignore WordPress.Security.EscapeOutput -- values escaped above; hook output is other plugins' markup. ?>
		</td>
	</tr>
</table>
