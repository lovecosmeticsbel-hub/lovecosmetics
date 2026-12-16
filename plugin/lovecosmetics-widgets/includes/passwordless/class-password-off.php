<?php
/**
 * Buyers have no password: they sign in only with a code. A buyer's password is refused by every
 * login form (wp-login.php, WooCommerce's form), password reset is off for buyers, WooCommerce's
 * own registration form and «create an account» at checkout are closed — accounts appear only
 * through a confirmed code. Staff (Staff_Guard) keep passwords as before.
 */

namespace LoveCosmetics\Widgets\Passwordless;

defined( 'ABSPATH' ) || exit;

final class Password_Off {

	public static function register_hooks(): void {
		add_filter( 'wp_authenticate_user', array( self::class, 'refuse_password' ), 99 );
		add_filter( 'allow_password_reset', array( self::class, 'allow_reset' ), 10, 2 );
		add_filter( 'woocommerce_process_registration_errors', array( self::class, 'refuse_registration' ) );
		add_filter( 'pre_option_woocommerce_enable_signup_and_login_from_checkout', array( self::class, 'no' ) );
	}

	/** @param \WP_User|\WP_Error $user */
	public static function refuse_password( $user ) {
		if ( $user instanceof \WP_User && Staff_Guard::is_buyer( $user ) ) {
			return new \WP_Error( 'lcw_passwordless', self::message() );
		}
		return $user;
	}

	public static function allow_reset( $allow, $user_id ) {
		$user = get_user_by( 'id', (int) $user_id );
		return $user instanceof \WP_User && Staff_Guard::is_buyer( $user ) ? false : $allow;
	}

	public static function refuse_registration( $errors ) {
		if ( $errors instanceof \WP_Error ) {
			$errors->add( 'lcw_passwordless', self::message() );
		}
		return $errors;
	}

	public static function no(): string {
		return 'no';
	}

	private static function message(): string {
		$url = (string) wc_get_page_permalink( 'myaccount' );
		/* translators: %s: account page URL. */
		return sprintf( __( 'Покупатели входят без пароля: <a href="%s">получите код на почту</a>.', 'lovecosmetics-widgets' ), esc_url( $url ) );
	}
}
