<?php
/**
 * WooCommerce shipping method «Европочта» (to an office): priced like «LC: доставка по сумме заказа»
 * (6.34 Br, free from 100 Br by default; the price shows in the price column, not in the name), and
 * at checkout the buyer picks the office (Store_Picker).
 */

namespace LoveCosmetics\Widgets\Evropochta;

use LoveCosmetics\Widgets\Shipping\Tiered_Method;

defined( 'ABSPATH' ) || exit;

class Method extends Tiered_Method {

	public const ID = 'lc_evropochta';

	public static function is_rate( $rate ): bool {
		return $rate instanceof \WC_Shipping_Rate && self::ID === $rate->get_method_id();
	}

	protected function label(): string {
		return __( 'LC: Европочта до отделения', 'lovecosmetics-widgets' );
	}

	protected function description(): string {
		return __( 'Покупатель выбирает отделение Европочты при оформлении; менеджер создаёт отправление из заказа. Стоимость — по сумме заказа.', 'lovecosmetics-widgets' );
	}

	protected function fields(): array {
		$fields                          = parent::fields();
		$fields['title']['default']      = __( 'Европочта (на пункт выдачи)', 'lovecosmetics-widgets' );
		$fields['note']['default']       = __( 'До отделения', 'lovecosmetics-widgets' );
		$fields['tiers']['default']      = "0 = 6.34\n100 = 0";
		$fields['tiers']['description']  = __( 'По строке: «от суммы = стоимость». 0 = 6.34 и 100 = 0 — 6.34 Br, бесплатно от 100 Br.', 'lovecosmetics-widgets' );
		return $fields;
	}
}
