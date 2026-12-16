<?php
/**
 * Who uses the code login: buyers only. Anyone with another role or with editing or shop rights
 * keeps the password login of wp-login.php and never gets a code.
 */

namespace LoveCosmetics\Widgets\Passwordless;

defined( 'ABSPATH' ) || exit;

final class Staff_Guard {

	private const BUYER_ROLES = array( 'customer', 'subscriber' );

	private const STAFF_CAPS = array( 'edit_posts', 'manage_woocommerce', 'manage_options' );

	public static function is_buyer( \WP_User $user ): bool {
		if ( array_diff( (array) $user->roles, self::BUYER_ROLES ) ) {
			return false;
		}
		foreach ( self::STAFF_CAPS as $cap ) {
			if ( user_can( $user, $cap ) ) {
				return false;
			}
		}
		return true;
	}
}
