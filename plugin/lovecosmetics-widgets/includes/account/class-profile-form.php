<?php
/**
 * «Профиль» in My account: first name, last name and phone; the e-mail is shown, not edited
 * (it is the login, a change needs a code to the new address — not here). No password block:
 * buyers sign in with a code. WooCommerce's save handler still does the work; this class swaps
 * the template, adds the phone and makes sure a posted e-mail or empty display name changes nothing.
 * The phone is the billing phone, so checkout fills it in.
 */

namespace LoveCosmetics\Widgets\Account;

use LoveCosmetics\Widgets\Checkout\Phone_Field;

defined( 'ABSPATH' ) || exit;

final class Profile_Form {

	public const TEMPLATE = 'myaccount/form-edit-account.php';
	public const PHONE    = 'account_phone';

	public static function register_hooks(): void {
		add_filter( 'wc_get_template', array( self::class, 'locate' ), 20, 2 );
		add_filter( 'woocommerce_save_account_details_required_fields', array( self::class, 'required_fields' ) );
		add_action( 'woocommerce_save_account_details_errors', array( self::class, 'check' ), 10, 2 );
		add_action( 'woocommerce_save_account_details', array( self::class, 'save_phone' ) );
	}

	public static function locate( $template, $name ) {
		if ( self::TEMPLATE !== $name || ! str_starts_with( wp_normalize_path( (string) $template ), wp_normalize_path( WC()->plugin_path() . '/templates/' ) ) ) {
			return $template;
		}
		$file = LCW_DIR . 'templates/woocommerce/' . self::TEMPLATE;
		return is_readable( $file ) ? $file : $template;
	}

	/** The form has no e-mail and display name inputs. */
	public static function required_fields( $fields ): array {
		$fields = (array) $fields;
		unset( $fields['account_email'], $fields['account_display_name'] );
		return $fields;
	}

	/**
	 * @param \WP_Error $errors
	 * @param \stdClass $user   What WooCommerce is about to save.
	 */
	public static function check( $errors, $user ): void {
		if ( ! is_object( $user ) || empty( $user->ID ) ) {
			return;
		}
		unset( $user->user_email ); // Never changed from this form.
		if ( '' === trim( (string) ( $user->display_name ?? '' ) ) ) {
			$name               = trim( $user->first_name . ' ' . $user->last_name );
			$user->display_name = '' !== $name ? $name : (string) get_userdata( (int) $user->ID )->display_name;
		}
		$phone = self::posted_phone();
		if ( '' !== $phone && ! Phone_Field::dialable( $phone ) && $errors instanceof \WP_Error ) {
			$errors->add( 'lcw_phone', esc_html__( 'Проверьте номер телефона, например +375 29 123-45-67.', 'lovecosmetics-widgets' ) );
		}
	}

	public static function save_phone( $user_id ): void {
		if ( ! isset( $_POST[ self::PHONE ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce checked the nonce.
			return;
		}
		$customer = new \WC_Customer( (int) $user_id );
		$customer->set_billing_phone( self::posted_phone() );
		$customer->save();
	}

	private static function posted_phone(): string {
		return wc_clean( wp_unslash( (string) ( $_POST[ self::PHONE ] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce checked the nonce.
	}
}
