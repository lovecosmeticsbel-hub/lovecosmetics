<?php
/**
 * Store emails: body of every order email, for the buyer and for the staff (WooCommerce's
 * admin-new-order, customer-on-hold-order, customer-processing-order… — see Emails\Templates).
 * Texts depend on the email and on how the order is paid (Emails\Copy); then the button, the
 * order block and the contacts / delivery block. The manager sees contacts first, the buyer the
 * order first. WooCommerce's hooks run in the usual order of their meaning.
 *
 * @var WC_Order    $order
 * @var string      $email_heading
 * @var string      $additional_content
 * @var bool        $sent_to_admin
 * @var bool        $plain_text
 * @var WC_Email    $email
 * @var string|null $customer_note  Only in the «customer note» email.
 */

use LoveCosmetics\Widgets\Emails\Components;
use LoveCosmetics\Widgets\Emails\Copy;

defined( 'ABSPATH' ) || exit;

$lc_message = Copy::order_message( $email, $order );
$lc_button  = Copy::button( $email, $order, (bool) $sent_to_admin );

/** This action is documented in WooCommerce's email templates. */
do_action( 'woocommerce_email_header', $email_heading, $email );

if ( ! $sent_to_admin ) {
	echo Components::paragraph( Copy::greeting( $order->get_billing_first_name() ), 'lc-em-lead' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
}
echo Components::paragraph( $lc_message['lead'], 'lc-em-lead' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Copy escapes values.
if ( ! empty( $customer_note ) ) {
	echo Components::quote( wpautop( make_clickable( wc_wptexturize_order_note( (string) $customer_note ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce's order note filter.
}
echo Components::paragraph( $lc_message['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- Copy escapes values.
echo Components::note( $lc_message['note'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- Copy escapes values.
echo Components::button( $lc_button['label'], $lc_button['url'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.

if ( $sent_to_admin ) {
	/** This action is documented in WooCommerce's email templates. */
	do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );
}

/** This action is documented in WooCommerce's email templates. */
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );

/** This action is documented in WooCommerce's email templates. */
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );

if ( ! $sent_to_admin ) {
	/** This action is documented in WooCommerce's email templates. */
	do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );
}

if ( $additional_content ) {
	echo Components::spacer( 16 ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

/** This action is documented in WooCommerce's email templates. */
do_action( 'woocommerce_email_footer', $email );
