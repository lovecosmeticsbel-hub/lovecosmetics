<?php
/**
 * GET lcw/v1/evropochta/stores → [{id, city, name, hours}]: the office list for the checkout picker
 * (public, the same for everyone, cached by the browser for an hour).
 */

namespace LoveCosmetics\Widgets\Evropochta;

use LoveCosmetics\Widgets\Rest\Search_Controller;

defined( 'ABSPATH' ) || exit;

final class Stores_Controller {

	public const ROUTE = '/evropochta/stores';

	public static function register_hooks(): void {
		add_action( 'rest_api_init', array( self::class, 'register_routes' ) );
	}

	public static function register_routes(): void {
		register_rest_route(
			Search_Controller::NAMESPACE,
			self::ROUTE,
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'stores' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public static function url(): string {
		return rest_url( Search_Controller::NAMESPACE . self::ROUTE );
	}

	public static function stores(): \WP_REST_Response {
		$stores   = Stores::all();
		$response = new \WP_REST_Response( $stores );
		if ( $stores ) {
			$response->header( 'Cache-Control', 'public, max-age=3600' );
		}
		return $response;
	}
}
