<?php
/**
 * The two steps of the code login, without HTTP:
 * request() — a code to an address (a buyer, or an address with no account yet); staff get
 *             nothing, yet the answer and the waiting time are the same, so the form does not
 *             tell whose address it is;
 * confirm() — a right code signs the buyer in, creating the account on the first login.
 */

namespace LoveCosmetics\Widgets\Passwordless;

defined( 'ABSPATH' ) || exit;

final class Login_Flow {

	public const ERR_WAIT    = 'lcw_wait';
	public const ERR_BUSY    = 'lcw_busy';
	public const ERR_CODE    = 'lcw_code';
	public const ERR_EXPIRED = 'lcw_expired';
	public const ERR_FAILED  = 'lcw_failed';

	/** @return int|\WP_Error Seconds until another code may be asked for. */
	public static function request( string $email ) {
		$wait = Throttle::wait( $email );
		if ( $wait > 0 ) {
			return new \WP_Error( self::ERR_WAIT, '', array( 'retry_after' => $wait ) );
		}
		if ( ! Throttle::site_allows() ) {
			return new \WP_Error( self::ERR_BUSY );
		}
		Throttle::record( $email );

		$user = Customer_Resolver::find( $email );
		if ( ! $user || Staff_Guard::is_buyer( $user ) ) {
			self::send( $email, Code_Store::issue( $email ) );
		}
		return Throttle::COOLDOWN;
	}

	/** @return \WP_User|\WP_Error The signed-in buyer. */
	public static function confirm( string $email, string $code ) {
		$state = Code_Store::check( $email, $code );
		if ( Code_Store::OK !== $state ) {
			return new \WP_Error( Code_Store::INVALID === $state ? self::ERR_CODE : self::ERR_EXPIRED );
		}
		$user = Customer_Resolver::resolve( $email );
		if ( is_wp_error( $user ) ) {
			return new \WP_Error( self::ERR_FAILED );
		}
		Throttle::reset( $email );
		Session::start( $user );
		return $user;
	}

	private static function send( string $email, string $code ): void {
		$mail = WC()->mailer()->emails['LC_Login_Code'] ?? null;
		if ( ! $mail instanceof Code_Email || ! $mail->trigger( $email, $code ) ) {
			wc_get_logger()->warning( 'Login code email was not sent.', array( 'source' => 'lc-mail' ) );
		}
	}
}
