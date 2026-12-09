<?php
/**
 * In the LC checkout WooCommerce prints three of its templates from this plugin: the page layout
 * (numbered steps + summary), the order summary and the payment methods. Fields, validation,
 * totals, gateways and order creation stay WooCommerce's. A theme override of these templates
 * still wins outside the LC checkout.
 */

namespace LoveCosmetics\Widgets\Checkout;

defined( 'ABSPATH' ) || exit;

final class Templates {

	/** WooCommerce template => plugin file under templates/woocommerce/. */
	private const OVERRIDES = array(
		'checkout/form-checkout.php' => 'checkout/form-checkout.php',
		'checkout/review-order.php'  => 'checkout/review-order.php',
		'checkout/payment.php'       => 'checkout/payment.php',
	);

	public static function register_hooks(): void {
		// wc_get_template, not woocommerce_locate_template: WooCommerce caches located paths
		// (also in a persistent object cache), this filter runs on every render.
		add_filter( 'wc_get_template', array( self::class, 'locate' ), 20, 2 );
		add_filter( 'woocommerce_update_order_review_fragments', array( self::class, 'fragments' ) );
	}

	public static function locate( $template, $name ) {
		if ( ! isset( self::OVERRIDES[ $name ] ) || ! Context::active() ) {
			return $template;
		}
		$file = LCW_DIR . 'templates/woocommerce/' . self::OVERRIDES[ $name ];
		return is_readable( $file ) ? $file : $template;
	}

	/**
	 * Fires a WooCommerce action without some of its default callbacks (the LC layout prints
	 * those parts itself), so what other plugins hook there still runs. Restores them after.
	 */
	public static function do_action_without( string $hook, array $callbacks, ...$args ): void {
		$removed = array();
		foreach ( $callbacks as $callback ) {
			$priority = has_action( $hook, $callback );
			if ( false !== $priority ) {
				remove_action( $hook, $callback, $priority );
				$removed[] = array( $callback, $priority );
			}
		}
		do_action( $hook, ...$args );
		foreach ( $removed as [ $callback, $priority ] ) {
			add_action( $hook, $callback, $priority );
		}
	}

	/** The delivery options live in step 2, outside the summary: refresh them with it. */
	public static function fragments( $fragments ) {
		if ( Context::active() ) {
			$fragments['.lc-co-ship'] = Shipping_Options::html();
		}
		return $fragments;
	}
}
