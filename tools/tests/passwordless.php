<?php
/**
 * Integration tests: login by code (includes/passwordless), the profile form and the checkout
 * profile fill. Codes (hash only, one use, tries, expiry), throttling, staff never get a code,
 * REST answers (nonce, honeypot, invalid address, same answer for staff), first login creates
 * a buyer and links guest orders, buyers' passwords are refused, profile keeps the e-mail,
 * checkout fills only empty profile fields, the account page shows the code form.
 *   tools/wp.sh eval-file /tools/tests/passwordless.php
 * Runs as a guest. Mail is caught (pre_wp_mail), no auth cookies are sent. Removes every user,
 * order and transient it creates. Exits with code 1 on any failure.
 */

use LoveCosmetics\Widgets\Account\Profile_Form;
use LoveCosmetics\Widgets\Checkout\Profile_Fill;
use LoveCosmetics\Widgets\Forms\Rate_Limit;
use LoveCosmetics\Widgets\Passwordless\Code_Email;
use LoveCosmetics\Widgets\Passwordless\Code_Store;
use LoveCosmetics\Widgets\Passwordless\Customer_Resolver;
use LoveCosmetics\Widgets\Passwordless\Login_Flow;
use LoveCosmetics\Widgets\Passwordless\Staff_Guard;
use LoveCosmetics\Widgets\Passwordless\Throttle;

defined( 'ABSPATH' ) || exit;

if ( get_current_user_id() ) {
	WP_CLI::error( 'Run without --user: the test signs temporary buyers in and out.' );
}

$lc_failed = 0;
$lc_passed = 0;
$check     = static function ( string $name, bool $ok, string $detail = '' ) use ( &$lc_failed, &$lc_passed ) {
	$ok ? ++$lc_passed : ++$lc_failed;
	WP_CLI::log( ( $ok ? '  ok   ' : '  FAIL ' ) . $name . ( ! $ok && '' !== $detail ? " — {$detail}" : '' ) );
};

$classes = array( Code_Store::class, Throttle::class, Staff_Guard::class, Customer_Resolver::class, Login_Flow::class, Code_Email::class, Profile_Form::class, Profile_Fill::class );
$check( 'classes exist', count( array_filter( $classes, 'class_exists' ) ) === count( $classes ) );
if ( count( array_filter( $classes, 'class_exists' ) ) !== count( $classes ) ) {
	WP_CLI::halt( 1 );
}

require_once ABSPATH . 'wp-admin/includes/user.php';
add_filter( 'send_auth_cookies', '__return_false' );

$mails = array();
$catch = static function ( $short, $atts ) use ( &$mails ) {
	$mails[] = $atts;
	return true;
};
add_filter( 'pre_wp_mail', $catch, 10, 2 );
$code_of = static function ( array $mail ): string {
	return preg_match( '/\b(\d{6})\b/', (string) $mail['subject'], $m ) ? $m[1] : '';
};

$saved_ip               = $_SERVER['REMOTE_ADDR'] ?? null;
$_SERVER['REMOTE_ADDR'] = '203.0.113.91';
$rid                    = wp_rand( 100000, 999999 );
$new_email              = "lc-otp-new-{$rid}@example.test";
$staff_email            = "lc-otp-staff-{$rid}@example.test";
$buyer_email            = "lc-otp-buyer-{$rid}@example.test";
$users                  = array();
$orders                 = array();
$emails_used            = array( $new_email, $staff_email, $buyer_email, "lc-otp-store-{$rid}@example.test" );
$cleanup_throttle       = static function () use ( $emails_used ) {
	foreach ( $emails_used as $e ) {
		Throttle::reset( $e );
		Code_Store::check( $e, '' ); // Burns nothing useful; expired records get deleted.
	}
	Rate_Limit::reset( 'otp_send' );
	Rate_Limit::reset( 'otp_verify' );
};
$cleanup_throttle();

$staff   = wp_insert_user( array( 'user_login' => "lc_otp_staff_{$rid}", 'user_pass' => wp_generate_password(), 'user_email' => $staff_email, 'role' => 'shop_manager' ) );
$buyer   = wp_insert_user( array( 'user_login' => "lc_otp_buyer_{$rid}", 'user_pass' => 'Buyer-pass-123', 'user_email' => $buyer_email, 'role' => 'customer' ) );
$users[] = $staff;
$users[] = $buyer;
$check( 'fixtures created', ! is_wp_error( $staff ) && ! is_wp_error( $buyer ) );

/* ── Codes ────────────────────────────────────────────────────── */
WP_CLI::log( 'Codes' );
$store_email = "lc-otp-store-{$rid}@example.test";
$code        = Code_Store::issue( $store_email );
$check( 'six digits', 1 === preg_match( '/^\d{6}$/', $code ) );
global $wpdb;
$raw = (string) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_id DESC LIMIT 1", '_transient_lcw_otp_%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
$check( 'stored without the code or the address', '' !== $raw && ! str_contains( $raw, $code ) && ! str_contains( $raw, $store_email ) );
$wrong = '000000' === $code ? '111111' : '000000';
$check( 'wrong code: invalid', Code_Store::INVALID === Code_Store::check( $store_email, $wrong ) );
$check( 'right code with spaces: ok', Code_Store::OK === Code_Store::check( $store_email, substr( $code, 0, 3 ) . ' ' . substr( $code, 3 ) ) );
$check( 'used code: expired', Code_Store::EXPIRED === Code_Store::check( $store_email, $code ) );
$old = Code_Store::issue( $store_email );
$new = Code_Store::issue( $store_email );
$check( 'new code replaces the old one', $old === $new || Code_Store::OK !== Code_Store::check( $store_email, $old ) );
$code  = Code_Store::issue( $store_email );
$wrong = '000000' === $code ? '111111' : '000000';
for ( $i = 1; $i < Code_Store::MAX_ATTEMPTS; $i++ ) {
	Code_Store::check( $store_email, $wrong );
}
$check( 'fifth wrong try burns the code', Code_Store::EXPIRED === Code_Store::check( $store_email, $wrong ) && Code_Store::EXPIRED === Code_Store::check( $store_email, $code ) );

/* ── Throttle and staff ───────────────────────────────────────── */
WP_CLI::log( 'Throttle and staff' );
$check( 'fresh address: no wait', 0 === Throttle::wait( $store_email ) );
Throttle::record( $store_email );
$check( 'after a send: about a minute', Throttle::wait( $store_email ) > 50 && Throttle::wait( $store_email ) <= Throttle::COOLDOWN );
Throttle::reset( $store_email );
$check( 'staff: not a buyer', ! Staff_Guard::is_buyer( get_userdata( $staff ) ) && ! Staff_Guard::is_buyer( get_userdata( 1 ) ) );
$check( 'customer: a buyer', Staff_Guard::is_buyer( get_userdata( $buyer ) ) );
$check( 'address normalized', $buyer_email === Customer_Resolver::normalize( '  ' . strtoupper( $buyer_email ) . ' ' ) && '' === Customer_Resolver::normalize( 'not-an-email' ) );

/* ── REST ─────────────────────────────────────────────────────── */
WP_CLI::log( 'REST' );
$routes = rest_get_server()->get_routes();
$check( 'routes registered', isset( $routes['/lcw/v1/auth/code'], $routes['/lcw/v1/auth/verify'] ) );
$post = static function ( string $route, array $params, string $nonce ) {
	$request = new WP_REST_Request( 'POST', '/lcw/v1/auth/' . $route );
	$request->set_header( 'X-WP-Nonce', $nonce );
	$request->set_body_params( $params );
	return rest_do_request( $request );
};
$nonce = wp_create_nonce( 'wp_rest' );
$check( 'bad nonce: 403, nothing sent', 403 === $post( 'code', array( 'email' => $new_email ), 'nope' )->get_status() && ! $mails );
$res = $post( 'code', array( 'email' => $new_email, 'website' => 'http://spam.example' ), $nonce );
$check( 'honeypot: 200, nothing sent', 200 === $res->get_status() && ! $mails );
$res = $post( 'code', array( 'email' => 'nope@' ), $nonce );
$check( 'invalid address: 400 with field', 400 === $res->get_status() && 'invalid' === ( $res->as_error()->get_error_data()['fields']['email'] ?? '' ) );

$res_new = $post( 'code', array( 'email' => strtoupper( $new_email ) ), $nonce );
$check( 'new address: 200, resend in 60 s', 200 === $res_new->get_status() && Throttle::COOLDOWN === ( $res_new->get_data()['resend_in'] ?? 0 ) );
$check( 'one mail to the address, code in subject', 1 === count( $mails ) && $new_email === ( (array) $mails[0]['to'] )[0] && '' !== $code_of( $mails[0] ) );
$html = (string) ( $mails[0]['message'] ?? '' );
$check( 'mail: store frame, code in body, no link that logs in', str_contains( $html, 'lc-em-' ) && str_contains( $html, $code_of( $mails[0] ) ) && ! str_contains( $html, '/auth/verify' ) );
$check( 'no account before the code is confirmed', ! email_exists( $new_email ) );
$res = $post( 'code', array( 'email' => $new_email ), $nonce );
$check( 'second request within a minute: 429 with retry_after', 429 === $res->get_status() && ( $res->as_error()->get_error_data()['retry_after'] ?? 0 ) > 0 && 1 === count( $mails ) );

$res_staff = $post( 'code', array( 'email' => $staff_email ), $nonce );
$check( 'staff: same answer, no mail', 200 === $res_staff->get_status() && $res_staff->get_data() === $res_new->get_data() && 1 === count( $mails ) );
$check( 'staff: no code to guess', 410 === $post( 'verify', array( 'email' => $staff_email, 'code' => '123456' ), $nonce )->get_status() );

$guest_order = wc_create_order();
$guest_order->set_billing_email( $new_email );
$guest_order->save();
$orders[] = $guest_order->get_id();

$good = $code_of( $mails[0] );
$bad  = '000000' === $good ? '111111' : '000000';
$res  = $post( 'verify', array( 'email' => $new_email, 'code' => $bad ), $nonce );
$check( 'wrong code: 400 lcw_code, still a guest', 400 === $res->get_status() && 'lcw_code' === $res->as_error()->get_error_code() && 0 === get_current_user_id() );
$res = $post( 'verify', array( 'email' => $new_email, 'code' => $good, 'redirect' => 'https://evil.example/' ), $nonce );
$uid = (int) email_exists( $new_email );
if ( $uid ) {
	$users[] = $uid;
}
$check( 'right code: 200, account created and signed in', 200 === $res->get_status() && $uid > 0 && get_current_user_id() === $uid, wp_json_encode( $res->get_data() ) );
$check( 'new account is a customer', $uid && in_array( 'customer', (array) get_userdata( $uid )->roles, true ) );
$check( 'foreign redirect replaced by the account page', ! str_contains( (string) ( $res->get_data()['redirect'] ?? '' ), 'evil.example' ) );
$check( 'guest order with the address moved into the account', $uid && $uid === wc_get_order( $guest_order->get_id() )->get_customer_id() );
$welcome = array_filter( $mails, static fn( $m ) => str_contains( (string) $m['message'], 'Пароль не нужен' ) );
$check( 'welcome letter: no password, code login', 1 === count( $welcome ) && ! str_contains( (string) current( $welcome )['message'], 'Задать пароль' ) );
$check( 'signed in: endpoints refuse (409)', 409 === $post( 'code', array( 'email' => $new_email ), wp_create_nonce( 'wp_rest' ) )->get_status() );
wp_set_current_user( 0 );
$nonce = wp_create_nonce( 'wp_rest' );
$check( 'used code does not sign in again', 410 === $post( 'verify', array( 'email' => $new_email, 'code' => $good ), $nonce )->get_status() );

// Existing buyer: the same account, no new one.
$mails = array();
$post( 'code', array( 'email' => $buyer_email ), $nonce );
$res = $post( 'verify', array( 'email' => $buyer_email, 'code' => $mails ? $code_of( $mails[0] ) : '' ), $nonce );
$check( 'existing buyer: signed into their account', 200 === $res->get_status() && get_current_user_id() === $buyer );
wp_set_current_user( 0 );

/* ── Passwords off for buyers ─────────────────────────────────── */
WP_CLI::log( 'Passwords' );
$auth = wp_authenticate( "lc_otp_buyer_{$rid}", 'Buyer-pass-123' );
$check( 'buyer password refused', is_wp_error( $auth ) && 'lcw_passwordless' === $auth->get_error_code() );
$check( 'buyer: no password reset', false === apply_filters( 'allow_password_reset', true, $buyer ) );
$check( 'staff: password reset untouched', true === apply_filters( 'allow_password_reset', true, $staff ) );
$check( 'no «create account» at checkout', 'no' === get_option( 'woocommerce_enable_signup_and_login_from_checkout' ) );
$reg = apply_filters( 'woocommerce_process_registration_errors', new WP_Error(), 'x', 'y', 'z@example.test' );
$check( 'WooCommerce registration form refused', $reg instanceof WP_Error && $reg->has_errors() );

/* ── Profile form ─────────────────────────────────────────────── */
WP_CLI::log( 'Profile' );
$required = apply_filters( 'woocommerce_save_account_details_required_fields', array( 'account_first_name' => 1, 'account_last_name' => 1, 'account_display_name' => 1, 'account_email' => 1 ) );
$check( 'e-mail and display name not required', array( 'account_first_name', 'account_last_name' ) === array_keys( $required ) );
$errors = new WP_Error();
$u      = (object) array( 'ID' => $buyer, 'first_name' => 'Анна', 'last_name' => 'Ли', 'display_name' => '', 'user_email' => 'hijack@example.test' );
$_POST[ Profile_Form::PHONE ] = '12';
do_action_ref_array( 'woocommerce_save_account_details_errors', array( &$errors, &$u ) );
$check( 'posted e-mail ignored', ! isset( $u->user_email ) );
$check( 'display name from first and last name', 'Анна Ли' === $u->display_name );
$check( 'bad phone: error', $errors->has_errors() );
$_POST[ Profile_Form::PHONE ] = '+375 29 123-45-67';
Profile_Form::save_phone( $buyer );
unset( $_POST[ Profile_Form::PHONE ] );
$check( 'phone saved as billing phone', '+375 29 123-45-67' === ( new WC_Customer( $buyer ) )->get_billing_phone() );
$located = Profile_Form::locate( WC()->plugin_path() . '/templates/' . Profile_Form::TEMPLATE, Profile_Form::TEMPLATE );
$tpl     = (string) file_get_contents( $located );
$check( 'profile template: phone, read-only e-mail, no password', str_contains( $located, 'lovecosmetics-widgets' ) && str_contains( $tpl, 'autocomplete="tel"' ) && str_contains( $tpl, 'readonly' ) && ! str_contains( $tpl, 'type="password"' ) );

/* ── Checkout keeps the profile ───────────────────────────────── */
WP_CLI::log( 'Checkout' );
$check( 'WooCommerce does not copy checkout into the profile', false === apply_filters( 'woocommerce_checkout_update_customer_data', true, null ) );
Profile_Fill::fill_empty( $buyer, array( 'billing_first_name' => 'Другое', 'billing_phone' => '+375 33 000-00-00', 'billing_city' => 'Минск', 'billing_address_1' => 'ул. Ленина, 1' ) );
$c = new WC_Customer( $buyer );
$check( 'filled phone kept', '+375 29 123-45-67' === $c->get_billing_phone() );
$check( 'empty fields filled once', 'Минск' === $c->get_billing_city() && 'ул. Ленина, 1' === $c->get_billing_address_1() );
Profile_Fill::fill_empty( $buyer, array( 'billing_city' => 'Брест' ) );
$check( 'filled city not overwritten', 'Минск' === ( new WC_Customer( $buyer ) )->get_billing_city() );

/* ── Account page ─────────────────────────────────────────────── */
WP_CLI::log( 'Account page' );
$page = get_page_by_path( 'lc-account-draft' );
if ( $page ) {
	\Elementor\Plugin::$instance->widgets_manager->get_widget_types();
	$html = (string) \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $page->ID );
	$check( 'guest: code form, no WooCommerce login form', str_contains( $html, 'data-lc-otp' ) && str_contains( $html, '/lcw/v1/auth/code' ) && ! str_contains( $html, 'woocommerce-form-login' ) && ! str_contains( $html, 'type="password"' ) );
} else {
	WP_CLI::log( '  (skip: lc-account-draft page not built)' );
}

/* ── Cleanup ──────────────────────────────────────────────────── */
remove_filter( 'pre_wp_mail', $catch, 10 );
foreach ( $orders as $id ) {
	$o = wc_get_order( $id );
	if ( $o ) {
		$o->delete( true );
	}
}
foreach ( array_unique( $users ) as $id ) {
	if ( $id && ! is_wp_error( $id ) ) {
		wp_delete_user( (int) $id );
	}
}
$cleanup_throttle();
if ( null === $saved_ip ) {
	unset( $_SERVER['REMOTE_ADDR'] );
} else {
	$_SERVER['REMOTE_ADDR'] = $saved_ip;
}

WP_CLI::log( sprintf( '%d passed, %d failed', $lc_passed, $lc_failed ) );
if ( $lc_failed ) {
	WP_CLI::halt( 1 );
}
