<?php
/**
 * The buyer behind a confirmed address: the existing account, or a new one created by WooCommerce
 * (username from the address, a random password nobody uses, the «Добро пожаловать» email).
 * Called only after the code is right, so no account appears for an unconfirmed address.
 */

namespace LoveCosmetics\Widgets\Passwordless;

defined( 'ABSPATH' ) || exit;

final class Customer_Resolver {

	/** Trimmed, lower-case, valid address or ''. */
	public static function normalize( string $email ): string {
		$email = strtolower( trim( sanitize_email( $email ) ) );
		return is_email( $email ) ? $email : '';
	}

	/** Existing account (may be staff — the caller checks), or null. */
	public static function find( string $email ): ?\WP_User {
		$user = get_user_by( 'email', $email );
		return $user instanceof \WP_User ? $user : null;
	}

	/** @return \WP_User|\WP_Error */
	public static function resolve( string $email ) {
		$user = self::find( $email );
		if ( $user ) {
			return Staff_Guard::is_buyer( $user ) ? $user : new \WP_Error( 'lcw_staff' );
		}
		$id = wc_create_new_customer( $email, '', wp_generate_password( 32, true, true ) );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$user = get_user_by( 'id', $id );
		return $user instanceof \WP_User ? $user : new \WP_Error( 'lcw_create' );
	}
}
