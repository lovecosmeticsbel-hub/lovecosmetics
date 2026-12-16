<?php
/**
 * Signs the buyer in after a right code: the usual WordPress auth cookie (remembered, so logout,
 * expiry and «log out everywhere» work as always), the `wp_login` action other plugins listen to,
 * and the buyer's earlier guest orders with the same address moved into the account — the code
 * proved the address is theirs.
 */

namespace LoveCosmetics\Widgets\Passwordless;

defined( 'ABSPATH' ) || exit;

final class Session {

	public static function start( \WP_User $user ): void {
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true, is_ssl() );
		do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- core hook.
		wc_update_new_customer_past_orders( $user->ID );
	}
}
