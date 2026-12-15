<?php
/**
 * Browser side of GA4: the Google tag (gtag.js, one copy, async, with the Measurement ID from the
 * settings), assets/js/analytics.js with this page's events, and the JSON blocks the script reads:
 * - #lcw-ga-queue: cart events, refreshed with WooCommerce cart fragments;
 * - #lcw-ga-checkout: Checkout_Data, refreshed with the order review.
 * A product card carries its GA4 item in data-lc-item (for view_item_list, select_item, add_to_wishlist).
 */

namespace LoveCosmetics\Widgets\Analytics;

defined( 'ABSPATH' ) || exit;

final class Tag {

	public const GTAG_HANDLE   = 'lcw-gtag';
	public const SCRIPT_HANDLE = 'lcw-analytics';
	public const QUEUE_ID      = 'lcw-ga-queue';
	public const CHECKOUT_ID   = 'lcw-ga-checkout';

	public static function register_hooks(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ), 5 );
		add_action( 'wp_footer', array( self::class, 'footer' ), 5 );
		add_filter( 'woocommerce_add_to_cart_fragments', array( self::class, 'cart_fragments' ) );
		add_filter( 'woocommerce_update_order_review_fragments', array( self::class, 'checkout_fragments' ) );
		add_filter( 'lcw/card/item_attr', array( self::class, 'card_attr' ), 10, 3 );
	}

	public static function enqueue(): void {
		if ( ! Tracker::is_active() ) {
			return;
		}
		$settings = Settings::all();
		$id       = $settings['measurement_id'];
		$config   = $settings['debug'] ? array( 'debug_mode' => true ) : new \stdClass();

		wp_enqueue_script( self::GTAG_HANDLE, 'https://www.googletagmanager.com/gtag/js?id=' . rawurlencode( $id ), array(), null, array( 'strategy' => 'async', 'in_footer' => false ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google serves the current tag.
		wp_add_inline_script(
			self::GTAG_HANDLE,
			sprintf(
				"window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',%s,%s);",
				wp_json_encode( $id ),
				wp_json_encode( $config )
			),
			'before'
		);
		wp_enqueue_script( self::SCRIPT_HANDLE, LCW_URL . 'assets/js/analytics.js', array( 'jquery' ), LCW_VERSION, true );
	}

	/** Page events are collected late: the catalog reports its search while the page renders. */
	public static function footer(): void {
		if ( ! Tracker::is_active() || ! wp_script_is( self::SCRIPT_HANDLE, 'enqueued' ) ) {
			return;
		}
		$data = array(
			'events'   => Page_Events::current(),
			'currency' => Item_Data::currency(),
			'product' => Page_Events::product(),
			'queueId' => self::QUEUE_ID,
			'checkId' => self::CHECKOUT_ID,
		);
		wp_add_inline_script( self::SCRIPT_HANDLE, 'window.lcwGa=' . self::json( $data ) . ';', 'before' );
		echo self::json_block( self::QUEUE_ID, array() ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON encoded for a script element.
		if ( is_checkout() && ! is_wc_endpoint_url() ) {
			echo self::json_block( self::CHECKOUT_ID, Checkout_Data::current() ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	public static function cart_fragments( array $fragments ): array {
		if ( Tracker::is_active() ) {
			$fragments[ 'script#' . self::QUEUE_ID ] = self::json_block( self::QUEUE_ID, Event_Queue::take() );
		}
		return $fragments;
	}

	public static function checkout_fragments( array $fragments ): array {
		if ( Tracker::is_active() ) {
			$fragments[ 'script#' . self::CHECKOUT_ID ] = self::json_block( self::CHECKOUT_ID, Checkout_Data::current() );
		}
		return $fragments;
	}

	/** data-lc-item attribute of a product card (leading space), or '' when nothing is tracked. */
	public static function card_attr( string $attr, \WC_Product $product, string $list_name = '' ): string {
		if ( ! Tracker::is_active() ) {
			return $attr;
		}
		$item = Item_Data::from_product( $product );
		unset( $item['quantity'] );
		if ( '' !== $list_name ) {
			$item['item_list_name'] = $list_name;
		}
		return ' data-lc-item="' . esc_attr( (string) wp_json_encode( $item, JSON_UNESCAPED_UNICODE ) ) . '"';
	}

	private static function json_block( string $id, array $data ): string {
		return sprintf( '<script type="application/json" id="%1$s">%2$s</script>', esc_attr( $id ), self::json( $data ) );
	}

	/** JSON safe inside <script>: <, >, & and quotes are escaped. */
	private static function json( $data ): string {
		return (string) wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE );
	}
}
