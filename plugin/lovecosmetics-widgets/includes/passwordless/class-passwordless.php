<?php
/**
 * Login without a password: a buyer types an e-mail, gets a 6-digit code and is signed in
 * (a new account is created on the first login). Wires the REST endpoints, the «Код для входа»
 * email and the password switch-off for buyers. The form is in the «LC Личный кабинет» widget.
 */

namespace LoveCosmetics\Widgets\Passwordless;

defined( 'ABSPATH' ) || exit;

final class Passwordless {

	public static function register_hooks(): void {
		Auth_Controller::register_hooks();
		Password_Off::register_hooks();
		add_filter( 'woocommerce_email_classes', array( self::class, 'add_email' ) );
	}

	public static function add_email( $emails ): array {
		$emails                  = (array) $emails;
		$emails['LC_Login_Code'] = new Code_Email();
		return $emails;
	}
}
