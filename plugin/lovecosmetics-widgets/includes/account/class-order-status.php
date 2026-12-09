<?php
/**
 * Order status pill: WooCommerce status → tone of the LC palette (see widgets/account/style.css,
 * .lc-status--*). Unknown statuses (added by plugins) get the neutral "wait" tone.
 */

namespace LoveCosmetics\Widgets\Account;

defined( 'ABSPATH' ) || exit;

final class Order_Status {

	public const FALLBACK = 'wait';

	/** Every tone is styled with palette tokens only. */
	public const TONES = array( 'done', 'active', 'wait', 'muted' );

	private const MAP = array(
		'completed'      => 'done',
		'processing'     => 'active',
		'on-hold'        => 'wait',
		'pending'        => 'wait',
		'checkout-draft' => 'wait',
		'cancelled'      => 'muted',
		'failed'         => 'muted',
		'refunded'       => 'muted',
	);

	public static function tone( string $status ): string {
		$status = str_starts_with( $status, 'wc-' ) ? substr( $status, 3 ) : $status;
		return self::MAP[ $status ] ?? self::FALLBACK;
	}

	public static function pill( \WC_Order $order ): string {
		return sprintf(
			'<span class="lc-status lc-status--%1$s">%2$s</span>',
			esc_attr( self::tone( $order->get_status() ) ),
			esc_html( wc_get_order_status_name( $order->get_status() ) )
		);
	}
}
