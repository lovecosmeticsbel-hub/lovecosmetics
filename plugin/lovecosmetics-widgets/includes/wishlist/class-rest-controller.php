<?php
/**
 * Wishlist REST endpoints.
 * GET  /wp-json/lcw/v1/wishlist/cards?ids=1,2 → {ids, html}  product cards (public: guests too)
 * GET  /wp-json/lcw/v1/wishlist                → {ids}        the signed-in customer's list
 * POST /wp-json/lcw/v1/wishlist  {ids:[…]}     → {ids}        replaces that list
 * The customer's list needs a logged-in user and a valid wp_rest nonce (X-WP-Nonce).
 */

namespace LoveCosmetics\Widgets\Wishlist;

use LoveCosmetics\Widgets\Components\Product_Card;

defined( 'ABSPATH' ) || exit;

final class Rest_Controller {

	public const NAMESPACE = 'lcw/v1';

	public static function register_hooks(): void {
		add_action( 'rest_api_init', array( self::class, 'register_routes' ) );
	}

	public static function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/wishlist/cards',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( self::class, 'cards' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'ids' => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
				),
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/wishlist',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( self::class, 'read' ),
					'permission_callback' => array( self::class, 'can_edit' ),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( self::class, 'write' ),
					'permission_callback' => array( self::class, 'can_edit' ),
					'args'                => array(
						'ids' => array( 'required' => true ),
					),
				),
			)
		);
	}

	/** Own list only: a signed-in user plus a valid REST nonce. */
	public static function can_edit( \WP_REST_Request $request ) {
		if ( ! is_user_logged_in() ) {
			return new \WP_Error( 'lcw_wishlist_auth', __( 'Нужно войти в аккаунт.', 'lovecosmetics-widgets' ), array( 'status' => 401 ) );
		}
		$nonce = (string) ( $request->get_header( 'X-WP-Nonce' ) ?? '' );
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return new \WP_Error( 'lcw_wishlist_nonce', __( 'Сессия устарела, обновите страницу.', 'lovecosmetics-widgets' ), array( 'status' => 403 ) );
		}
		return true;
	}

	public static function read(): \WP_REST_Response {
		return new \WP_REST_Response( array( 'ids' => Store::get( get_current_user_id() ) ) );
	}

	public static function write( \WP_REST_Request $request ): \WP_REST_Response {
		return new \WP_REST_Response( array( 'ids' => Store::save( get_current_user_id(), $request['ids'] ) ) );
	}

	public static function cards( \WP_REST_Request $request ): \WP_REST_Response {
		$ids  = Store::sanitize_ids( (string) $request['ids'] );
		$html = '';
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( $product instanceof \WC_Product && $product->is_visible() ) {
				$html .= '<li class="lc-track__item">' . Product_Card::render( $product, array(), array( 'heading_tag' => 'h3', 'list_name' => __( 'Избранное', 'lovecosmetics-widgets' ) ) ) . '</li>';
			}
		}
		return new \WP_REST_Response( array( 'ids' => $ids, 'html' => $html ) );
	}
}
