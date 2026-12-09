<?php
/**
 * The checkout phone: a hint under the field (the shop calls back to confirm the order) and a
 * check that the number can be dialled, in the classic checkout and in the Checkout block (Store API).
 * Whether the field is required stays WooCommerce's own setting (Customize → WooCommerce → Checkout →
 * Phone field); both checkouts follow it.
 */

namespace LoveCosmetics\Widgets\Checkout;

defined( 'ABSPATH' ) || exit;

final class Phone_Field {

	public const KEY          = 'billing_phone';
	public const DEFAULT_NOTE = 'Перезвоним, чтобы уточнить детали заказа';

	/** Digits in a number that can be dialled: «29 123-45-67» (9) up to E.164's 15. */
	private const DIGITS = array( 9, 15 );

	public static function register_hooks(): void {
		add_filter( 'woocommerce_billing_fields', array( self::class, 'decorate' ), 20 );
		add_action( 'woocommerce_after_checkout_validation', array( self::class, 'validate' ), 10, 2 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( self::class, 'validate_block' ), 10, 2 );
	}

	/** Hint and example under a required phone field. */
	public static function decorate( array $fields ): array {
		if ( empty( $fields[ self::KEY ]['required'] ) || ! ( Context::active() || is_checkout() ) ) {
			return $fields;
		}
		$fields[ self::KEY ]['placeholder'] = '+375 29 123-45-67';
		$fields[ self::KEY ]['description'] = Context::text( 'phone_note', self::DEFAULT_NOTE );
		return $fields;
	}

	public static function validate( array $data, \WP_Error $errors ): void {
		$phone = (string) ( $data[ self::KEY ] ?? '' );
		if ( '' !== $phone && ! self::dialable( $phone ) ) {
			$errors->add( self::KEY . '_invalid', self::message(), array( 'id' => self::KEY ) );
		}
	}

	/**
	 * Checkout block: the order is placed by a POST to the Store API; the phone is the billing one,
	 * or the shipping one when the buyer filled only the delivery address.
	 *
	 * @throws \Automattic\WooCommerce\StoreApi\Exceptions\RouteException Stops the order with a message.
	 */
	public static function validate_block( \WC_Order $order, \WP_REST_Request $request ): void {
		if ( 'POST' !== $request->get_method() ) {
			return;
		}
		$phone = trim( $order->get_billing_phone() ?: $order->get_shipping_phone() );
		if ( '' !== $phone && ! self::dialable( $phone ) ) {
			throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( self::KEY . '_invalid', self::message(), 400 ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in message().
		}
	}

	private static function message(): string {
		return esc_html__( 'Проверьте номер телефона: по нему мы перезвоним, например +375 29 123-45-67.', 'lovecosmetics-widgets' );
	}

	public static function dialable( string $phone ): bool {
		$digits = strlen( (string) preg_replace( '/\D/', '', $phone ) );
		return 1 === preg_match( '/^\+?[\d\s().-]+$/', trim( $phone ) ) && $digits >= self::DIGITS[0] && $digits <= self::DIGITS[1];
	}
}
