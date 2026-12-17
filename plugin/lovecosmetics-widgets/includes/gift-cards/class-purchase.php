<?php
/**
 * The gift form posts here (works without JavaScript too): kind + sum become the matching product,
 * the gift note travels with it in the cart, and the buyer goes on to the cart or straight to checkout.
 * A bad request returns to the form with ?lc-gift-err=<code>; the widget shows the message.
 */

namespace LoveCosmetics\Widgets\Gift_Cards;

defined( 'ABSPATH' ) || exit;

final class Purchase {

	public const ACTION    = 'lc_gift_buy';
	public const ERR_PARAM = 'lc-gift-err';

	/** Error code => text for the buyer. */
	public const ERRORS = array(
		'sum'     => 'Выберите номинал сертификата.',
		'email'   => 'Укажите почту получателя — на неё придёт электронный сертификат.',
		'expired' => 'Страница устарела. Обновите её и попробуйте ещё раз.',
		'cart'    => 'Не получилось добавить сертификат в корзину. Попробуйте ещё раз.',
	);

	public static function register_hooks(): void {
		add_action( 'wp_loaded', array( self::class, 'handle' ), 15 ); // before WooCommerce's own add-to-cart handler (20).
	}

	public static function handle(): void {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST[ self::ACTION ] ) || ! function_exists( 'WC' ) ) {
			return;
		}
		$back = self::back_url();
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::ACTION ] ) ), self::ACTION ) ) {
			self::go( add_query_arg( self::ERR_PARAM, 'expired', $back ) );
		}
		$kind = sanitize_key( wp_unslash( $_POST['lc_gift_kind'] ?? '' ) );
		$id   = Catalog::product_id( $kind, absint( $_POST['lc_gift_sum'] ?? 0 ) );
		if ( ! $id ) {
			self::go( add_query_arg( self::ERR_PARAM, 'sum', $back ) );
		}
		$note = Gift_Note::from_form( $_POST, $kind );
		if ( '' !== $note->error( $kind ) ) {
			self::go( add_query_arg( self::ERR_PARAM, 'email', $back ) );
		}
		wc_load_cart();
		$added = WC()->cart->add_to_cart( $id, 1, 0, array(), array( Cart_Item::KEY => $note->to_array() ) );
		if ( ! $added ) {
			wc_clear_notices();
			self::go( add_query_arg( self::ERR_PARAM, 'cart', $back ) );
		}
		$checkout = 'checkout' === sanitize_key( wp_unslash( $_POST['lc_gift_next'] ?? '' ) );
		self::go( $checkout ? wc_get_checkout_url() : wc_get_cart_url() );
	}

	/** The page the form was on, without an old error marker. */
	private static function back_url(): string {
		$ref = wp_get_referer();
		$url = $ref ? wp_validate_redirect( $ref, home_url( '/' ) ) : home_url( '/' );
		return remove_query_arg( self::ERR_PARAM, $url ) . '#lc-gift';
	}

	private static function go( string $url ): void {
		wp_safe_redirect( $url, 303 );
		exit;
	}
}
