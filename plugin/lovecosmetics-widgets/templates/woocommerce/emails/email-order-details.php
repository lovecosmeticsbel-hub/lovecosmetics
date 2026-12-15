<?php
/**
 * Store emails: the order block (WooCommerce's emails/email-order-details.php). Number, date and
 * status; the items (emails/email-order-items.php); totals in the words of the LC checkout —
 * items at regular prices, sale discount, promo codes, delivery, total, the buyer's benefit and
 * the payment line. WooCommerce's before/after hooks stay (gateways print their instructions there).
 *
 * @var WC_Order $order
 * @var bool     $sent_to_admin
 * @var bool     $plain_text
 * @var WC_Email $email
 */

use LoveCosmetics\Widgets\Emails\Components;
use LoveCosmetics\Widgets\Emails\Order_Summary;
use LoveCosmetics\Widgets\Emails\Payment_State;

defined( 'ABSPATH' ) || exit;

$lc_benefit = Order_Summary::benefit( $order );
$lc_date    = $order->get_date_created();

/** This action is documented in WooCommerce's templates/emails/email-order-details.php. */
do_action( 'woocommerce_email_before_order_table', $order, $sent_to_admin, $plain_text, $email );
?>
<table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0">
	<tr>
		<td class="lc-em-section">
			<?php echo Components::heading( $sent_to_admin ? __( 'Состав заказа', 'lovecosmetics-widgets' ) : __( 'Ваш заказ', 'lovecosmetics-widgets' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>
			<?php
			echo Components::panel( // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
				Components::facts(
					array(
						array( __( 'Номер заказа', 'lovecosmetics-widgets' ), $sent_to_admin ? '<a href="' . esc_url( $order->get_edit_order_url() ) . '">' . esc_html( $order->get_order_number() ) . '</a>' : esc_html( $order->get_order_number() ) ),
						array( __( 'Дата', 'lovecosmetics-widgets' ), $lc_date ? esc_html( wc_format_datetime( $lc_date ) . ', ' . $lc_date->date_i18n( 'H:i' ) ) : '' ),
						array( __( 'Статус', 'lovecosmetics-widgets' ), Components::status( $order ) ),
					)
				)
			);
			?>
			<table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" class="lc-em-items">
				<?php
				echo wc_get_email_order_items( // phpcs:ignore WordPress.Security.EscapeOutput -- rendered by the items template.
					$order,
					array(
						'show_sku'      => $sent_to_admin,
						'show_image'    => true,
						'image_size'    => array( 128, 128 ),
						'plain_text'    => false,
						'sent_to_admin' => $sent_to_admin,
					)
				);
				?>
			</table>
			<?php echo Components::spacer( 10 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" class="lc-em-rows">
				<?php foreach ( Order_Summary::rows( $order ) as $lc_row ) : ?>
					<tr class="lc-em-row--<?php echo esc_attr( $lc_row['class'] ); ?>">
						<td class="lc-em-row-label"><?php echo wp_kses_post( $lc_row['label'] ); ?></td>
						<td class="lc-em-row-value" align="right"><?php echo wp_kses_post( $lc_row['value'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php echo Components::spacer( 8 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" class="lc-em-total">
				<tr>
					<td><?php esc_html_e( 'Итого', 'lovecosmetics-widgets' ); ?></td>
					<td class="lc-em-row-value" align="right"><?php echo wp_kses_post( Order_Summary::total( $order ) ); ?></td>
				</tr>
			</table>
			<?php if ( round( $lc_benefit, wc_get_price_decimals() ) > 0 ) : ?>
				<p class="lc-em-benefit"><?php echo esc_html( $sent_to_admin ? __( 'Скидки покупателя', 'lovecosmetics-widgets' ) : __( 'Ваша выгода', 'lovecosmetics-widgets' ) ); ?> <b><?php echo wp_kses_post( Order_Summary::money( $order, $lc_benefit ) ); ?></b></p>
			<?php endif; ?>
			<?php echo Components::spacer( 12 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo Components::facts( array( array( __( 'Оплата', 'lovecosmetics-widgets' ), esc_html( Payment_State::summary( $order, $sent_to_admin ) ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>
		</td>
	</tr>
</table>
<?php
/** This action is documented in WooCommerce's templates/emails/email-order-details.php. */
do_action( 'woocommerce_email_after_order_table', $order, $sent_to_admin, $plain_text, $email );
