<?php
/**
 * LC checkout: payment methods of step 3 (WooCommerce's checkout/payment.php without the
 * place-order block, which the LC layout prints in the summary). WooCommerce re-renders this
 * block after every checkout update, so the "delivery → payment" hint lives here.
 *
 * @var WC_Payment_Gateway[] $available_gateways
 */

defined( 'ABSPATH' ) || exit;

// Payment step hidden: the buyer cannot pick, so the "pay after the manager's call" method is the one posted.
if ( \LoveCosmetics\Widgets\Checkout\Context::payment_hidden() && ! empty( $available_gateways ) ) {
	\LoveCosmetics\Widgets\Checkout\Manager_Gateway::preselect( $available_gateways );
}

if ( ! wp_doing_ajax() ) {
	do_action( 'woocommerce_review_order_before_payment' );
}
?>
<div id="payment" class="woocommerce-checkout-payment">
	<?php if ( WC()->cart && WC()->cart->needs_payment() ) : ?>
		<ul class="wc_payment_methods payment_methods methods" aria-label="<?php esc_attr_e( 'Payment methods', 'woocommerce' ); ?>">
			<?php
			if ( ! empty( $available_gateways ) ) {
				foreach ( $available_gateways as $gateway ) {
					wc_get_template( 'checkout/payment-method.php', array( 'gateway' => $gateway ) );
				}
			} else {
				echo '<li>';
				wc_print_notice( apply_filters( 'woocommerce_no_available_payment_methods_message', WC()->customer->get_billing_country() ? esc_html__( 'Sorry, it seems that there are no available payment methods. Please contact us if you require assistance or wish to make alternate arrangements.', 'woocommerce' ) : esc_html__( 'Please fill in your details above to see available payment methods.', 'woocommerce' ) ), 'notice' ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
				echo '</li>';
			}
			?>
		</ul>
	<?php else : ?>
		<p class="lc-co__nopay"><?php esc_html_e( 'Оплата не требуется.', 'lovecosmetics-widgets' ); ?></p>
	<?php endif; ?>
	<?php do_action( 'lcw_checkout_after_payment_methods' ); ?>
</div>
<?php
if ( ! wp_doing_ajax() ) {
	do_action( 'woocommerce_review_order_after_payment' );
}
