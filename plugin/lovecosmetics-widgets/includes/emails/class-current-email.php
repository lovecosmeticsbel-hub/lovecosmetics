<?php
/**
 * The email being rendered. WooCommerce prints the frame (email-header.php, email-footer.php)
 * without passing the email to it; the body templates do pass it to the header action, so it is
 * remembered there and forgotten after the footer.
 */

namespace LoveCosmetics\Widgets\Emails;

defined( 'ABSPATH' ) || exit;

final class Current_Email {

	private static ?\WC_Email $email = null;

	public static function register_hooks(): void {
		add_action( 'woocommerce_email_header', array( self::class, 'remember' ), 1, 2 );
		add_action( 'woocommerce_email_footer', array( self::class, 'forget' ), 999 );
	}

	public static function remember( $heading = '', $email = null ): void {
		self::$email = $email instanceof \WC_Email ? $email : null;
	}

	public static function forget(): void {
		self::$email = null;
	}

	public static function get(): ?\WC_Email {
		return self::$email;
	}
}
