<?php
/**
 * «Город» and «Отделение» under the delivery options of the LC checkout when «Европочта» is chosen.
 * The markup carries the saved choice; assets/js/evropochta-picker.js loads the office list and
 * fills the selects. The select posts Store_Choice::FIELD with the order.
 */

namespace LoveCosmetics\Widgets\Evropochta;

defined( 'ABSPATH' ) || exit;

final class Store_Picker {

	public const SCRIPT = 'lcw-evropochta-picker';

	public static function register_hooks(): void {
		add_action( 'init', array( self::class, 'register_script' ) );
		add_action( 'lcw_checkout_after_shipping_rates', array( self::class, 'render' ) );
	}

	public static function register_script(): void {
		$file = 'assets/js/evropochta-picker.js';
		wp_register_script( self::SCRIPT, LCW_URL . $file, array(), (string) filemtime( LCW_DIR . $file ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}

	public static function render( $rate ): void {
		if ( ! Method::is_rate( $rate ) ) {
			return;
		}
		$selected = Stores::find( Store_Choice::current() );
		$city     = WC()->customer ? (string) WC()->customer->get_billing_city() : '';
		printf(
			'<div class="lc-ep" data-lc-ep data-src="%1$s" data-selected="%2$d" data-city="%3$s" data-empty="%4$s" data-hours="%5$s" data-pick-city="%6$s" data-pick-store="%7$s">',
			esc_url( Stores_Controller::url() ),
			$selected ? (int) $selected['id'] : 0,
			esc_attr( $city ),
			esc_attr__( 'Список отделений сейчас недоступен. Оформите заказ — менеджер уточнит отделение по телефону.', 'lovecosmetics-widgets' ),
			esc_attr( self::hours( '%s' ) ),
			esc_attr__( 'Выберите город', 'lovecosmetics-widgets' ),
			esc_attr__( 'Выберите отделение', 'lovecosmetics-widgets' )
		);
		echo '<p class="lc-ep__title">' . esc_html__( 'Отделение Европочты', 'lovecosmetics-widgets' ) . '</p>';
		echo '<div class="lc-ep__row">';
		printf(
			'<label class="lc-ep__field"><span>%1$s</span><select class="lc-ep__city" disabled><option value="">%2$s</option></select></label>',
			esc_html__( 'Город', 'lovecosmetics-widgets' ),
			esc_html__( 'Загружаем…', 'lovecosmetics-widgets' )
		);
		printf(
			'<label class="lc-ep__field" for="%1$s"><span>%2$s</span><select name="%1$s" id="%1$s" class="lc-ep__store" disabled>%3$s</select></label>',
			esc_attr( Store_Choice::FIELD ),
			esc_html__( 'Отделение', 'lovecosmetics-widgets' ),
			$selected ? '<option value="' . (int) $selected['id'] . '" selected>' . esc_html( $selected['name'] ) . '</option>' : '<option value="">' . esc_html__( 'Сначала выберите город', 'lovecosmetics-widgets' ) . '</option>'
		);
		echo '</div>';
		echo '<p class="lc-ep__info" aria-live="polite">' . ( $selected && '' !== $selected['hours'] ? esc_html( self::hours( $selected['hours'] ) ) : '' ) . '</p>';
		echo '</div>';
	}

	public static function hours( string $hours ): string {
		/* translators: %s working hours */
		return sprintf( __( 'Режим работы: %s', 'lovecosmetics-widgets' ), $hours );
	}
}
