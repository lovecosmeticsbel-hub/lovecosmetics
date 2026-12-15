<?php
/**
 * Payment method "LC: оплата после звонка менеджера": the order is placed without paying, waits
 * "on hold" (WooCommerce then mails the shop its "new order" letter), and a manager calls the
 * buyer to agree how to pay. A stand-in until online payment is connected: switch it off in
 * WooCommerce → Настройки → Платежи then.
 */

namespace LoveCosmetics\Widgets\Checkout;

defined( 'ABSPATH' ) || exit;

class Manager_Gateway extends \WC_Payment_Gateway {

	public const ID = 'lc_manager';

	public function __construct() {
		$this->id                 = self::ID;
		$this->method_title       = __( 'LC: оплата после звонка менеджера', 'lovecosmetics-widgets' );
		$this->method_description = __( 'Заказ оформляется без оплаты и ждёт звонка: менеджер подтверждает его и говорит покупателю, как оплатить. Статус заказа — «На удержании».', 'lovecosmetics-widgets' );
		$this->has_fields         = false;
		$this->supports           = array( 'products' );
		$this->init_form_fields();
		$this->init_settings();
		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );
		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'     => array(
				'title'   => __( 'Включить', 'lovecosmetics-widgets' ),
				'type'    => 'checkbox',
				'label'   => __( 'Принимать заказы с оплатой после звонка менеджера', 'lovecosmetics-widgets' ),
				'default' => 'yes',
			),
			'title'       => array(
				'title'   => __( 'Название', 'lovecosmetics-widgets' ),
				'type'    => 'text',
				'default' => __( 'Оплата после подтверждения заказа', 'lovecosmetics-widgets' ),
			),
			'description' => array(
				'title'   => __( 'Описание', 'lovecosmetics-widgets' ),
				'type'    => 'textarea',
				'default' => __( 'Менеджер свяжется с вами, подтвердит заказ и подскажет, как оплатить.', 'lovecosmetics-widgets' ),
			),
		);
	}

	/**
	 * The buyer cannot pick a method (payment step hidden): this one is marked chosen among the
	 * available ones, when it is on; otherwise WooCommerce's own choice stays.
	 *
	 * @param \WC_Payment_Gateway[] $available
	 */
	public static function preselect( array $available ): void {
		if ( ! isset( $available[ self::ID ] ) ) {
			return;
		}
		foreach ( $available as $id => $gateway ) {
			$gateway->chosen = self::ID === $id;
		}
		if ( WC()->session ) {
			WC()->session->set( 'chosen_payment_method', self::ID );
		}
	}

	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return array( 'result' => 'failure' );
		}
		$order->update_status( 'on-hold', __( 'Ждёт звонка менеджера: способ оплаты согласуют с покупателем.', 'lovecosmetics-widgets' ) );
		wc_reduce_stock_levels( $order_id );
		WC()->cart->empty_cart();
		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}
}
