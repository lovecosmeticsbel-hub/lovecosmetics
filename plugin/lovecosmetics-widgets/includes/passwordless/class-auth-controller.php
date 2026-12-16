<?php
/**
 * REST endpoints of the code login (no caching, nonce of the page, honeypot `website`):
 *   POST lcw/v1/auth/code   {email}                 → {ok, resend_in}
 *   POST lcw/v1/auth/verify {email, code, redirect} → {ok, redirect}
 * Per-IP limits on both; the logic is Login_Flow.
 */

namespace LoveCosmetics\Widgets\Passwordless;

use LoveCosmetics\Widgets\Forms\Rate_Limit;
use LoveCosmetics\Widgets\Rest\Search_Controller;

defined( 'ABSPATH' ) || exit;

final class Auth_Controller {

	public const ROUTE_CODE   = '/auth/code';
	public const ROUTE_VERIFY = '/auth/verify';

	/** scope => [max, window seconds] per IP. */
	private const IP_LIMITS = array(
		'otp_send'   => array( 10, 3600 ),
		'otp_verify' => array( 30, 3600 ),
	);

	/** Login_Flow error => HTTP status. */
	private const STATUS = array(
		Login_Flow::ERR_WAIT    => 429,
		Login_Flow::ERR_BUSY    => 503,
		Login_Flow::ERR_CODE    => 400,
		Login_Flow::ERR_EXPIRED => 410,
		Login_Flow::ERR_FAILED  => 500,
	);

	public static function register_hooks(): void {
		add_action( 'rest_api_init', array( self::class, 'register_routes' ) );
	}

	public static function register_routes(): void {
		$common = array(
			'email'   => array( 'type' => 'string', 'default' => '' ),
			'website' => array( 'type' => 'string', 'default' => '' ),
		);
		register_rest_route( Search_Controller::NAMESPACE, self::ROUTE_CODE, array( 'methods' => 'POST', 'callback' => array( self::class, 'code' ), 'permission_callback' => '__return_true', 'args' => $common ) );
		register_rest_route(
			Search_Controller::NAMESPACE,
			self::ROUTE_VERIFY,
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'verify' ),
				'permission_callback' => '__return_true',
				'args'                => $common + array(
					'code'     => array( 'type' => 'string', 'default' => '' ),
					'redirect' => array( 'type' => 'string', 'default' => '' ),
				),
			)
		);
	}

	public static function url( string $route ): string {
		return rest_url( Search_Controller::NAMESPACE . $route );
	}

	/** @return \WP_REST_Response|\WP_Error */
	public static function code( \WP_REST_Request $request ) {
		$email = self::guard( $request, 'otp_send' );
		if ( is_wp_error( $email ) ) {
			return $email;
		}
		if ( '' === $email ) {
			return self::ok( array( 'resend_in' => Throttle::COOLDOWN ) ); // Honeypot: looks sent, sends nothing.
		}
		$wait = Login_Flow::request( $email );
		return is_wp_error( $wait ) ? self::flow_error( $wait ) : self::ok( array( 'resend_in' => $wait ) );
	}

	/** @return \WP_REST_Response|\WP_Error */
	public static function verify( \WP_REST_Request $request ) {
		$email = self::guard( $request, 'otp_verify' );
		if ( is_wp_error( $email ) ) {
			return $email;
		}
		$user = '' === $email ? new \WP_Error( Login_Flow::ERR_CODE ) : Login_Flow::confirm( $email, (string) $request->get_param( 'code' ) );
		if ( is_wp_error( $user ) ) {
			return self::flow_error( $user );
		}
		$fallback = (string) wc_get_page_permalink( 'myaccount' );
		$redirect = esc_url_raw( trim( (string) $request->get_param( 'redirect' ) ) );
		return self::ok( array( 'redirect' => '' !== $redirect ? wp_validate_redirect( $redirect, $fallback ) : $fallback ) );
	}

	/**
	 * Nonce, logged-out visitor, IP limit, address. '' — honeypot filled (silently ignored).
	 *
	 * @return string|\WP_Error Normalized address.
	 */
	private static function guard( \WP_REST_Request $request, string $scope ) {
		if ( ! wp_verify_nonce( (string) $request->get_header( 'x_wp_nonce' ), 'wp_rest' ) ) {
			return self::error( 'lcw_nonce', 403 );
		}
		if ( is_user_logged_in() ) {
			return self::error( 'lcw_logged_in', 409 );
		}
		if ( '' !== trim( (string) $request->get_param( 'website' ) ) ) {
			return '';
		}
		$email = Customer_Resolver::normalize( (string) $request->get_param( 'email' ) );
		if ( '' === $email ) {
			return self::error( 'lcw_invalid', 400, array( 'fields' => array( 'email' => 'invalid' ) ) );
		}
		[ $max, $window ] = self::IP_LIMITS[ $scope ];
		if ( ! Rate_Limit::hit( $scope, $max, $window ) ) {
			return self::error( 'lcw_rate', 429 );
		}
		return $email;
	}

	private static function flow_error( \WP_Error $error ): \WP_Error {
		$code = (string) $error->get_error_code();
		$data = (array) $error->get_error_data();
		return self::error( $code, self::STATUS[ $code ] ?? 400, $data );
	}

	private static function ok( array $data ): \WP_REST_Response {
		$response = new \WP_REST_Response( array( 'ok' => true ) + $data, 200 );
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	private static function error( string $code, int $status, array $extra = array() ): \WP_Error {
		return new \WP_Error( $code, $code, array( 'status' => $status ) + $extra );
	}
}
