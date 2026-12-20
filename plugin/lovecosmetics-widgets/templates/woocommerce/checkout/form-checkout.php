<?php
/**
 * LC checkout layout (used only inside the LC checkout widget): steps "contacts", "delivery",
 * "payment" (can be hidden: the method is then preselected) on the left, the order summary with the place-order button on the right.
 * The same form, field names, hooks and nonces as WooCommerce's checkout/form-checkout.php.
 *
 * @var WC_Checkout $checkout
 */

use LoveCosmetics\Widgets\Checkout\Address_Fields;
use LoveCosmetics\Widgets\Checkout\Context;
use LoveCosmetics\Widgets\Checkout\Field_Groups;
use LoveCosmetics\Widgets\Checkout\Shipping_Options;
use LoveCosmetics\Widgets\Checkout\Templates;
use LoveCosmetics\Widgets\Components\Icons;

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_checkout_form', $checkout );

if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'woocommerce' ) ) );
	return;
}

$lc_pay_hidden = Context::payment_hidden();
$lc_fields     = Field_Groups::split( $checkout->get_checkout_fields( 'billing' ) );
$lc_no_ship    = Address_Fields::nothing_to_ship();
$lc_step   = 0;
$lc_head   = static function ( string $title ) use ( &$lc_step ): void {
	++$lc_step;
	printf( '<h2 class="lc-co__step"><span aria-hidden="true">%1$d</span>%2$s</h2>', (int) $lc_step, esc_html( $title ) );
};
?>
<form name="checkout" method="post" class="checkout woocommerce-checkout lc-co__form" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" aria-label="<?php echo esc_attr__( 'Checkout', 'woocommerce' ); ?>">
	<input type="hidden" name="<?php echo esc_attr( Context::FIELD ); ?>" value="1">
	<?php if ( $lc_pay_hidden ) : ?>
		<input type="hidden" name="<?php echo esc_attr( Context::PAY_HIDDEN ); ?>" value="1">
	<?php endif; ?>
	<div class="lc-co__main">
		<?php if ( $checkout->get_checkout_fields() ) : ?>
			<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>
			<div id="customer_details">
				<section class="lc-co__card">
					<?php $lc_head( Context::text( 'step_contacts', __( 'Контактные данные', 'lovecosmetics-widgets' ) ) ); ?>
					<div class="woocommerce-billing-fields lc-co__contact">
						<?php do_action( 'woocommerce_before_checkout_billing_form', $checkout ); ?>
						<div class="lc-co__fields"><?php Field_Groups::render( $lc_fields['contact'], $checkout ); ?></div>
					</div>
					<?php if ( ! is_user_logged_in() && $checkout->is_registration_enabled() ) : ?>
						<div class="woocommerce-account-fields">
							<?php if ( ! $checkout->is_registration_required() ) : ?>
								<p class="form-row form-row-wide create-account">
									<label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox">
										<input class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" id="createaccount" <?php checked( ( true === $checkout->get_value( 'createaccount' ) || ( true === apply_filters( 'woocommerce_create_account_default_checked', false ) ) ), true ); ?> type="checkbox" name="createaccount" value="1" /> <span><?php esc_html_e( 'Create an account?', 'woocommerce' ); ?></span>
									</label>
								</p>
							<?php endif; ?>
							<?php do_action( 'woocommerce_before_checkout_registration_form', $checkout ); ?>
							<?php if ( $checkout->get_checkout_fields( 'account' ) ) : ?>
								<div class="create-account lc-co__fields">
									<?php Field_Groups::render( $checkout->get_checkout_fields( 'account' ), $checkout ); ?>
								</div>
							<?php endif; ?>
							<?php do_action( 'woocommerce_after_checkout_registration_form', $checkout ); ?>
						</div>
					<?php endif; ?>
					<?php Templates::do_action_without( 'woocommerce_checkout_billing', array( array( $checkout, 'checkout_form_billing' ) ) ); ?>
				</section>

				<section class="lc-co__card">
					<?php $lc_head( $lc_no_ship ? __( 'Комментарий', 'lovecosmetics-widgets' ) : Context::text( 'step_delivery', __( 'Доставка', 'lovecosmetics-widgets' ) ) ); ?>
					<?php Shipping_Options::render(); ?>
					<div class="woocommerce-billing-fields lc-co__address">
						<?php // Nothing to ship: hidden, not removed — WooCommerce still needs the country. ?>
						<div class="lc-co__fields"<?php echo $lc_no_ship ? ' hidden' : ''; ?>><?php Field_Groups::render( $lc_fields['address'], $checkout ); ?></div>
						<?php do_action( 'woocommerce_after_checkout_billing_form', $checkout ); ?>
					</div>
					<?php do_action( 'woocommerce_checkout_shipping' ); ?>
				</section>
			</div>
			<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>
		<?php endif; ?>

		<?php if ( $lc_pay_hidden ) : ?>
			<?php // Kept in the form, out of sight: WooCommerce still posts the one preselected method. ?>
			<div class="lc-co__pay" hidden><?php woocommerce_checkout_payment(); ?></div>
		<?php else : ?>
			<section class="lc-co__card lc-co__pay">
				<?php $lc_head( Context::text( 'step_payment', __( 'Оплата', 'lovecosmetics-widgets' ) ) ); ?>
				<?php woocommerce_checkout_payment(); ?>
			</section>
		<?php endif; ?>
	</div>

	<aside class="lc-co__aside">
		<?php do_action( 'woocommerce_checkout_before_order_review_heading' ); ?>
		<h2 id="order_review_heading" class="lc-co__title"><?php echo esc_html( Context::text( 'step_summary', __( 'Ваш заказ', 'lovecosmetics-widgets' ) ) ); ?></h2>
		<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>
		<div id="order_review" class="woocommerce-checkout-review-order">
			<?php woocommerce_order_review(); ?>
			<?php Templates::do_action_without( 'woocommerce_checkout_order_review', array( 'woocommerce_order_review', 'woocommerce_checkout_payment' ) ); ?>
		</div>
		<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>

		<div class="form-row place-order lc-co__place">
			<noscript>
				<?php
				/* translators: $1 and $2 opening and closing emphasis tags respectively */
				printf( esc_html__( 'Since your browser does not support JavaScript, or it is disabled, please ensure you click the %1$sUpdate Totals%2$s button before placing your order. You may be charged more than the amount stated above if you fail to do so.', 'woocommerce' ), '<em>', '</em>' );
				?>
				<br/><button type="submit" class="button" name="woocommerce_checkout_update_totals" value="<?php esc_attr_e( 'Update totals', 'woocommerce' ); ?>"><?php esc_html_e( 'Update totals', 'woocommerce' ); ?></button>
			</noscript>
			<?php wc_get_template( 'checkout/terms.php' ); ?>
			<?php do_action( 'woocommerce_review_order_before_submit' ); ?>
			<?php
			$lc_button = apply_filters( 'woocommerce_order_button_text', Context::text( 'button_text', __( 'Подтвердить заказ', 'lovecosmetics-widgets' ) ) );
			echo apply_filters( 'woocommerce_order_button_html', '<button type="submit" class="button alt lc-btn lc-btn--primary" name="woocommerce_checkout_place_order" id="place_order" value="' . esc_attr( $lc_button ) . '" data-value="' . esc_attr( $lc_button ) . '">' . esc_html( $lc_button ) . '</button>' ); // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce filter, escaped above.
			?>
			<?php do_action( 'woocommerce_review_order_after_submit' ); ?>
			<?php wp_nonce_field( 'woocommerce-process_checkout', 'woocommerce-process-checkout-nonce' ); ?>
		</div>
		<?php
		if ( $lc_pay_hidden ) {
			echo '<p class="lc-co__paylater">' . esc_html( Context::text( 'pay_later', '' ) ) . '</p>';
		}
		$lc_secure = Context::text( 'secure_text', '' );
		if ( '' !== $lc_secure ) {
			echo '<p class="lc-co__secure">' . Icons::svg( 'lock' ) . esc_html( $lc_secure ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- static svg.
		}
		?>
	</aside>
</form>
<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
