<?php
/**
 * Delivery options of the LC checkout as cards: WooCommerce's packages and rates, the same
 * "shipping_method[i]" radios WooCommerce's checkout script posts and listens to.
 */

namespace LoveCosmetics\Widgets\Checkout;

defined( 'ABSPATH' ) || exit;

final class Shipping_Options {

	public static function html(): string {
		ob_start();
		self::render();
		return (string) ob_get_clean();
	}

	public static function render(): void {
		echo '<div class="lc-co-ship">';
		if ( WC()->cart && WC()->cart->needs_shipping() ) {
			$chosen   = (array) WC()->session->get( 'chosen_shipping_methods', array() );
			$packages = WC()->shipping()->get_packages();
			foreach ( $packages as $i => $package ) {
				self::package( (int) $i, $package, (string) ( $chosen[ $i ] ?? '' ), count( $packages ) > 1 );
			}
		}
		echo '</div>';
	}

	private static function package( int $index, array $package, string $chosen, bool $named ): void {
		$rates = (array) ( $package['rates'] ?? array() );
		if ( $named ) {
			/* translators: %d package number */
			echo '<p class="lc-co-ship__pkg">' . esc_html( sprintf( __( 'Посылка %d', 'lovecosmetics-widgets' ), $index + 1 ) ) . '</p>';
		}
		if ( ! $rates ) {
			echo '<p class="lc-co-ship__none">' . wp_kses_post( apply_filters( 'woocommerce_no_shipping_available_html', __( 'Укажите адрес — покажем доступные способы доставки.', 'lovecosmetics-widgets' ) ) ) . '</p>';
			return;
		}
		$chosen = isset( $rates[ $chosen ] ) ? $chosen : (string) array_key_first( $rates );
		echo '<div class="lc-co-ship__list" role="radiogroup">';
		foreach ( $rates as $rate ) {
			self::rate( $index, $rate, $rate->get_id() === $chosen );
		}
		echo '</div>';
		/** Extra choices of the chosen delivery (e.g. the Европочта office), re-rendered with the options. */
		do_action( 'lcw_checkout_after_shipping_rates', $rates[ $chosen ], $index );
	}

	private static function rate( int $index, \WC_Shipping_Rate $rate, bool $checked ): void {
		$id   = 'shipping_method_' . $index . '_' . sanitize_title( $rate->get_id() );
		$cost = (float) $rate->get_cost() + ( WC()->cart->display_prices_including_tax() ? array_sum( $rate->get_taxes() ) : 0 );
		printf(
			'<label class="lc-co-opt" for="%1$s"><input type="radio" name="shipping_method[%2$d]" data-index="%2$d" id="%1$s" value="%3$s" class="shipping_method" data-lc-skip="%6$s"%4$s><span class="lc-co-opt__text"><span class="lc-co-opt__name">%5$s</span>',
			esc_attr( $id ),
			(int) $index,
			esc_attr( $rate->get_id() ),
			checked( $checked, true, false ),
			esc_html( $rate->get_label() ),
			esc_attr( Address_Fields::skipped( (string) $rate->get_method_id(), (int) $rate->get_instance_id() ) )
		);
		do_action( 'woocommerce_after_shipping_rate', $rate, $index );
		printf( '</span><span class="lc-co-opt__price">%s</span></label>', $cost > 0 ? wp_kses_post( wc_price( $cost ) ) : esc_html__( 'Бесплатно', 'lovecosmetics-widgets' ) );
	}
}
