<?php
/**
 * WooCommerce shipping method "LC: доставка по сумме заказа". Added to any shipping zone
 * like WooCommerce's own methods; the cost depends on the order sum (Tiers), and the method
 * can limit the payment methods offered with it (Payment_Rules reads that setting).
 */

namespace LoveCosmetics\Widgets\Shipping;

defined( 'ABSPATH' ) || exit;

class Tiered_Method extends \WC_Shipping_Method {

	public const ID = 'lc_tiered';

	public function __construct( $instance_id = 0 ) {
		$this->id                 = static::ID;
		$this->instance_id        = absint( $instance_id );
		$this->method_title       = $this->label();
		$this->method_description = $this->description();
		$this->supports           = array( 'shipping-zones', 'instance-settings', 'instance-settings-modal' );
		$this->init();
	}

	/** Ids of LC deliveries priced by Tiers: this method and the ones built on it. */
	public static function ids(): array {
		return array( self::ID, \LoveCosmetics\Widgets\Evropochta\Method::ID, \LoveCosmetics\Widgets\Evropochta\Courier_Method::ID );
	}

	protected function label(): string {
		return __( 'LC: доставка по сумме заказа', 'lovecosmetics-widgets' );
	}

	protected function description(): string {
		return __( 'Стоимость зависит от суммы заказа (например, 7 Br, бесплатно от 100 Br). Можно ограничить способы оплаты для этой доставки.', 'lovecosmetics-widgets' );
	}

	private function init(): void {
		$this->instance_form_fields = $this->fields();
		$this->title                = $this->get_option( 'title' );
		$this->tax_status           = $this->get_option( 'tax_status' );
		add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	protected function fields(): array {
		return array(
			'title'      => array(
				'title'   => __( 'Название', 'lovecosmetics-widgets' ),
				'type'    => 'text',
				'default' => __( 'Курьер', 'lovecosmetics-widgets' ),
			),
			'note'       => array(
				'title'       => __( 'Срок и условия', 'lovecosmetics-widgets' ),
				'type'        => 'text',
				'description' => __( 'Под названием в корзине и при оформлении, например «Завтра, 10:00–22:00».', 'lovecosmetics-widgets' ),
				'default'     => '',
			),
			'tiers'      => array(
				'title'       => __( 'Стоимость по сумме заказа', 'lovecosmetics-widgets' ),
				'type'        => 'textarea',
				'description' => __( 'По строке: «от суммы = стоимость». Например: 0 = 7 и 100 = 0 — 7 Br, бесплатно от 100 Br. Если сумма меньше первой строки, способ не показывается.', 'lovecosmetics-widgets' ),
				'default'     => "0 = 7\n100 = 0",
				'css'         => 'min-height:90px',
			),
			'payments'   => array(
				'title'       => __( 'Оплата только этими способами', 'lovecosmetics-widgets' ),
				'type'        => 'multiselect',
				'class'       => 'wc-enhanced-select',
				'description' => __( 'Пусто — доступны все способы оплаты.', 'lovecosmetics-widgets' ),
				'options'     => self::gateway_options(),
				'default'     => array(),
			),
			'pay_notice' => array(
				'title'       => __( 'Подсказка при оформлении', 'lovecosmetics-widgets' ),
				'type'        => 'text',
				'description' => __( 'Показывается над способами оплаты, если оплата ограничена. Например: «При доставке Белпочтой доступна только оплата через ЕРИП».', 'lovecosmetics-widgets' ),
				'default'     => '',
			),
			'postcode'   => array(
				'title'       => __( 'Индекс', 'lovecosmetics-widgets' ),
				'type'        => 'checkbox',
				'label'       => __( 'Спрашивать индекс при оформлении', 'lovecosmetics-widgets' ),
				'default'     => 'yes',
			),
			'city'       => array(
				'title'       => __( 'Город доставки', 'lovecosmetics-widgets' ),
				'type'        => 'text',
				'description' => __( 'Для доставки по одному городу: покупатель вводит только улицу и дом, город подставится сам. Пусто — полный адрес.', 'lovecosmetics-widgets' ),
				'default'     => '',
			),
			'tax_status' => array(
				'title'   => __( 'Налог', 'lovecosmetics-widgets' ),
				'type'    => 'select',
				'default' => 'none',
				'options' => array(
					'taxable' => __( 'Облагается', 'lovecosmetics-widgets' ),
					'none'    => _x( 'Нет', 'Tax status', 'lovecosmetics-widgets' ),
				),
			),
		);
	}

	private static function gateway_options(): array {
		$out = array();
		if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
			foreach ( WC()->payment_gateways()->payment_gateways() as $id => $gateway ) {
				$out[ $id ] = wp_strip_all_tags( $gateway->get_method_title() . ( $gateway->get_title() && $gateway->get_title() !== $gateway->get_method_title() ? ' — ' . $gateway->get_title() : '' ) );
			}
		}
		return $out;
	}

	public function tiers(): array {
		return Tiers::parse( (string) $this->get_option( 'tiers' ) );
	}

	/** The only city this delivery serves; '' = any. */
	public function city(): string {
		return trim( (string) $this->get_option( 'city' ) );
	}

	public function asks_postcode(): bool {
		return 'no' !== $this->get_option( 'postcode' );
	}

	/** Allowed gateway ids; empty = all. */
	public function payments(): array {
		return array_values( array_filter( array_map( 'strval', (array) $this->get_option( 'payments', array() ) ) ) );
	}

	public function calculate_shipping( $package = array() ) {
		$sum  = Package_Sum::of( (array) $package );
		$cost = Tiers::cost( $this->tiers(), $sum );
		if ( null === $cost ) {
			return;
		}
		$next = Tiers::next( $this->tiers(), $sum );
		$this->add_rate(
			array(
				'label'     => $this->get_title(),
				'cost'      => $cost,
				'package'   => $package,
				'meta_data' => array_filter(
					array(
						'lc_note'      => (string) $this->get_option( 'note' ),
						'lc_next_from' => $next ? (string) $next['from'] : '',
						'lc_next_cost' => $next ? (string) $next['cost'] : '',
					),
					'strlen'
				),
			)
		);
	}
}
