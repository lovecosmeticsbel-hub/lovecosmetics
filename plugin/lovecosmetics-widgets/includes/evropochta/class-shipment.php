<?php
/**
 * The order's Европочта parcel: create it (track number, status and price saved on the order, track
 * number sent to the buyer), refresh its status, cancel it (only while «Заявка создана»), get a label.
 */

namespace LoveCosmetics\Widgets\Evropochta;

defined( 'ABSPATH' ) || exit;

final class Shipment {

	public const META_NUMBER = '_lc_ep_number';
	public const META_STATUS = '_lc_ep_status';
	public const META_CODE   = '_lc_ep_status_code';
	public const META_PRICE  = '_lc_ep_price';

	public const STATUS_CREATED   = 0;
	public const STATUS_CANCELLED = 99;

	/** Label kinds => API path prefix. */
	public const LABELS = array(
		'a5'      => '/label/address/',
		'thermal' => '/label/thermal/',
	);

	public static function number( \WC_Order $order ): string {
		return (string) $order->get_meta( self::META_NUMBER );
	}

	public static function status_code( \WC_Order $order ): ?int {
		$code = $order->get_meta( self::META_CODE );
		return '' === $code ? null : (int) $code;
	}

	public static function can_create( \WC_Order $order ): bool {
		return '' === self::number( $order ) || self::STATUS_CANCELLED === self::status_code( $order );
	}

	public static function can_cancel( \WC_Order $order ): bool {
		return '' !== self::number( $order ) && self::STATUS_CREATED === self::status_code( $order );
	}

	/** @return true|\WP_Error */
	public static function create( \WC_Order $order ) {
		if ( ! self::can_create( $order ) ) {
			return new \WP_Error( 'lc_ep_exists', __( 'Отправление уже создано.', 'lovecosmetics-widgets' ) );
		}
		$payload = Payload::from_order( $order );
		if ( is_wp_error( $payload ) ) {
			return $payload;
		}
		$answer = Client::json( 'POST', '/postal/create', $payload );
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
		$number = (string) ( $answer['number'] ?? '' );
		if ( '' === $number ) {
			return new \WP_Error( 'lc_ep_answer', __( 'Европочта не вернула трек-номер.', 'lovecosmetics-widgets' ) );
		}
		$order->update_meta_data( self::META_NUMBER, $number );
		$order->update_meta_data( self::META_PRICE, (string) ( $answer['full_price'] ?? '' ) );
		self::save_status( $order, $answer['status'] ?? array() );
		/* translators: 1: track number, 2: price */
		$order->add_order_note( sprintf( __( 'Европочта: создано отправление %1$s, стоимость %2$s.', 'lovecosmetics-widgets' ), $number, (string) ( $answer['full_price'] ?? '—' ) ) );
		if ( Settings::notify_buyer() ) {
			/* translators: %s track number */
			$order->add_order_note( sprintf( __( 'Заказ передан в Европочту. Трек-номер: %s. Отследить посылку можно на сайте evropochta.by.', 'lovecosmetics-widgets' ), $number ), 1 );
		}
		$order->save();
		return true;
	}

	/** @return true|\WP_Error */
	public static function refresh( \WC_Order $order ) {
		$answer = self::call( $order, 'GET', '' );
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
		self::save_status( $order, $answer['status'] ?? array() );
		$order->save();
		return true;
	}

	/** @return true|\WP_Error */
	public static function cancel( \WC_Order $order ) {
		if ( ! self::can_cancel( $order ) ) {
			return new \WP_Error( 'lc_ep_cancel', __( 'Отменить можно только отправление в статусе «Заявка создана».', 'lovecosmetics-widgets' ) );
		}
		$answer = self::call( $order, 'POST', '/cancel' );
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
		self::save_status( $order, $answer['status'] ?? array( 'value' => self::STATUS_CANCELLED, 'name' => __( 'Отменено', 'lovecosmetics-widgets' ) ) );
		/* translators: %s track number */
		$order->add_order_note( sprintf( __( 'Европочта: отправление %s отменено.', 'lovecosmetics-widgets' ), self::number( $order ) ) );
		$order->save();
		return true;
	}

	/** @return array{body:string, type:string}|\WP_Error */
	public static function label( \WC_Order $order, string $kind ) {
		$number = self::number( $order );
		if ( '' === $number || ! isset( self::LABELS[ $kind ] ) ) {
			return new \WP_Error( 'lc_ep_label', __( 'Нет отправления для ярлыка.', 'lovecosmetics-widgets' ) );
		}
		return Client::file( self::LABELS[ $kind ] . rawurlencode( $number ) );
	}

	/** @return array|\WP_Error */
	private static function call( \WC_Order $order, string $method, string $suffix ) {
		$number = self::number( $order );
		if ( '' === $number ) {
			return new \WP_Error( 'lc_ep_none', __( 'Отправление ещё не создано.', 'lovecosmetics-widgets' ) );
		}
		return Client::json( $method, '/postal/' . rawurlencode( $number ) . $suffix, 'POST' === $method ? array() : null );
	}

	private static function save_status( \WC_Order $order, $status ): void {
		$status = is_array( $status ) ? $status : array();
		$order->update_meta_data( self::META_CODE, (string) (int) ( $status['value'] ?? 0 ) );
		$order->update_meta_data( self::META_STATUS, (string) ( $status['name'] ?? '' ) );
	}
}
