<?php
/**
 * LC Оформление заказа — WooCommerce's own classic checkout ([woocommerce_checkout]: fields,
 * validation, delivery, payment gateways, order creation) in the store's layout: steps
 * "contacts / delivery / payment" and a sticky summary (templates/woocommerce/checkout, used
 * only here — see Checkout\Templates). Delivery → payment limits come from the LC delivery
 * method settings (server side) and refresh with WooCommerce's checkout AJAX.
 */

namespace LoveCosmetics\Widgets\Widgets_Lib;

use Elementor\Controls_Manager;
use LoveCosmetics\Widgets\Assets;
use LoveCosmetics\Widgets\Widget_Base;
use LoveCosmetics\Widgets\Checkout\Context;
use LoveCosmetics\Widgets\Checkout\Phone_Field;
use LoveCosmetics\Widgets\Components\Icons;

defined( 'ABSPATH' ) || exit;

class Checkout extends Widget_Base {

	/** Optional billing fields the widget can hide (not required by WooCommerce for Belarus). */
	private const OPTIONAL_FIELDS = array(
		'billing_company'   => 'Компания',
		'billing_address_2' => 'Адрес, строка 2',
	);

	/** Texts of the layout: control => [label, default]. */
	private const TEXTS = array(
		'step_contacts' => array( 'Шаг 1', 'Контактные данные' ),
		'step_delivery' => array( 'Шаг 2', 'Доставка' ),
		'step_payment'  => array( 'Шаг 3', 'Оплата' ),
		'step_summary'  => array( 'Заголовок итога', 'Ваш заказ' ),
		'phone_note'    => array( 'Подсказка под телефоном', Phone_Field::DEFAULT_NOTE ),
		'button_text'   => array( 'Кнопка', 'Подтвердить заказ' ),
		'secure_text'   => array( 'Под кнопкой (пусто — скрыть)', 'Защищённое соединение' ),
		'pay_later'     => array( 'Под кнопкой, когда шаг «Оплата» скрыт', 'Менеджер свяжется с вами, подтвердит заказ и подскажет, как оплатить.' ),
		'empty_title'   => array( 'Пустая корзина: заголовок', 'Корзина пуста' ),
		'empty_text'    => array( 'Пустая корзина: текст', 'Добавьте товары, чтобы оформить заказ.' ),
		'empty_btn'     => array( 'Пустая корзина: кнопка', 'В каталог' ),
	);

	protected function slug(): string {
		return 'checkout';
	}

	public function get_title() {
		return esc_html__( 'LC Оформление заказа', 'lovecosmetics-widgets' );
	}

	public function get_icon() {
		return 'eicon-checkout';
	}

	public function get_keywords() {
		return array_merge( parent::get_keywords(), array( 'оформление', 'заказ', 'чекаут', 'checkout', 'оплата', 'доставка' ) );
	}

	/** Sale prices and badges of the order summary look like the product cards. */
	protected function extra_styles(): array {
		return array( Assets::CARD_HANDLE );
	}

	protected function extra_scripts(): array {
		return array( 'wc-checkout', \LoveCosmetics\Widgets\Evropochta\Store_Picker::SCRIPT );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_checkout', array( 'label' => esc_html__( 'Оформление', 'lovecosmetics-widgets' ) ) );
		$this->add_control(
			'note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Поля, доставка, оплата и создание заказа — стандартные WooCommerce. Способы доставки и ограничения оплаты настраиваются в WooCommerce → Настройки → Доставка (способ «LC: доставка по сумме заказа»).', 'lovecosmetics-widgets' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);
		foreach ( self::TEXTS as $key => [ $label, $default ] ) {
			$this->add_control( $key, array( 'label' => esc_html( $label ), 'type' => Controls_Manager::TEXT, 'default' => $default, 'label_block' => true ) );
		}
		$this->add_control( 'payment_step', array( 'label' => esc_html__( 'Шаг «Оплата»', 'lovecosmetics-widgets' ), 'description' => esc_html__( 'Скрыт — покупатель не выбирает оплату: заказ уходит с первым доступным способом (например, «LC: оплата после звонка менеджера»), а под кнопкой выводится подсказка.', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT, 'default' => 'show', 'options' => array( 'show' => esc_html__( 'Показывать', 'lovecosmetics-widgets' ), 'hide' => esc_html__( 'Скрыть', 'lovecosmetics-widgets' ) ) ) );
		$this->add_control( 'hide_fields', array( 'label' => esc_html__( 'Скрыть необязательные поля', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::SELECT2, 'multiple' => true, 'options' => array_map( 'esc_html', self::OPTIONAL_FIELDS ), 'default' => array_keys( self::OPTIONAL_FIELDS ), 'label_block' => true ) );
		$this->end_controls_section();

		$this->start_controls_section( 'style_checkout', array( 'label' => esc_html__( 'Оформление', 'lovecosmetics-widgets' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_responsive_control( 'cols', array( 'label' => esc_html__( 'Колонки: данные / итог', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::TEXT, 'default' => '1fr 400px', 'tablet_default' => '1fr', 'mobile_default' => '1fr', 'selectors' => array( '{{WRAPPER}} .lc-co__form' => 'grid-template-columns: {{VALUE}};' ) ) );
		$this->add_control( 'panel_bg', array( 'label' => esc_html__( 'Фон блоков', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-co' => '--lc-co-surface: {{VALUE}};' ) ) );
		$this->add_control( 'accent', array( 'label' => esc_html__( 'Акцент (выбранная доставка, суммы)', 'lovecosmetics-widgets' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .lc-co' => '--lc-co-accent: {{VALUE}};' ) ) );
		$this->end_controls_section();
		$this->add_button_style_controls( 'place_btn', '{{WRAPPER}} .lc-co #place_order', esc_html__( 'Кнопка «Подтвердить заказ»', 'lovecosmetics-widgets' ) );
	}

	/* ── Render ─────────────────────────────────────────────────────── */

	protected function render() {
		if ( ! function_exists( 'WC' ) ) {
			return;
		}
		if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}
		$s = $this->get_settings_for_display();
		// WooCommerce prints nothing for an empty cart (its own checkout page redirects to the cart).
		// Not on the order-received page: the cart is empty there by design.
		if ( WC()->cart->is_empty() && ! is_wc_endpoint_url( 'order-received' ) ) {
			$this->render_empty( $s );
			return;
		}
		$hide   = array_flip( (array) $s['hide_fields'] );
		$fields = static function ( $groups ) use ( $hide ) {
			$groups['billing'] = array_diff_key( (array) ( $groups['billing'] ?? array() ), $hide );
			return $groups;
		};

		add_filter( 'woocommerce_is_checkout', '__return_true' );
		add_filter( 'woocommerce_checkout_fields', $fields, 99 );
		Context::begin( array_intersect_key( $s, self::TEXTS + array( 'payment_step' => true ) ) );

		echo '<div class="lc lc-co" data-lc-checkout>';
		echo do_shortcode( '[woocommerce_checkout]' ); // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce output.
		echo '</div>';

		Context::end();
		remove_filter( 'woocommerce_checkout_fields', $fields, 99 );
	}

	private function render_empty( array $s ): void {
		printf(
			'<div class="lc lc-co"><div class="lc-cart__empty lc-co__empty">%1$s<h2 class="lc-h2">%2$s</h2><p>%3$s</p><a class="lc-btn lc-btn--primary" href="%4$s">%5$s</a></div></div>',
			Icons::svg( 'bag', 'lc-ico lc-cart__empty-ico' ), // phpcs:ignore WordPress.Security.EscapeOutput -- static svg.
			esc_html( $s['empty_title'] ),
			esc_html( $s['empty_text'] ),
			esc_url( wc_get_page_permalink( 'shop' ) ),
			esc_html( $s['empty_btn'] )
		);
	}
}
