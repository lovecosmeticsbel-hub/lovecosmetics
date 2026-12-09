<?php
/**
 * A newsletter sign-up from the footer form. Nothing is stored by the plugin: the address goes
 * to the `lcw_newsletter_subscribe` action (hook a mailing service there) and, unless that is
 * turned off with the `lcw/newsletter/notify_admin` filter, to the site e-mail.
 */

namespace LoveCosmetics\Widgets\Newsletter;

defined( 'ABSPATH' ) || exit;

final class Subscription {

	/** Valid, normalised e-mail or '' when the input is not an address. */
	public static function email( string $raw ): string {
		$email = sanitize_email( trim( $raw ) );
		return is_email( $email ) ? strtolower( $email ) : '';
	}

	/** True when someone took the address: a hooked mailing service or the site e-mail. */
	public static function accept( string $email ): bool {
		$hooked = has_action( 'lcw_newsletter_subscribe' );
		do_action( 'lcw_newsletter_subscribe', $email );
		if ( ! apply_filters( 'lcw/newsletter/notify_admin', true, $email ) ) {
			return true;
		}
		return (bool) wp_mail(
			(string) get_option( 'admin_email' ),
			/* translators: %s: site name. */
			sprintf( __( 'Новая подписка на рассылку — %s', 'lovecosmetics-widgets' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
			/* translators: %s: subscriber e-mail. */
			sprintf( __( 'Подписался: %s', 'lovecosmetics-widgets' ), $email )
		) || (bool) $hooked;
	}
}
