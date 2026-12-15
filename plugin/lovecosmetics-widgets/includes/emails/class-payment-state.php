<?php
/**
 * Whether an order is really paid, for the email texts. WooCommerce sets «date paid» as soon as an
 * order reaches «В обработке», also for orders nobody paid online (here: payment after the
 * manager's call), so that date alone does not prove a payment. An order counts as paid only with
 * a transaction id from a payment service, or a paid date from an online gateway.
 */

namespace LoveCosmetics\Widgets\Emails;

use LoveCosmetics\Widgets\Checkout\Manager_Gateway;

defined( 'ABSPATH' ) || exit;

final class Payment_State {

	public const PAID        = 'paid';
	public const AFTER_CALL  = 'after_call';
	public const ON_DELIVERY = 'on_delivery';
	public const AWAITING    = 'awaiting';

	/** Gateways that take no money online: gateway id => state while not proven paid. */
	private const OFFLINE = array(
		Manager_Gateway::ID => self::AFTER_CALL,
		'cod'               => self::ON_DELIVERY,
		'bacs'              => self::AWAITING,
		'cheque'            => self::AWAITING,
	);

	/** State => wording for the buyer and the manager. */
	private const LABELS = array(
		self::PAID        => 'Оплачен',
		self::AFTER_CALL  => 'Оплата после подтверждения заказа',
		self::ON_DELIVERY => 'Оплата при получении',
		self::AWAITING    => 'Ожидает оплаты',
	);

	/** Statuses after which a «not paid yet» line is no longer news for the buyer. */
	private const CLOSED_STATUSES = array( 'completed', 'cancelled', 'refunded', 'failed' );

	public static function of( \WC_Order $order ): string {
		if ( '' !== (string) $order->get_transaction_id() ) {
			return self::PAID;
		}
		$offline = self::OFFLINE[ $order->get_payment_method() ] ?? null;
		if ( null !== $offline ) {
			return $offline;
		}
		return $order->get_date_paid() ? self::PAID : self::AWAITING;
	}

	public static function is_paid( \WC_Order $order ): bool {
		return self::PAID === self::of( $order );
	}

	public static function label( \WC_Order $order ): string {
		return self::LABELS[ self::of( $order ) ];
	}

	/** Payment line of the summary: method, plus the state while the order is open (always for the manager). */
	public static function summary( \WC_Order $order, bool $for_manager ): string {
		$method = trim( wp_strip_all_tags( (string) $order->get_payment_method_title() ) );
		$show   = $for_manager || self::is_paid( $order ) || ! $order->has_status( self::CLOSED_STATUSES );
		$parts  = array_filter( array( $method, $show ? self::label( $order ) : '' ) );
		return implode( ' · ', array_unique( $parts ) );
	}
}
