<?php
/**
 * Sends the back-in-stock emails. A stock change only queues the work (Action Scheduler), so
 * saving a product or an import never waits for mail. An hourly sweep picks up products whose
 * stock was changed past WooCommerce's hooks and emails that failed. Each address gets one
 * email and leaves the list.
 */

namespace LoveCosmetics\Widgets\Stock_Alerts;

defined( 'ABSPATH' ) || exit;

final class Notifier {

	public const SEND_HOOK  = 'lcw_stock_alerts_send';
	public const SWEEP_HOOK = 'lcw_stock_alerts_sweep';
	private const GROUP     = 'lovecosmetics';
	private const BATCH     = 30;

	public static function register_hooks(): void {
		add_action( 'woocommerce_product_set_stock_status', array( self::class, 'stock_changed' ), 20, 2 );
		add_action( 'woocommerce_variation_set_stock_status', array( self::class, 'stock_changed' ), 20, 2 );
		add_action( self::SEND_HOOK, array( self::class, 'send' ) );
		add_action( self::SWEEP_HOOK, array( self::class, 'sweep' ) );
		add_action( 'init', array( self::class, 'schedule_sweep' ) );
	}

	public static function schedule_sweep(): void {
		if ( ! wp_next_scheduled( self::SWEEP_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', self::SWEEP_HOOK );
		}
	}

	public static function stock_changed( $product_id, $status ): void {
		if ( 'outofstock' !== $status && Store::emails( (int) $product_id ) ) {
			self::queue( (int) $product_id );
		}
	}

	public static function sweep(): void {
		foreach ( Store::product_ids() as $id ) {
			if ( self::is_available( wc_get_product( $id ) ) ) {
				self::queue( $id );
			}
		}
	}

	/** Emails the next batch of waiting addresses; stock is checked again, it may be gone by now. */
	public static function send( $product_id ): void {
		$product = wc_get_product( (int) $product_id );
		$mail    = WC()->mailer()->get_emails()[ Stock_Alerts::EMAIL_KEY ] ?? null;
		if ( ! self::is_available( $product ) || ! $mail instanceof Back_In_Stock_Email || ! $mail->is_enabled() ) {
			return;
		}
		$id     = $product->get_id();
		$emails = Store::emails( $id );
		$failed = false;
		foreach ( array_slice( $emails, 0, self::BATCH ) as $email ) {
			if ( Store::take( $id, $email ) && ! $mail->trigger( $email, $product ) ) {
				Store::add( $id, $email );
				$failed = true;
			}
		}
		// After a failure the rest waits for the hourly sweep instead of hammering a broken mailer.
		if ( ! $failed && count( $emails ) > self::BATCH ) {
			self::queue( $id );
		}
	}

	/** Published (a variation: with its parent), priced and in stock. */
	public static function is_available( $product ): bool {
		return $product instanceof \WC_Product && self::is_published( $product ) && $product->is_purchasable() && $product->is_in_stock();
	}

	public static function is_published( \WC_Product $product ): bool {
		$parent = $product->get_parent_id();
		return 'publish' === $product->get_status() && ( ! $product->is_type( 'variation' ) || 'publish' === get_post_status( $parent ) );
	}

	private static function queue( int $product_id ): void {
		as_enqueue_async_action( self::SEND_HOOK, array( $product_id ), self::GROUP );
	}
}
