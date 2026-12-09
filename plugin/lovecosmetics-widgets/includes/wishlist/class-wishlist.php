<?php
/**
 * Built-in wishlist: the heart button on product cards (through the card filter, so a
 * wishlist plugin hooked to the same filter later can replace it), the header count badge
 * and the browser script that keeps the list (localStorage for guests, synced to user meta
 * for signed-in customers via Rest_Controller).
 */

namespace LoveCosmetics\Widgets\Wishlist;

use LoveCosmetics\Widgets\Assets;
use LoveCosmetics\Widgets\Components\Icons;

defined( 'ABSPATH' ) || exit;

final class Wishlist {

	public const HANDLE = 'lcw-wishlist';

	private static bool $config_added = false;

	public static function register_hooks(): void {
		add_action( 'init', array( self::class, 'register_assets' ), 11 );
		add_filter( 'lcw/card/wishlist_html', array( self::class, 'card_button' ), 10, 2 );
		Rest_Controller::register_hooks();
	}

	public static function register_assets(): void {
		wp_register_style( self::HANDLE, LCW_URL . 'assets/css/wishlist.css', array( Assets::CORE_HANDLE ), self::ver( 'assets/css/wishlist.css' ) );
		wp_register_script( self::HANDLE, LCW_URL . 'assets/js/wishlist.js', array(), self::ver( 'assets/js/wishlist.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		// The heart style loads in the head together with the card style (otherwise it would only arrive in the footer).
		$card = wp_styles()->query( Assets::CARD_HANDLE );
		if ( $card && ! in_array( self::HANDLE, $card->deps, true ) ) {
			$card->deps[] = self::HANDLE;
		}
	}

	/** Heart toggle for a card. Keeps HTML another integration already put in. */
	public static function card_button( $html, $product ): string {
		if ( '' !== (string) $html || ! $product instanceof \WC_Product ) {
			return (string) $html;
		}
		self::enqueue();
		return sprintf(
			'<button type="button" class="lc-card__wish lc-wish" data-lc-wish="%1$d" aria-pressed="false" aria-label="%2$s" title="%3$s">%4$s</button>',
			$product->get_id(),
			/* translators: %s: product name. */
			esc_attr( sprintf( __( 'В избранное: %s', 'lovecosmetics-widgets' ), $product->get_name() ) ),
			esc_attr__( 'В избранное', 'lovecosmetics-widgets' ),
			Icons::svg( 'heart', 'lc-ico lc-wish__ico' )
		);
	}

	/** Count badge for the header heart; the script fills it in and shows it when the list is not empty. */
	public static function count_badge(): string {
		self::enqueue();
		return '<span class="lc-wish-count" data-lc-wish-count hidden></span>';
	}

	/** Enqueues the script/style once and passes it the REST routes and, for customers, their saved list. */
	public static function enqueue(): void {
		wp_enqueue_style( self::HANDLE );
		wp_enqueue_script( self::HANDLE );
		if ( self::$config_added ) {
			return;
		}
		self::$config_added = true;
		$user   = get_current_user_id();
		$config = array(
			'cards'  => esc_url_raw( rest_url( Rest_Controller::NAMESPACE . '/wishlist/cards' ) ),
			'sync'   => esc_url_raw( rest_url( Rest_Controller::NAMESPACE . '/wishlist' ) ),
			'nonce'  => $user ? wp_create_nonce( 'wp_rest' ) : '',
			'user'   => $user > 0,
			'ids'    => Store::get( $user ),
		);
		wp_add_inline_script( self::HANDLE, 'window.lcwWishlist=' . wp_json_encode( $config ) . ';', 'before' );
	}

	private static function ver( string $relative ): string {
		$file = LCW_DIR . $relative;
		return ( defined( 'WP_DEBUG' ) && WP_DEBUG && is_readable( $file ) ) ? (string) filemtime( $file ) : LCW_VERSION;
	}
}
