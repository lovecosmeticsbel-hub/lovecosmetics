<?php
/**
 * REST endpoint for the «LC Контакты» form: POST lcw/v1/contact
 * {name, contact, message, website, post_id, widget_id}.
 * Checks the REST nonce, a honeypot (`website`), the fields, then a per-IP limit; mails the
 * message to the recipient set in the widget and fires `lcw_contact_form_sent`.
 * Submissions are never stored.
 */

namespace LoveCosmetics\Widgets\Forms;

use LoveCosmetics\Widgets\Rest\Search_Controller;

defined( 'ABSPATH' ) || exit;

final class Contact_Controller {

	public const ROUTE  = '/contact';
	public const WIDGET = 'lc-contacts';

	private const RATE_SCOPE  = 'contact';
	private const RATE_MAX    = 5;
	private const RATE_WINDOW = 600;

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
					'name'      => array( 'type' => 'string', 'default' => '' ),
					'contact'   => array( 'type' => 'string', 'default' => '' ),
					'message'   => array( 'type' => 'string', 'default' => '' ),
					'website'   => array( 'type' => 'string', 'default' => '' ),
					'post_id'   => array( 'type' => 'integer', 'default' => 0 ),
					'widget_id' => array( 'type' => 'string', 'default' => '' ),
				),
			)
		);
	}

	public static function url(): string {
		return rest_url( Search_Controller::NAMESPACE . self::ROUTE );
	}

	/** @return \WP_REST_Response|\WP_Error */
	public static function handle( \WP_REST_Request $request ) {
		if ( ! wp_verify_nonce( (string) $request->get_header( 'x_wp_nonce' ), 'wp_rest' ) ) {
			return self::error( 'lcw_nonce', 403 );
		}
		if ( '' !== trim( (string) $request->get_param( 'website' ) ) ) {
			return self::ok(); // Honeypot: pretend success, send nothing.
		}
		$checked = Contact_Validator::validate( $request->get_params() );
		if ( $checked['errors'] ) {
			return self::error( 'lcw_invalid', 400, array( 'fields' => $checked['errors'] ) );
		}
		if ( ! Rate_Limit::hit( self::RATE_SCOPE, self::RATE_MAX, self::RATE_WINDOW ) ) {
			return self::error( 'lcw_rate', 429 );
		}

		$post_id    = absint( $request->get_param( 'post_id' ) );
		$settings   = Form_Settings::for_widget( $post_id, sanitize_key( (string) $request->get_param( 'widget_id' ) ), self::WIDGET );
		$recipients = Contact_Mail::recipients( (string) ( $settings['recipient'] ?? '' ) );
		$page_url   = $post_id && 'publish' === get_post_status( $post_id ) ? (string) get_permalink( $post_id ) : '';

		if ( ! Contact_Mail::send( $checked['data'], $recipients, (string) ( $settings['mail_subject'] ?? '' ), $page_url ) ) {
			return self::error( 'lcw_mail', 500 );
		}
		do_action( 'lcw_contact_form_sent', $checked['data'] );
		return self::ok();
	}

	private static function ok(): \WP_REST_Response {
		return new \WP_REST_Response( array( 'ok' => true ), 200 );
	}

	private static function error( string $code, int $status, array $extra = array() ): \WP_Error {
		return new \WP_Error( $code, $code, array( 'status' => $status ) + $extra );
	}
}
