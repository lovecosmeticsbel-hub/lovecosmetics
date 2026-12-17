<?php
/**
 * "Бесплатная доставка от, Br" in WooCommerce → Settings → Shipping → Shipping options: the sum the
 * shop promises free delivery from, when its delivery methods do not express it themselves.
 */

namespace LoveCosmetics\Widgets\Shipping;

defined( 'ABSPATH' ) || exit;

final class Free_Threshold_Setting {

	public const OPTION = 'lcw_free_shipping_from';

	public static function register_hooks(): void {
		add_filter( 'woocommerce_shipping_settings', array( self::class, 'field' ) );
	}

	/** Positive sum, or null when not set. */
	public static function get(): ?float {
		$sum = (float) str_replace( ',', '.', (string) get_option( self::OPTION, '' ) );
		return $sum > 0 ? $sum : null;
	}

	public static function field( $settings ) {
		$field = array(
			'id'                => self::OPTION,
			'title'             => __( 'Бесплатная доставка от, Br', 'lovecosmetics-widgets' ),
			'desc'              => __( 'Сумма заказа для строки «До бесплатной доставки осталось …» в шапке. Пусто — самый низкий бесплатный порог из способов доставки «LC: доставка по сумме заказа» и «Бесплатная доставка».', 'lovecosmetics-widgets' ),
			'desc_tip'          => false,
			'type'              => 'number',
			'custom_attributes' => array( 'min' => '0', 'step' => '0.01' ),
			'default'           => '',
		);
		foreach ( (array) $settings as $i => $setting ) {
			if ( 'sectionend' === ( $setting['type'] ?? '' ) && 'shipping_options' === ( $setting['id'] ?? '' ) ) {
				array_splice( $settings, $i, 0, array( $field ) );
				return $settings;
			}
		}
		$settings[] = $field;
		return $settings;
	}
}
