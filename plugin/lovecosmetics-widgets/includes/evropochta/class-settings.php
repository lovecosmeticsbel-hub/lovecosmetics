<?php
/**
 * Европочта settings: WooCommerce → Settings → Shipping → «Европочта» (API address and key, the
 * shop's УНН, the office the shop hands parcels in at, parcel weight, cash on delivery). Options
 * are read only through this class.
 */

namespace LoveCosmetics\Widgets\Evropochta;

defined( 'ABSPATH' ) || exit;

final class Settings {

	/** Must differ from every shipping method id: WooCommerce does not save a section named like a method. */
	public const SECTION = 'lc_evropochta_api';

	private const PREFIX = 'lcw_ep_';

	/** key => default. */
	private const DEFAULTS = array(
		'url'      => '',
		'token'    => '',
		'unn'      => '591058276',
		'store'    => '',
		'weight'   => '0.5',
		'cod'      => array( 'cod' ),
		'declared' => 'no',
		'notify'   => 'yes',
	);

	public static function register_hooks(): void {
		add_filter( 'woocommerce_get_sections_shipping', array( self::class, 'section' ) );
		add_filter( 'woocommerce_get_settings_shipping', array( self::class, 'fields' ), 10, 2 );
	}

	public static function get( string $key ) {
		return get_option( self::PREFIX . $key, self::DEFAULTS[ $key ] ?? '' );
	}

	/** Host of the API; a pasted method URL (…/api/external/postal/create) is cut to it. */
	public static function api_url(): string {
		return untrailingslashit( (string) preg_replace( '#/api/external(/.*)?$#', '', trim( (string) self::get( 'url' ) ) ) );
	}

	public static function token(): string {
		return trim( (string) self::get( 'token' ) );
	}

	public static function configured(): bool {
		return '' !== self::api_url() && '' !== self::token();
	}

	public static function start_store(): int {
		return absint( self::get( 'store' ) );
	}

	public static function unn(): int {
		return absint( preg_replace( '/\D/', '', (string) self::get( 'unn' ) ) );
	}

	/** Weight of a parcel whose products have no weight, kg. */
	public static function default_weight(): float {
		$kg = (float) str_replace( ',', '.', (string) self::get( 'weight' ) );
		return $kg > 0 ? $kg : 0.5;
	}

	/** @return string[] Gateways paid on delivery: the parcel goes with cash on delivery. */
	public static function cod_gateways(): array {
		return array_values( array_filter( array_map( 'strval', (array) self::get( 'cod' ) ) ) );
	}

	public static function declared_value(): bool {
		return 'yes' === self::get( 'declared' );
	}

	public static function notify_buyer(): bool {
		return 'yes' === self::get( 'notify' );
	}

	public static function section( $sections ) {
		$sections                  = (array) $sections;
		$sections[ self::SECTION ] = __( 'Европочта', 'lovecosmetics-widgets' );
		return $sections;
	}

	public static function fields( $settings, $section ) {
		if ( self::SECTION !== $section ) {
			return $settings;
		}
		$id = static fn( string $key ): string => self::PREFIX . $key;
		return array(
			array(
				'id'    => self::SECTION,
				'type'  => 'title',
				'title' => __( 'Европочта', 'lovecosmetics-widgets' ),
				'desc'  => __( 'Отделения для выбора при оформлении и создание отправлений из заказа. Цена и порог бесплатной доставки — в способе «Европочта» зоны доставки.', 'lovecosmetics-widgets' ),
			),
			array(
				'id'          => $id( 'url' ),
				'type'        => 'url',
				'title'       => __( 'Адрес API', 'lovecosmetics-widgets' ),
				'desc'        => __( 'Из договора, без /api/external. Например: https://api.example.by', 'lovecosmetics-widgets' ),
				'default'     => self::DEFAULTS['url'],
				'placeholder' => 'https://',
				'custom_attributes' => array( 'autocomplete' => 'off' ),
			),
			array(
				'id'      => $id( 'token' ),
				'type'    => 'password',
				'title'   => __( 'Ключ доступа (Token)', 'lovecosmetics-widgets' ),
				'default' => '',
				// Browsers put the saved admin password here otherwise.
				'custom_attributes' => array( 'autocomplete' => 'new-password' ),
			),
			array(
				'id'      => $id( 'unn' ),
				'type'    => 'text',
				'title'   => __( 'УНН магазина', 'lovecosmetics-widgets' ),
				'default' => self::DEFAULTS['unn'],
			),
			self::store_field( $id( 'store' ) ),
			array(
				'id'                => $id( 'weight' ),
				'type'              => 'number',
				'title'             => __( 'Вес посылки по умолчанию, кг', 'lovecosmetics-widgets' ),
				'desc'              => __( 'Если у товаров заказа не указан вес.', 'lovecosmetics-widgets' ),
				'default'           => self::DEFAULTS['weight'],
				'custom_attributes' => array( 'min' => '0.01', 'step' => '0.01' ),
			),
			array(
				'id'      => $id( 'cod' ),
				'type'    => 'multiselect',
				'class'   => 'wc-enhanced-select',
				'title'   => __( 'Наложенный платёж для оплаты', 'lovecosmetics-widgets' ),
				'desc'    => __( 'Неоплаченный заказ с этими способами оплаты уходит с наложенным платежом на сумму заказа.', 'lovecosmetics-widgets' ),
				'options' => self::gateway_options(),
				'default' => self::DEFAULTS['cod'],
			),
			array(
				'id'      => $id( 'declared' ),
				'type'    => 'checkbox',
				'title'   => __( 'Объявленная ценность', 'lovecosmetics-widgets' ),
				'desc'    => __( 'Объявлять ценность посылки на сумму товаров (услуга платная)', 'lovecosmetics-widgets' ),
				'default' => self::DEFAULTS['declared'],
			),
			array(
				'id'      => $id( 'notify' ),
				'type'    => 'checkbox',
				'title'   => __( 'Трек-номер покупателю', 'lovecosmetics-widgets' ),
				'desc'    => __( 'Отправлять покупателю письмо с трек-номером, когда отправление создано', 'lovecosmetics-widgets' ),
				'default' => self::DEFAULTS['notify'],
			),
			array(
				'id'   => self::SECTION,
				'type' => 'sectionend',
			),
		);
	}

	/** The hand-in office: a searchable list when the API answers, else its id by hand. */
	private static function store_field( string $id ): array {
		$field = array(
			'id'      => $id,
			'title'   => __( 'Отделение приёмки', 'lovecosmetics-widgets' ),
			'desc'    => __( 'Где магазин сдаёт посылки (store_id_start).', 'lovecosmetics-widgets' ),
			'default' => '',
		);
		$stores = self::configured() ? Stores::all() : array();
		if ( ! $stores ) {
			return $field + array( 'type' => 'number' );
		}
		$options = array( '' => __( '— выберите —', 'lovecosmetics-widgets' ) );
		foreach ( $stores as $store ) {
			$options[ (string) $store['id'] ] = $store['city'] . ' — ' . $store['name'];
		}
		return $field + array(
			'type'    => 'select',
			'class'   => 'wc-enhanced-select',
			'options' => $options,
		);
	}

	private static function gateway_options(): array {
		$out = array();
		if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
			foreach ( WC()->payment_gateways()->payment_gateways() as $gid => $gateway ) {
				$out[ $gid ] = wp_strip_all_tags( $gateway->get_title() ? $gateway->get_title() : $gateway->get_method_title() );
			}
		}
		return $out;
	}
}
