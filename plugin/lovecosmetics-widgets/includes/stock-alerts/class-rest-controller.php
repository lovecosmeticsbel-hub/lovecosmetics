<?php
/**
 * POST lcw/v1/stock-alert {product_id, email, website} — wait for a sold-out product.
 * A signed-in buyer (cookie + X-WP-Nonce, checked by WordPress) is subscribed with the account's
 * address whatever `email` says; a guest sends the address. No nonce is asked of guests: it
 * protects nothing without a session and would expire in cached pages. `website` is a honeypot.
 * The answer is the same whether or not the address was already on the list.
 */

namespace LoveCosmetics\Widgets\Stock_Alerts;

use LoveCosmetics\Widgets\Forms\Rate_Limit;
use LoveCosmetics\Widgets\Newsletter\Subscription;
use LoveCosmetics\Widgets\Rest\Search_Controller;

defined( 'ABSPATH' ) || exit;

final class Rest_Controller {

	public const ROUTE      = '/stock-alert';
	public const IP_SCOPE   = 'stock_alert';
	private const IP_MAX    = 30;
	private const IP_WINDOW = HOUR_IN_SECONDS;

	public static function register_hooks(): void {
		add_action( 'rest_api_init', array( self::class, 'register_routes' ) );
	}

	public static function register_routes(): void {
		register_rest_route(
			Search_Controller::NAMESPACE,
			self::ROUTE,
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'handle' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'product_id' => array( 'type' => 'integer', 'required' => true ),
					'email'      => array( 'type' => 'string', 'default' => '' ),
					'website'    => array( 'type' => 'string', 'default' => '' ),
				),
			)
		);
	}

	public static function url(): string {
		return rest_url( Search_Controller::NAMESPACE . self::ROUTE );
	}

	/** @return \WP_REST_Response|\WP_Error */
	public static function handle( \WP_REST_Request $request ) {
		if ( '' !== trim( (string) $request['website'] ) ) {
			return new \WP_REST_Response( array( 'ok' => true ) ); // Honeypot: pretend success.
		}
		$email = Subscription::email( is_user_logged_in() ? wp_get_current_user()->user_email : (string) $request['email'] );
		if ( '' === $email ) {
			return self::error( 'lcw_email', 400 );
		}
		$product = wc_get_product( (int) $request['product_id'] );
		if ( ! $product instanceof \WC_Product || ! Notifier::is_published( $product ) ) {
			return self::error( 'lcw_product', 404 );
		}
		if ( $product->is_in_stock() ) {
			return self::error( 'lcw_in_stock', 409 );
		}
		if ( ! Rate_Limit::hit( self::IP_SCOPE, self::IP_MAX, self::IP_WINDOW ) ) {
			return self::error( 'lcw_rate', 429 );
		}
		return Store::add( $product->get_id(), $email )
			? new \WP_REST_Response( array( 'ok' => true ) )
			: self::error( 'lcw_save', 500 );
	}

	private static function error( string $code, int $status ): \WP_Error {
		return new \WP_Error( $code, $code, array( 'status' => $status ) );
	}
}
