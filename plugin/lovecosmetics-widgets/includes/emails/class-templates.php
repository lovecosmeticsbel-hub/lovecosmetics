<?php
/**
 * WooCommerce prints its emails from the plugin's templates (templates/woocommerce/emails/):
 * one frame (header, footer, styles), the order block, and the bodies of the order and account
 * emails. Hooks, arguments and the emails' logic stay WooCommerce's, so payment gateways and
 * other plugins still add their parts. A theme (or another plugin) that overrides one of these
 * templates keeps its version: only WooCommerce's own files are replaced.
 */

namespace LoveCosmetics\Widgets\Emails;

defined( 'ABSPATH' ) || exit;

final class Templates {

	/** Every order email has the same body: texts come from Copy. */
	private const ORDER_BODY = 'emails/lc-order.php';

	/** WooCommerce template => plugin file under templates/woocommerce/. */
	private const OVERRIDES = array(
		'emails/email-header.php'              => 'emails/email-header.php',
		'emails/email-footer.php'              => 'emails/email-footer.php',
		'emails/email-styles.php'              => 'emails/email-styles.php',
		'emails/email-button.php'              => 'emails/email-button.php',
		'emails/email-order-details.php'       => 'emails/email-order-details.php',
		'emails/email-order-items.php'         => 'emails/email-order-items.php',
		'emails/email-addresses.php'           => 'emails/email-addresses.php',
		'emails/admin-new-order.php'           => self::ORDER_BODY,
		'emails/admin-cancelled-order.php'     => self::ORDER_BODY,
		'emails/admin-failed-order.php'        => self::ORDER_BODY,
		'emails/customer-on-hold-order.php'    => self::ORDER_BODY,
		'emails/customer-processing-order.php' => self::ORDER_BODY,
		'emails/customer-completed-order.php'  => self::ORDER_BODY,
		'emails/customer-cancelled-order.php'  => self::ORDER_BODY,
		'emails/customer-failed-order.php'     => self::ORDER_BODY,
		'emails/customer-refunded-order.php'   => self::ORDER_BODY,
		'emails/customer-invoice.php'          => self::ORDER_BODY,
		'emails/customer-note.php'             => self::ORDER_BODY,
		'emails/customer-new-account.php'      => 'emails/customer-new-account.php',
		'emails/customer-reset-password.php'   => 'emails/customer-reset-password.php',
		'emails/customer-verify-email.php'     => 'emails/customer-verify-email.php',
	);

	public static function register_hooks(): void {
		// wc_get_template, not woocommerce_locate_template: located paths are cached by WooCommerce.
		add_filter( 'wc_get_template', array( self::class, 'locate' ), 20, 2 );
	}

	public static function locate( $template, $name ) {
		if ( ! isset( self::OVERRIDES[ $name ] ) || ! self::is_woocommerce_file( (string) $template ) ) {
			return $template;
		}
		$file = LCW_DIR . 'templates/woocommerce/' . self::OVERRIDES[ $name ];
		return is_readable( $file ) ? $file : $template;
	}

	/** @return string[] WooCommerce template names the plugin replaces. */
	public static function names(): array {
		return array_keys( self::OVERRIDES );
	}

	private static function is_woocommerce_file( string $template ): bool {
		$core = wp_normalize_path( WC()->plugin_path() . '/templates/' );
		return str_starts_with( wp_normalize_path( $template ), $core );
	}
}
