<?php
/**
 * The buyer's Европочта office in Telegram order messages (plugin «Notify Bot for WooCommerce»):
 * the variable {evropochta.full_address} for its message template. The bot reads only the order's
 * own meta, while the office is kept on the shipping line. Also lists the variables next to the
 * template field (WooCommerce → Настройки → Telegram bot → message): the bot has no such list.
 */

namespace LoveCosmetics\Widgets\Evropochta;

defined( 'ABSPATH' ) || exit;

final class Telegram_Variable {

	public const NAME            = 'evropochta.full_address';
	private const TEMPLATE_FIELD = 'wootb_setting_template';

	/** Variables of the bot itself (its WooCommerceAdaptor), for the hint. */
	private const BOT_VARIABLES = array(
		'order.id', 'order.icon', 'order.status', 'order.status_tag', 'order.date_created', 'order.edit_url', 'order.notes', 'order.source',
		'products', 'total', 'shipping.method_title', 'shipping.total', 'payment.method_title', 'customer.is_old', 'customer.order_count',
		'billing.first_name', 'billing.last_name', 'billing.phone', 'billing.email', 'billing.state', 'billing.city', 'billing.address_1', 'billing.address_2', 'billing.postcode',
	);

	public static function register_hooks(): void {
		add_filter( 'wootb_message_interpolate', array( self::class, 'add' ), 10, 2 );
		add_filter( 'woocommerce_get_settings_wootb', array( self::class, 'describe' ) );
	}

	/**
	 * Always sets the variable: the bot may fill an unknown one with the value of the previous variable.
	 *
	 * @param mixed $values Variable => value.
	 * @param mixed $order_id
	 * @return mixed
	 */
	public static function add( $values, $order_id ) {
		if ( is_array( $values ) ) {
			$order                = wc_get_order( $order_id );
			$values[ self::NAME ] = $order instanceof \WC_Order ? self::value( $order ) : '';
		}
		return $values;
	}

	/** Number, city and address of the buyer's office as saved on the order; '' = none or another delivery. */
	public static function value( \WC_Order $order ): string {
		$office = trim( Store_Choice::order_office( $order ) );
		// Telegram's HTML mode rejects the whole message because of a bare <, > or &.
		return htmlspecialchars( wp_strip_all_tags( $office ), ENT_NOQUOTES, 'UTF-8', false );
	}

	/**
	 * @param mixed $settings Fields of the bot's current settings section.
	 * @return mixed
	 */
	public static function describe( $settings ) {
		if ( ! is_array( $settings ) ) {
			return $settings;
		}
		foreach ( $settings as &$field ) {
			if ( self::TEMPLATE_FIELD === ( $field['id'] ?? '' ) ) {
				$field['desc'] = trim( ( $field['desc'] ?? '' ) . ' ' . self::hint() );
			}
		}
		return $settings;
	}

	private static function hint(): string {
		$codes = implode( ' ', array_map( static fn( $name ) => '<code>{' . $name . '}</code>', self::BOT_VARIABLES ) );
		return '<strong>' . esc_html__( 'Доступные переменные', 'lovecosmetics-widgets' ) . '</strong><br><code>{' . self::NAME . '}</code> — '
			. esc_html__( 'отделение Европочты, выбранное покупателем: номер, город и адрес. При другой доставке пусто.', 'lovecosmetics-widgets' )
			. '<br>' . $codes;
	}
}
